<?php

namespace App\Mail\Transport;

use Illuminate\Support\Facades\Http;
use Symfony\Component\Mailer\Exception\TransportException;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mailer\Transport\AbstractTransport;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Message;
use Symfony\Component\Mime\MessageConverter;

class BrevoTransport extends AbstractTransport
{
    public function __construct(
        private readonly string $apiKey,
        private readonly string $endpoint = 'https://api.brevo.com/v3/smtp/email',
    ) {
        parent::__construct();
    }

    public function __toString(): string
    {
        return 'brevo';
    }

    protected function doSend(SentMessage $message): void
    {
        if (trim($this->apiKey) === '') {
            throw new TransportException('Brevo API key is not configured (BREVO_API_KEY).');
        }

        $original = $message->getOriginalMessage();

        if (! $original instanceof Message) {
            throw new TransportException('Brevo transport requires a MIME Message instance.');
        }

        $email = MessageConverter::toEmail($original);

        $from = $email->getFrom();
        $senderAddress = $from[0] ?? null;
        $senderEmail = $senderAddress?->getAddress() ?: (string) config('mail.from.address', '');
        $senderName = $senderAddress?->getName() ?: (string) config('mail.from.name', '');

        if ($senderEmail === '') {
            throw new TransportException('Mail sender address (MAIL_FROM_ADDRESS) is not configured.');
        }

        $sender = ['email' => $senderEmail];
        if ($senderName !== '') {
            $sender['name'] = $senderName;
        }

        $to = $this->mapAddresses($email->getTo());
        if ($to === []) {
            $to = $this->mapAddresses($message->getEnvelope()->getRecipients());
        }

        $payload = [
            'sender' => $sender,
            'to' => $to,
            'subject' => $email->getSubject() ?? '',
        ];

        $cc = $this->mapAddresses($email->getCc());
        if ($cc !== []) {
            $payload['cc'] = $cc;
        }

        $bcc = $this->mapAddresses($email->getBcc());
        if ($bcc !== []) {
            $payload['bcc'] = $bcc;
        }

        $replyTo = $email->getReplyTo();
        if (isset($replyTo[0])) {
            $replyEntry = ['email' => $replyTo[0]->getAddress()];
            if ($replyTo[0]->getName() !== '') {
                $replyEntry['name'] = $replyTo[0]->getName();
            }
            $payload['replyTo'] = $replyEntry;
        }

        $htmlBody = $email->getHtmlBody();
        if (is_string($htmlBody) && $htmlBody !== '') {
            $payload['htmlContent'] = $htmlBody;
        }

        $textBody = $email->getTextBody();
        if (is_string($textBody) && $textBody !== '') {
            $payload['textContent'] = $textBody;
        }

        $attachments = [];
        foreach ($email->getAttachments() as $attachment) {
            $attachments[] = [
                'content' => base64_encode($attachment->getBody()),
                'name' => $attachment->getFilename() ?: 'attachment',
            ];
        }

        if ($attachments !== []) {
            $payload['attachment'] = $attachments;
        }

        $response = Http::acceptJson()
            ->asJson()
            ->timeout(15)
            ->withHeaders([
                'api-key' => $this->apiKey,
            ])
            ->post($this->endpoint, $payload);

        if ($response->failed()) {
            throw new TransportException(sprintf(
                'Brevo API request failed (%d): %s',
                $response->status(),
                $response->body()
            ));
        }
    }

    /**
     * @param  array<int, Address>  $addresses
     * @return list<array{email: string, name?: string}>
     */
    private function mapAddresses(array $addresses): array
    {
        return array_values(array_map(static function (Address $address): array {
            $entry = ['email' => $address->getAddress()];
            $name = $address->getName();

            if ($name !== '') {
                $entry['name'] = $name;
            }

            return $entry;
        }, $addresses));
    }
}
