<?php

use App\Mail\OtpMail;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Symfony\Component\Mailer\Exception\TransportException;

it('sends emails through brevo http api when configured as mailer', function (): void {
    Http::fake([
        'https://api.brevo.com/v3/smtp/email' => Http::response(['messageId' => '<test-id@brevo.com>'], 201),
    ]);

    config()->set('mail.default', 'brevo');
    config()->set('mail.from.address', 'office@dhanbad.gov.in');
    config()->set('mail.from.name', 'DC Dhanbad');
    config()->set('services.brevo.key', 'xkeysib-test-key');
    config()->set('services.brevo.endpoint', 'https://api.brevo.com/v3/smtp/email');

    Mail::to('citizen@example.com')->send(new OtpMail('123456', 5, 'en'));

    Http::assertSent(function (Request $request): bool {
        $data = $request->data();

        return $request->url() === 'https://api.brevo.com/v3/smtp/email'
            && $request->hasHeader('api-key', 'xkeysib-test-key')
            && $data['sender']['email'] === 'office@dhanbad.gov.in'
            && $data['to'][0]['email'] === 'citizen@example.com'
            && str_contains((string) ($data['htmlContent'] ?? ''), '123456');
    });
});

it('throws transport exception when brevo api key is missing or api fails', function (): void {
    config()->set('mail.default', 'brevo');
    config()->set('mail.from.address', 'office@dhanbad.gov.in');
    config()->set('services.brevo.key', '');

    expect(fn () => Mail::to('citizen@example.com')->send(new OtpMail('123456', 5, 'en')))
        ->toThrow(TransportException::class, 'BREVO_API_KEY');

    Http::fake([
        'https://api.brevo.com/v3/smtp/email' => Http::response(['message' => 'unauthorized'], 401),
    ]);

    config()->set('services.brevo.key', 'xkeysib-bad-key');
    Mail::purge('brevo');

    expect(fn () => Mail::to('citizen@example.com')->send(new OtpMail('123456', 5, 'en')))
        ->toThrow(TransportException::class, 'Brevo API request failed (401)');
});
