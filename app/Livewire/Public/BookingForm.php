<?php

namespace App\Livewire\Public;

use App\Enums\MeetingType;
use App\Models\Purpose;
use App\Rules\AllowedDescription;
use App\Services\AppointmentRequestService;
use App\Services\BookingException;
use App\Services\CaptchaService;
use App\Services\OtpException;
use App\Services\OtpService;
use App\Services\SlotAvailabilityService;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Livewire\Component;
use Livewire\WithFileUploads;

class BookingForm extends Component
{
    use WithFileUploads;

    public string $meetingType = 'in_person';

    public string $email = '';

    public string $otpCode = '';

    public string $otpToken = '';

    public bool $otpSent = false;

    public bool $emailVerified = false;

    public int $otpCooldown = 0;

    public ?string $otpFeedback = null;

    public ?string $otpError = null;

    public string $name = '';

    public string $mobile = '';

    public string $purposeId = '';

    public string $description = '';

    public string $pref1Date = '';

    public string $pref1Start = '';

    public string $pref2Date = '';

    public string $pref2Start = '';

    public string $pref3Date = '';

    public string $pref3Start = '';

    /** @var array<int, array<string, mixed>> */
    public array $pref1Slots = [];

    /** @var array<int, array<string, mixed>> */
    public array $pref2Slots = [];

    /** @var array<int, array<string, mixed>> */
    public array $pref3Slots = [];

    public ?string $pref1Notice = null;

    public ?string $pref2Notice = null;

    public ?string $pref3Notice = null;

    public bool $typeChangedNotice = false;

    public ?string $submitError = null;

    /** @var mixed */
    public $document = null;

    public string $websiteUrl = '';

    public int $formLoadedAt = 0;

    public string $captchaCode = '';

    public int $captchaSeed = 0;

    public bool $showConfirmModal = false;

    public function mount(): void
    {
        $this->formLoadedAt = now()->timestamp;
        $this->captchaSeed = random_int(1000, 999999);

        /** @var array<string, mixed>|null $draft */
        $draft = session('booking_draft');
        if (is_array($draft)) {
            $this->meetingType = (string) ($draft['meetingType'] ?? 'in_person');
            $this->email = (string) ($draft['email'] ?? '');
            $this->otpToken = (string) ($draft['otpToken'] ?? '');
            $this->emailVerified = (bool) ($draft['emailVerified'] ?? false);
            $this->otpSent = (bool) ($draft['otpSent'] ?? false);
            $this->name = (string) ($draft['name'] ?? '');
            $this->mobile = (string) ($draft['mobile'] ?? '');
            $this->purposeId = (string) ($draft['purposeId'] ?? '');
            $this->description = (string) ($draft['description'] ?? '');
            $this->pref1Date = (string) ($draft['pref1Date'] ?? '');
            $this->pref1Start = (string) ($draft['pref1Start'] ?? '');
            $this->pref2Date = (string) ($draft['pref2Date'] ?? '');
            $this->pref2Start = (string) ($draft['pref2Start'] ?? '');
            $this->pref3Date = (string) ($draft['pref3Date'] ?? '');
            $this->pref3Start = (string) ($draft['pref3Start'] ?? '');

            if ($this->emailVerified && ! app(OtpService::class)->validateVerificationToken($this->otpToken, $this->email)) {
                $this->emailVerified = false;
                $this->otpToken = '';
            }

            $this->refreshAllLoadedSlots();
        }
    }

    public function updated(string $property): void
    {
        if (str_starts_with($property, 'pref') || in_array($property, ['meetingType', 'email', 'name', 'mobile', 'purposeId', 'description'], true)) {
            $this->persistDraft();
        }
    }

    public function selectMeetingType(string $type): void
    {
        if (! in_array($type, [MeetingType::InPerson->value, MeetingType::Video->value], true)) {
            return;
        }

        if ($this->meetingType === $type) {
            return;
        }

        $hadPreferences = $this->pref1Date !== '' || $this->pref1Start !== ''
            || $this->pref2Date !== '' || $this->pref2Start !== ''
            || $this->pref3Date !== '' || $this->pref3Start !== '';

        $this->meetingType = $type;
        $this->pref1Date = '';
        $this->pref1Start = '';
        $this->pref2Date = '';
        $this->pref2Start = '';
        $this->pref3Date = '';
        $this->pref3Start = '';
        $this->pref1Slots = [];
        $this->pref2Slots = [];
        $this->pref3Slots = [];
        $this->pref1Notice = null;
        $this->pref2Notice = null;
        $this->pref3Notice = null;
        $this->typeChangedNotice = $hadPreferences;

        $this->persistDraft();
    }

    public function changeEmail(): void
    {
        $this->emailVerified = false;
        $this->otpSent = false;
        $this->otpToken = '';
        $this->otpCode = '';
        $this->otpCooldown = 0;
        $this->otpFeedback = null;
        $this->otpError = null;
        $this->persistDraft();
    }

    public function refreshCaptcha(): void
    {
        $this->captchaCode = '';
        $this->captchaSeed = random_int(1000, 999999);
        $this->resetErrorBag('captchaCode');
    }

    public function updatedDescription(): void
    {
        $this->validateOnly('description', [
            'description' => ['required', 'string', 'min:10', 'max:500', new AllowedDescription(500)],
        ]);
        $this->persistDraft();
    }

    public function updatedEmail(): void
    {
        if ($this->otpSent || $this->emailVerified) {
            return;
        }

        $this->otpFeedback = null;
        $this->otpError = null;
        $this->persistDraft();
    }

    public function sendOtp(OtpService $otpService): void
    {
        if ($this->emailVerified) {
            return;
        }

        $this->otpError = null;
        $this->otpFeedback = null;
        $this->validateOnly('email', [
            'email' => ['required', 'string', 'email:rfc', 'max:255'],
        ]);

        try {
            $otpService->send($this->email, request()->ip());
            $this->otpSent = true;
            $this->otpCooldown = (int) config('booking.otp.resend_cooldown_seconds', 60);
            $this->otpFeedback = __('booking.otp.sent_notice', [
                'minutes' => config('booking.otp.ttl_minutes', 5),
            ]);
            $this->dispatch('otp-cooldown-started', seconds: $this->otpCooldown);
        } catch (OtpException $e) {
            $this->otpError = $e->getMessage();
            if ($e->retryAfter > 0 && $e->reasonCode === 'cooldown') {
                $this->otpSent = true;
                $this->otpCooldown = $e->retryAfter;
                $this->dispatch('otp-cooldown-started', seconds: $this->otpCooldown);
            }
        }

        $this->persistDraft();
    }

    public function verifyOtp(OtpService $otpService): void
    {
        $this->otpError = null;
        $this->otpFeedback = null;
        $this->validate([
            'email' => ['required', 'string', 'email:rfc', 'max:255'],
            'otpCode' => ['required', 'string', 'digits:6'],
        ]);

        try {
            $this->otpToken = $otpService->verify($this->email, $this->otpCode);
            $this->emailVerified = true;
            $this->otpFeedback = __('booking.otp.verified_badge');
        } catch (OtpException $e) {
            $this->otpError = $e->getMessage();
        }

        $this->persistDraft();
    }

    public function selectPreferenceDate(int $prefNumber, string $date): void
    {
        if (! in_array($prefNumber, [1, 2, 3], true)) {
            return;
        }

        $dateProp = "pref{$prefNumber}Date";
        $startProp = "pref{$prefNumber}Start";
        $noticeProp = "pref{$prefNumber}Notice";
        $slotsProp = "pref{$prefNumber}Slots";

        if ($date === '') {
            $this->{$dateProp} = '';
            $this->{$startProp} = '';
            $this->{$slotsProp} = [];
            $this->{$noticeProp} = null;
            $this->persistDraft();

            return;
        }

        $otherDates = $this->otherSelectedDates($prefNumber);
        if (in_array($date, $otherDates, true)) {
            $this->{$noticeProp} = __('booking.form.already_selected_date');

            return;
        }

        $this->{$dateProp} = $date;
        $this->{$startProp} = '';
        $this->typeChangedNotice = false;
        $this->loadSlotsFor($prefNumber);

        if ($this->{$startProp} === '') {
            $this->{$dateProp} = '';
        }

        $this->persistDraft();
    }

    public function updatedPref1Date(): void
    {
        $this->handleDirectDateUpdate(1);
    }

    public function updatedPref2Date(): void
    {
        $this->handleDirectDateUpdate(2);
    }

    public function updatedPref3Date(): void
    {
        $this->handleDirectDateUpdate(3);
    }

    public function confirmSubmission(
        OtpService $otpService,
        CaptchaService $captchaService,
    ): void {
        if (! $this->validateSubmissionInputs($otpService, $captchaService)) {
            $this->showConfirmModal = false;

            return;
        }

        $this->showConfirmModal = true;
    }

    public function closeConfirmModal(): void
    {
        $this->showConfirmModal = false;
    }

    public function submit(
        AppointmentRequestService $requestService,
        OtpService $otpService,
        CaptchaService $captchaService,
    ): void {
        if (! $this->validateSubmissionInputs($otpService, $captchaService)) {
            $this->showConfirmModal = false;

            return;
        }

        $preferences = [
            ['date' => $this->pref1Date, 'start' => $this->pref1Start],
            ['date' => $this->pref2Date, 'start' => $this->pref2Start],
        ];
        if ($this->pref3Date !== '' && $this->pref3Start !== '') {
            $preferences[] = ['date' => $this->pref3Date, 'start' => $this->pref3Start];
        }

        try {
            $created = $requestService->submit([
                'meeting_type' => $this->meetingType,
                'purpose_id' => (int) $this->purposeId,
                'name' => $this->name,
                'email' => $this->email,
                'mobile' => $this->mobile,
                'description' => $this->description,
                'otp_token' => $this->otpToken,
                'preferences' => $preferences,
                'document' => $this->document,
                'locale' => app()->getLocale(),
                'ip_address' => request()->ip(),
            ]);
        } catch (BookingException $e) {
            $this->showConfirmModal = false;
            $this->submitError = $e->getMessage();
            $this->refreshAllLoadedSlots();

            return;
        }

        $rateKey = 'livewire-booking-submit:'.request()->ip();
        $captchaService->clear();
        RateLimiter::hit($rateKey, 3600);
        session()->forget('booking_draft');
        $this->showConfirmModal = false;

        $doneUrl = URL::temporarySignedRoute('book.done', now()->addHours(2), [
            'appointmentRequest' => $created,
        ]);

        $this->redirect($doneUrl);
    }

    private function validateSubmissionInputs(
        OtpService $otpService,
        CaptchaService $captchaService,
    ): bool {
        $this->submitError = null;

        if ($this->websiteUrl !== '') {
            $this->submitError = __('booking.validation.too_fast');

            return false;
        }

        $minFillSeconds = (int) config('booking.min_fill_seconds', 3);
        if ((now()->timestamp - $this->formLoadedAt) < $minFillSeconds) {
            $this->submitError = __('booking.validation.too_fast');

            return false;
        }

        $rateKey = 'livewire-booking-submit:'.request()->ip();
        if (RateLimiter::tooManyAttempts($rateKey, 5)) {
            $this->submitError = __('booking.errors.429_desc');

            return false;
        }

        if (! $this->emailVerified || ! $otpService->validateVerificationToken($this->otpToken, $this->email)) {
            $this->emailVerified = false;
            $this->otpToken = '';
            $this->otpError = __('booking.otp.token_invalid');
            $this->submitError = __('booking.otp.token_invalid');
            $this->persistDraft();

            return false;
        }

        // Ensure first free slot is populated for any chosen date (since time selection is hidden)
        foreach ([1, 2, 3] as $num) {
            $dateVal = $this->{"pref{$num}Date"};
            $startVal = $this->{"pref{$num}Start"};
            if ($dateVal !== '' && $startVal === '') {
                $this->loadSlotsFor($num);
            }
        }

        $maxKb = (int) config('booking.upload.max_kb', 5120);

        $this->validate([
            'meetingType' => ['required', Rule::enum(MeetingType::class)],
            'email' => ['required', 'string', 'email:rfc', 'max:255'],
            'name' => ['required', 'string', 'min:2', 'max:150'],
            'mobile' => ['required', 'string', 'regex:/^[6-9]\d{9}$/'],
            'purposeId' => ['required', 'integer', Rule::exists('purposes', 'id')->where('is_active', true)],
            'description' => ['required', 'string', 'min:10', 'max:500', new AllowedDescription(500)],
            'pref1Date' => ['required', 'date_format:Y-m-d'],
            'pref1Start' => ['required', 'string'],
            'pref2Date' => ['required', 'date_format:Y-m-d', 'different:pref1Date'],
            'pref2Start' => ['required', 'string'],
            'pref3Date' => ['nullable', 'date_format:Y-m-d', 'different:pref1Date', 'different:pref2Date'],
            'pref3Start' => ['nullable', 'string', 'required_with:pref3Date'],
            'document' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:'.$maxKb],
            'captchaCode' => ['required', 'string', 'digits:5'],
        ], [
            'mobile.regex' => __('booking.validation.invalid_mobile'),
            'pref2Date.different' => __('booking.validation.distinct_dates'),
            'pref3Date.different' => __('booking.validation.distinct_dates'),
        ]);

        if (! $captchaService->verify($this->captchaCode)) {
            $this->refreshCaptcha();
            $this->addError('captchaCode', __('booking.captcha.invalid'));

            return false;
        }

        return true;
    }

    public function render(SlotAvailabilityService $availabilityService): View
    {
        $now = CarbonImmutable::now('Asia/Kolkata');
        $minDateCarbon = $now->startOfDay()->addDays((int) config('booking.min_lead_days', 2));
        $maxDateCarbon = $now->startOfDay()->addDays((int) config('booking.max_advance_days', 30));

        $bookableDates = $availabilityService->getBookableDatesSummary(MeetingType::from($this->meetingType));

        return view('livewire.public.booking-form', [
            'purposes' => Purpose::query()->active()->get(),
            'minDate' => $minDateCarbon->format('Y-m-d'),
            'maxDate' => $maxDateCarbon->format('Y-m-d'),
            'bookableDates' => $bookableDates,
            'calendarMonths' => $this->buildCalendarMonths($minDateCarbon, $maxDateCarbon),
        ]);
    }

    /**
     * @return array<int, array{label: string, weeks: array<int, array<int, ?array{date: string, day: int}>>}>
     */
    private function buildCalendarMonths(CarbonImmutable $minDate, CarbonImmutable $maxDate): array
    {
        $months = [];
        $cursor = $minDate->startOfMonth();
        $endMonth = $maxDate->startOfMonth();

        while ($cursor->lte($endMonth)) {
            $daysInMonth = $cursor->daysInMonth;
            $firstWeekday = $cursor->dayOfWeek; // 0 (Sun) - 6 (Sat)
            $cells = array_fill(0, $firstWeekday, null);

            for ($day = 1; $day <= $daysInMonth; $day++) {
                $d = $cursor->setDay($day);
                $cells[] = [
                    'date' => $d->format('Y-m-d'),
                    'day' => $day,
                ];
            }

            while (count($cells) % 7 !== 0) {
                $cells[] = null;
            }

            $months[] = [
                'label' => $cursor->format('F Y'),
                'weeks' => array_chunk($cells, 7),
            ];

            $cursor = $cursor->addMonth();
        }

        return $months;
    }

    /**
     * @return list<string>
     */
    private function otherSelectedDates(int $prefNumber): array
    {
        $dates = [];
        foreach ([1, 2, 3] as $num) {
            if ($num === $prefNumber) {
                continue;
            }
            $val = $this->{"pref{$num}Date"};
            if ($val !== '') {
                $dates[] = $val;
            }
        }

        return $dates;
    }

    private function handleDirectDateUpdate(int $prefNumber): void
    {
        $date = $this->{"pref{$prefNumber}Date"};
        if ($date !== '' && in_array($date, $this->otherSelectedDates($prefNumber), true)) {
            $this->{"pref{$prefNumber}Date"} = '';
            $this->{"pref{$prefNumber}Start"} = '';
            $this->{"pref{$prefNumber}Slots"} = [];
            $this->{"pref{$prefNumber}Notice"} = __('booking.form.already_selected_date');
            $this->persistDraft();

            return;
        }

        $this->{"pref{$prefNumber}Start"} = '';
        $this->typeChangedNotice = false;
        $this->loadSlotsFor($prefNumber);
        $this->persistDraft();
    }

    private function loadSlotsFor(int $prefNumber): void
    {
        $dateProp = "pref{$prefNumber}Date";
        $startProp = "pref{$prefNumber}Start";
        $slotsProp = "pref{$prefNumber}Slots";
        $noticeProp = "pref{$prefNumber}Notice";

        $date = $this->{$dateProp};
        if ($date === '') {
            $this->{$slotsProp} = [];
            $this->{$startProp} = '';
            $this->{$noticeProp} = null;

            return;
        }

        $service = app(SlotAvailabilityService::class);
        $windowErrorKey = $service->getWindowErrorKey($date);
        if ($windowErrorKey !== null) {
            $this->{$slotsProp} = [];
            $this->{$startProp} = '';
            $this->{$noticeProp} = __($windowErrorKey);

            return;
        }

        $slots = $service->getSlots($date, MeetingType::from($this->meetingType));
        $locale = app()->getLocale();
        $this->{$slotsProp} = $slots->map(fn ($slot): array => $slot->toArray($locale))->values()->all();

        $firstFree = $slots->first(fn ($slot): bool => $slot->isFree());
        if ($firstFree !== null) {
            if ($this->{$startProp} === '') {
                $this->{$startProp} = $firstFree->start;
            }
            $this->{$noticeProp} = null;
        } else {
            $this->{$startProp} = '';
            $this->{$noticeProp} = __('booking.slot_reasons.no_slots_day');
        }
    }

    private function refreshAllLoadedSlots(): void
    {
        $this->loadSlotsFor(1);
        $this->loadSlotsFor(2);
        $this->loadSlotsFor(3);
    }

    private function persistDraft(): void
    {
        session([
            'booking_draft' => [
                'meetingType' => $this->meetingType,
                'email' => $this->email,
                'otpToken' => $this->otpToken,
                'emailVerified' => $this->emailVerified,
                'otpSent' => $this->otpSent,
                'name' => $this->name,
                'mobile' => $this->mobile,
                'purposeId' => $this->purposeId,
                'description' => $this->description,
                'pref1Date' => $this->pref1Date,
                'pref1Start' => $this->pref1Start,
                'pref2Date' => $this->pref2Date,
                'pref2Start' => $this->pref2Start,
                'pref3Date' => $this->pref3Date,
                'pref3Start' => $this->pref3Start,
            ],
        ]);
    }
}
