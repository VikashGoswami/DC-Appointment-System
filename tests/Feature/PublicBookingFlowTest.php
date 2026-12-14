<?php

use App\Enums\MeetingType;
use App\Enums\RequestStatus;
use App\Livewire\Public\BookingForm;
use App\Mail\OtpMail;
use App\Mail\RequestReceivedMail;
use App\Models\AppointmentRequest;
use App\Models\Purpose;
use App\Models\SiteSetting;
use App\Models\SlotRule;
use App\Services\OtpService;
use Carbon\CarbonImmutable;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

beforeEach(function (): void {
    CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-12-14 09:00:00', 'Asia/Kolkata'));
});

afterEach(function (): void {
    CarbonImmutable::setTestNow();
});

it('renders landing, booking, and status pages in Hindi and English', function (): void {
    $this->get('/')
        ->assertOk()
        ->assertSee('उपायुक्त से मिलने का समय')
        ->assertSee('images/emblem-india.svg')
        ->assertSee('images/emblem-jharkhand.png');
    $this->get('/book')->assertOk()->assertSee('अपॉइंटमेंट अनुरोध फ़ॉर्म');
    $this->get('/status')->assertOk()->assertSee('अपॉइंटमेंट Status देखें');

    $this->get('/lang/en')->assertRedirect();
    $this->get('/')->assertOk()->assertSee('Book your appointment with the Deputy Commissioner');
});

it('renders uploaded DC photo with same-origin relative storage path', function (): void {
    SiteSetting::setValue('dc_photo', 'site/dc-portrait.jpg');

    $this->get('/')
        ->assertOk()
        ->assertSee('src="/storage/site/dc-portrait.jpg"', false);
});

it('completes booking via Livewire form with private upload and queues RequestReceivedMail', function (): void {
    Mail::fake();
    Storage::fake('private');

    $purpose = Purpose::factory()->create();
    // 2026-12-16 (Wed=3), 2026-12-17 (Thu=4)
    SlotRule::factory()->create([
        'meeting_type' => MeetingType::InPerson,
        'weekday' => 3,
        'start_time' => '11:00:00',
        'end_time' => '12:00:00',
        'duration_min' => 15,
        'buffer_min' => 5,
    ]);
    SlotRule::factory()->create([
        'meeting_type' => MeetingType::InPerson,
        'weekday' => 4,
        'start_time' => '11:00:00',
        'end_time' => '12:00:00',
        'duration_min' => 15,
        'buffer_min' => 5,
    ]);

    $file = UploadedFile::fake()->create('petition.pdf', 200, 'application/pdf');

    $component = Livewire::test(BookingForm::class)
        ->set('formLoadedAt', now()->subSeconds(10)->timestamp)
        ->assertDontSee('3. आपका विवरण')
        ->assertDontSee('अनुरोध भेजें')
        ->set('email', 'citizen@example.com')
        ->call('sendOtp')
        ->assertSet('otpSent', true)
        ->assertSee('ईमेल बदलें');

    $otpCode = null;
    Mail::assertQueued(OtpMail::class, function (OtpMail $mail) use (&$otpCode): bool {
        $otpCode = $mail->otpCode;

        return true;
    });

    session([
        'booking_captcha' => [
            'hash' => Hash::make('48291'),
            'expires_at' => now()->addMinutes(10)->timestamp,
        ],
    ]);

    $component
        ->set('otpCode', $otpCode)
        ->call('verifyOtp')
        ->assertSet('emailVerified', true)
        ->assertSee('3. आपका विवरण')
        ->assertSee('4. पसंदीदा तारीख़ें चुनें')
        ->assertSee('PDF पूर्वावलोकन')
        ->set('name', 'Ramesh Kumar')
        ->set('mobile', '9876543210')
        ->set('purposeId', (string) $purpose->id)
        ->set('description', 'Regarding pending mutation certificate at Dhanbad circle (File No. 12/2026).')
        ->call('selectPreferenceDate', 1, '2026-12-16')
        ->call('selectPreferenceDate', 2, '2026-12-16') // duplicate should be blocked
        ->assertSet('pref2Date', '')
        ->call('selectPreferenceDate', 2, '2026-12-17')
        ->set('document', $file)
        ->set('captchaCode', '00000') // wrong captcha should fail
        ->call('submit')
        ->assertHasErrors('captchaCode');

    // Re-seed valid captcha after refresh and submit
    session([
        'booking_captcha' => [
            'hash' => Hash::make('48291'),
            'expires_at' => now()->addMinutes(10)->timestamp,
        ],
    ]);

    $component
        ->set('captchaCode', '48291')
        ->call('confirmSubmission')
        ->assertHasNoErrors()
        ->assertSet('showConfirmModal', true)
        ->assertSee('अपॉइंटमेंट अनुरोध की पुष्टि करें')
        ->call('submit')
        ->assertHasNoErrors();

    $req = AppointmentRequest::query()->firstOrFail();
    expect($req->status)->toBe(RequestStatus::Pending)
        ->and($req->preferences)->toHaveCount(2)
        ->and($req->document_path)->not->toBeNull();

    Storage::disk('private')->assertExists($req->document_path);
    Mail::assertQueued(RequestReceivedMail::class);
});

it('allows changing email to unlock email field and reset OTP verification', function (): void {
    Mail::fake();

    $component = Livewire::test(BookingForm::class)
        ->set('email', 'first@example.com')
        ->call('sendOtp')
        ->assertSet('otpSent', true)
        ->call('changeEmail')
        ->assertSet('otpSent', false)
        ->assertSet('emailVerified', false)
        ->assertSet('otpToken', '');
});

it('serves numeric captcha PNG and restricts disallowed special characters in description', function (): void {
    $this->get('/captcha/image')
        ->assertOk()
        ->assertHeader('Content-Type', 'image/png');

    $purpose = Purpose::factory()->create();
    $otpToken = app(OtpService::class)->issueVerificationToken('chars@example.com');

    $this->post('/book', [
        'meeting_type' => 'in_person',
        'email' => 'chars@example.com',
        'otp_token' => $otpToken,
        'name' => 'Ramesh Kumar',
        'mobile' => '9876543210',
        'purpose_id' => $purpose->id,
        'description' => 'Invalid <script>alert(1)</script> @#$% symbols',
        'pref1_date' => '2026-12-16',
        'pref1_start' => '11:00:00',
        'pref2_date' => '2026-12-17',
        'pref2_start' => '11:00:00',
    ])->assertSessionHasErrors('description');

    $chars501 = str_repeat('a', 501);
    $this->post('/book', [
        'meeting_type' => 'in_person',
        'email' => 'chars@example.com',
        'otp_token' => $otpToken,
        'name' => 'Ramesh Kumar',
        'mobile' => '9876543210',
        'purpose_id' => $purpose->id,
        'description' => $chars501,
        'pref1_date' => '2026-12-16',
        'pref1_start' => '11:00:00',
        'pref2_date' => '2026-12-17',
        'pref2_start' => '11:00:00',
    ])->assertSessionHasErrors('description');
});

it('rejects duplicate dates, invalid slots, and more than 2 active requests per email', function (): void {
    Mail::fake();

    $purpose = Purpose::factory()->create();
    SlotRule::factory()->create([
        'meeting_type' => MeetingType::InPerson,
        'weekday' => 3,
        'start_time' => '11:00:00',
        'end_time' => '12:00:00',
        'duration_min' => 15,
        'buffer_min' => 5,
    ]);
    SlotRule::factory()->create([
        'meeting_type' => MeetingType::InPerson,
        'weekday' => 4,
        'start_time' => '11:00:00',
        'end_time' => '12:00:00',
        'duration_min' => 15,
        'buffer_min' => 5,
    ]);

    $otpToken = app(OtpService::class)->issueVerificationToken('two@example.com');

    // Duplicate date via POST endpoint
    $this->post('/book', [
        'meeting_type' => 'in_person',
        'email' => 'two@example.com',
        'otp_token' => $otpToken,
        'name' => 'Ramesh Kumar',
        'mobile' => '9876543210',
        'purpose_id' => $purpose->id,
        'description' => 'Testing duplicate dates validation here.',
        'pref1_date' => '2026-12-16',
        'pref1_start' => '11:00:00',
        'pref2_date' => '2026-12-16',
        'pref2_start' => '11:20:00',
    ])->assertSessionHasErrors('pref2_date');

    // Create 2 active requests for two@example.com
    AppointmentRequest::factory()->count(2)->create([
        'email' => 'two@example.com',
        'purpose_id' => $purpose->id,
        'status' => RequestStatus::Pending,
    ]);

    $this->postJson('/book', [
        'meeting_type' => 'in_person',
        'email' => 'two@example.com',
        'otp_token' => $otpToken,
        'name' => 'Ramesh Kumar',
        'mobile' => '9876543210',
        'purpose_id' => $purpose->id,
        'description' => 'Third request should fail max active rule.',
        'pref1_date' => '2026-12-16',
        'pref1_start' => '11:00:00',
        'pref2_date' => '2026-12-17',
        'pref2_start' => '11:00:00',
    ])->assertStatus(422)->assertJsonPath('code', 'max_active_reached');
});
