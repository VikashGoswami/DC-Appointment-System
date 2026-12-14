@php
    $locale = app()->getLocale();
    $selectedDates = [
        1 => $pref1Date,
        2 => $pref2Date,
        3 => $pref3Date,
    ];
    $charCount = mb_strlen($description);
@endphp

<div class="space-y-3"
     x-data="{
         cooldown: @entangle('otpCooldown'),
         timer: null,
         startTimer(seconds) {
             this.cooldown = seconds;
             if (this.timer) clearInterval(this.timer);
             this.timer = setInterval(() => {
                 if (this.cooldown > 0) {
                     this.cooldown--;
                 } else {
                     clearInterval(this.timer);
                 }
             }, 1000);
         }
     }"
     @otp-cooldown-started.window="startTimer($event.detail.seconds)">

    @if ($errors->any() || $submitError)
        <div role="alert" class="bg-[#FDF2F2] border border-danger rounded-xl px-4 py-2 text-xs sm:text-sm text-danger">
            <div class="flex items-start gap-2 font-bold">
                <svg class="w-4 h-4 shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 3.75h.008v.008H12v-.008Z" />
                </svg>
                <div class="flex flex-wrap items-center gap-x-3 gap-y-0.5">
                    <span>{{ __('booking.form.error_summary') }}</span>
                    @if ($submitError)
                        <span class="font-normal">{{ $submitError }}</span>
                    @endif
                    @foreach ($errors->all() as $err)
                        <span class="font-normal">&bull; {{ $err }}</span>
                    @endforeach
                </div>
            </div>
        </div>
    @endif

    <form wire:submit="confirmSubmission" class="space-y-3" novalidate>
        {{-- Honeypot --}}
        <div class="hidden" aria-hidden="true">
            <label for="website_url">Website</label>
            <input type="text" id="website_url" wire:model="websiteUrl" tabindex="-1" autocomplete="off">
        </div>

        {{-- Top Row: Section 1 (Meeting Type) & Section 2 (Verify Email) --}}
        <div class="{{ $emailVerified ? 'grid grid-cols-1 lg:grid-cols-12 gap-3 items-stretch' : 'max-w-xl mx-auto space-y-3.5' }}">
            {{-- 1. Meeting type --}}
            <section class="{{ $emailVerified ? 'lg:col-span-5' : '' }} bg-white border border-border-subtle rounded-xl p-3 flex flex-col justify-center">
                <h2 class="text-sm font-bold text-navy">{{ __('booking.form.step_meeting_type') }}</h2>
                <div class="mt-2 grid grid-cols-2 gap-2">
                    @foreach (\App\Enums\MeetingType::cases() as $type)
                        @php
                            $isSelected = $meetingType === $type->value;
                        @endphp
                        <button type="button"
                                wire:click="selectMeetingType('{{ $type->value }}')"
                                aria-pressed="{{ $isSelected ? 'true' : 'false' }}"
                                class="text-left p-2 rounded-lg border-2 transition-colors min-h-[50px] flex items-start gap-2 {{ $isSelected ? 'bg-selected-tint border-navy' : 'bg-white border-border-subtle hover:bg-cream' }}">
                            <span class="mt-0.5 shrink-0 text-navy" aria-hidden="true">
                                @if ($type === \App\Enums\MeetingType::InPerson)
                                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 21h18M4 18h16M6 18V9m4 9V9m4 9V9m4 9V9M3 9l9-5 9 5" />
                                    </svg>
                                @else
                                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="m15.75 10.5 4.72-4.72a.75.75 0 0 1 1.28.53v11.38a.75.75 0 0 1-1.28.53l-4.72-4.72M4.5 18.75h9a2.25 2.25 0 0 0 2.25-2.25v-9a2.25 2.25 0 0 0-2.25-2.25h-9A2.25 2.25 0 0 0 2.25 7.5v9a2.25 2.25 0 0 0 2.25 2.25Z" />
                                    </svg>
                                @endif
                            </span>
                            <span>
                                <span class="block font-bold text-ink text-xs leading-tight">{{ $type->label($locale) }}</span>
                                <span class="block text-[11px] text-muted mt-0.5 leading-tight">{{ $type->description($locale) }}</span>
                            </span>
                        </button>
                    @endforeach
                </div>

                @if ($typeChangedNotice)
                    <p role="status" class="mt-1.5 bg-warning-bg text-warning-text text-[11px] px-2.5 py-1 rounded border border-warning-text/20">
                        {{ __('booking.form.type_changed_notice') }}
                    </p>
                @endif
            </section>

            {{-- 2. Email & OTP --}}
            <section class="{{ $emailVerified ? 'lg:col-span-7' : '' }} bg-white border border-border-subtle rounded-xl p-3 flex flex-col justify-center space-y-2">
                <div class="flex items-center justify-between gap-2">
                    <h2 class="text-sm font-bold text-navy">{{ __('booking.form.step_email_otp') }}</h2>
                    @if ($emailVerified)
                        <span role="status" class="inline-flex items-center gap-1 bg-[#ECF7F1] border border-success text-success px-2.5 py-0.5 rounded-md text-xs font-semibold">
                            <svg class="w-3.5 h-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" />
                            </svg>
                            <span>{{ __('booking.otp.verified_badge') }}</span>
                        </span>
                    @endif
                </div>

                <div>
                    <label for="booking_email" class="block text-xs font-semibold text-ink mb-1">
                        {{ __('booking.otp.email_label') }} <span class="text-danger">*</span>
                    </label>
                    <div class="flex flex-col sm:flex-row gap-2">
                        <input type="email"
                               id="booking_email"
                               wire:model.live.debounce.300ms="email"
                               placeholder="{{ __('booking.otp.email_placeholder') }}"
                               autocomplete="email"
                               required
                               @if ($otpSent || $emailVerified) readonly disabled @endif
                               class="flex-1 min-h-[40px] px-3 rounded-lg border border-border-subtle text-sm {{ ($otpSent || $emailVerified) ? 'bg-gray-100 text-muted cursor-not-allowed' : 'bg-white text-ink' }}">

                        @if (! $emailVerified)
                            <button type="button"
                                    wire:click="sendOtp"
                                    wire:loading.attr="disabled"
                                    x-bind:disabled="cooldown > 0"
                                    class="min-h-[40px] px-4 rounded-lg bg-navy hover:bg-navy-dark disabled:opacity-60 text-white font-semibold text-xs sm:text-sm shrink-0 transition-colors">
                                <span wire:loading.remove wire:target="sendOtp">
                                    <span x-show="cooldown === 0">{{ $otpSent ? __('booking.otp.resend_button') : __('booking.otp.send_button') }}</span>
                                    <span x-show="cooldown > 0" x-cloak x-text="'{{ $locale === 'hi' ? 'पुनः भेजें' : 'Resend' }} (' + cooldown + 's)'"></span>
                                </span>
                                <span wire:loading wire:target="sendOtp">...</span>
                            </button>
                        @endif
                    </div>

                    @if ($otpSent || $emailVerified)
                        <div class="mt-1">
                            <button type="button"
                                    wire:click="changeEmail"
                                    class="text-xs font-semibold text-navy underline hover:text-navy-dark py-0.5">
                                {{ __('booking.otp.change_email') }}
                            </button>
                        </div>
                    @endif

                    @error('email')
                        <p class="mt-1 text-xs text-danger">{{ $message }}</p>
                    @enderror
                </div>

                @if ($otpSent && ! $emailVerified)
                    <div class="bg-cream border border-border-subtle rounded-lg p-3 space-y-2">
                        <label for="booking_otp" class="block text-xs font-semibold text-ink">
                            {{ __('booking.otp.code_label') }} <span class="text-danger">*</span>
                        </label>
                        <div class="flex flex-col sm:flex-row gap-2">
                            <input type="text"
                                   id="booking_otp"
                                   wire:model="otpCode"
                                   inputmode="numeric"
                                   pattern="[0-9]{6}"
                                   maxlength="6"
                                   autocomplete="one-time-code"
                                   placeholder="000000"
                                   class="flex-1 min-h-[44px] px-3 rounded-lg border border-border-subtle bg-white text-ink text-base tracking-widest font-semibold">
                            <button type="button"
                                    wire:click="verifyOtp"
                                    wire:loading.attr="disabled"
                                    class="min-h-[44px] px-4 rounded-lg bg-saffron hover:bg-saffron-dark text-ink font-bold text-xs sm:text-sm shrink-0">
                                {{ __('booking.otp.verify_button') }}
                            </button>
                        </div>
                    </div>
                @endif

                @if (! $emailVerified && $otpFeedback)
                    <p role="status" class="text-xs text-navy bg-selected-tint px-3 py-2 rounded-lg">{{ $otpFeedback }}</p>
                @endif

                @if ($otpError)
                    <p role="alert" class="text-xs text-danger flex items-center gap-1.5">
                        <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 3.75h.008v.008H12v-.008Z"/></svg>
                        <span>{{ $otpError }}</span>
                    </p>
                @endif

                @if (! $emailVerified)
                    <p class="text-xs text-muted bg-cream border border-border-subtle rounded-lg px-3 py-2">
                        {{ __('booking.otp.verify_to_continue') }}
                    </p>
                @endif
            </section>
        </div>

        {{-- Rearranged Main Grid (visible only after OTP verified): Wide Section 3 (Left 7 cols) + Sections 4, 5, CAPTCHA & Submit (Right 5 cols) --}}
        @if ($emailVerified)
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-3 items-stretch">
                {{-- 3. Citizen Details (Wide 7 columns so Name/Mobile/Purpose sit in 1 row & Description has generous 500-word space) --}}
                <section class="lg:col-span-7 bg-white border border-border-subtle rounded-xl p-3.5 flex flex-col justify-between space-y-2.5">
                    <h2 class="text-sm sm:text-base font-bold text-navy">{{ __('booking.form.step_citizen_details') }}</h2>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
                        <div>
                            <label for="booking_name" class="block text-xs font-semibold text-ink mb-1">
                                {{ __('booking.form.name_label') }} <span class="text-danger">*</span>
                            </label>
                            <input type="text" id="booking_name" wire:model.blur="name" autocomplete="name" required
                                   class="w-full min-h-[42px] px-3 rounded-lg border border-border-subtle bg-white text-ink text-sm">
                            @error('name')
                                <p class="mt-1 text-[11px] text-danger">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="booking_mobile" class="block text-xs font-semibold text-ink mb-1">
                                {{ __('booking.form.mobile_label') }} <span class="text-danger">*</span>
                            </label>
                            <input type="tel" id="booking_mobile" wire:model.blur="mobile" inputmode="numeric" maxlength="10" autocomplete="tel" required
                                   class="w-full min-h-[42px] px-3 rounded-lg border border-border-subtle bg-white text-ink text-sm">
                            @error('mobile')
                                <p class="mt-1 text-[11px] text-danger">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="booking_purpose" class="block text-xs font-semibold text-ink mb-1">
                                {{ __('booking.form.purpose_label') }} <span class="text-danger">*</span>
                            </label>
                            <select id="booking_purpose" wire:model.blur="purposeId" required
                                    class="w-full min-h-[42px] px-2.5 rounded-lg border border-border-subtle bg-white text-ink text-sm">
                                <option value="">{{ __('booking.form.purpose_placeholder') }}</option>
                                @foreach ($purposes as $purpose)
                                    <option value="{{ $purpose->id }}">{{ $purpose->localizedName($locale) }}</option>
                                @endforeach
                            </select>
                            @error('purposeId')
                                <p class="mt-1 text-[11px] text-danger">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <div class="flex-1 flex flex-col"
                         x-data="{
                             hasDisallowed: false,
                             checkChars(el) {
                                 const disallowed = /[^\p{L}\p{M}\p{N}\s.,\-\/():?'\x22।]/u;
                                 this.hasDisallowed = disallowed.test(el.value);
                             }
                         }">
                        <div class="flex items-center justify-between mb-1">
                            <label for="booking_description" class="block text-xs font-semibold text-ink">
                                {{ __('booking.form.description_label') }} <span class="text-danger">*</span>
                            </label>
                            <span class="text-xs font-semibold {{ $charCount > 500 ? 'text-danger' : 'text-muted' }}">
                                {{ __('booking.form.chars_remaining', ['count' => $charCount]) }}
                            </span>
                        </div>
                        <textarea id="booking_description"
                                  wire:model.live.debounce.250ms="description"
                                  @input="checkChars($event.target)"
                                  rows="6"
                                  maxlength="500"
                                  placeholder="{{ __('booking.form.description_placeholder') }}"
                                  required
                                  class="w-full flex-1 min-h-[150px] lg:min-h-[185px] p-3 rounded-lg border border-border-subtle bg-white text-ink text-sm leading-relaxed"></textarea>
                        <p class="mt-1 text-[11px] {{ $errors->has('description') ? 'text-danger' : 'text-muted' }}">
                            {{ __('booking.form.description_allowed_hint') }}
                        </p>
                        <p x-show="hasDisallowed" x-cloak class="mt-0.5 text-[11px] text-danger font-semibold">
                            {{ __('booking.validation.description_chars') }}
                        </p>
                        @error('description')
                            <p class="mt-1 text-xs text-danger font-semibold">{{ $message }}</p>
                        @enderror
                    </div>
                </section>

                {{-- Right 5 columns: Section 4 (Dates), Section 5 (Document + Preview), CAPTCHA & Submit --}}
                <div class="lg:col-span-5 space-y-3 flex flex-col justify-between">
                    {{-- 4. Preferred Dates --}}
                    <section class="bg-white border border-border-subtle rounded-xl p-3 space-y-2">
                        <h2 class="text-sm font-bold text-navy">{{ __('booking.form.step_preferences') }}</h2>
                        <p class="text-[11px] text-warning-text bg-warning-bg border border-warning-text/20 rounded-lg px-2.5 py-1.5 leading-snug">
                            {{ __('booking.form.preferences_note') }}
                        </p>

                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-2">
                            @foreach ([1, 2, 3] as $num)
                                @php
                                    $isOptional = $num === 3;
                                    $dateVal = $selectedDates[$num];
                                    $otherSelected = array_values(array_filter(
                                        $selectedDates,
                                        fn (string $v, int $k): bool => $k !== $num && $v !== '',
                                        ARRAY_FILTER_USE_BOTH,
                                    ));
                                    $noticeMsg = $this->{"pref{$num}Notice"};
                                @endphp
                                <div x-data="{ open: false, monthIdx: 0 }"
                                     @click.outside="open = false"
                                     class="relative p-2 rounded-lg {{ $isOptional ? 'border-2 border-dashed border-border-subtle bg-cream/40' : 'border border-border-subtle bg-cream/40' }}">
                                    <div class="flex items-center justify-between mb-1">
                                        <span class="text-[11px] font-bold text-navy leading-tight">
                                            {{ __("booking.form.pref_{$num}") }}
                                        </span>
                                        @if ($dateVal !== '')
                                            <button type="button"
                                                    wire:click="selectPreferenceDate({{ $num }}, '')"
                                                    class="text-[10px] text-danger hover:underline font-semibold">
                                                {{ __('booking.form.clear_date') }}
                                            </button>
                                        @endif
                                    </div>

                                    <button type="button"
                                            @click="open = !open"
                                            aria-expanded="false"
                                            class="w-full min-h-[38px] px-2 py-1.5 rounded-lg border border-border-subtle bg-white text-left text-xs flex items-center justify-between gap-1 hover:border-navy">
                                        <span class="truncate {{ $dateVal !== '' ? 'font-semibold text-ink' : 'text-muted' }}">
                                            {{ $dateVal !== '' ? \App\Support\DateHelper::formatDate($dateVal, $locale) : __('booking.form.select_date') }}
                                        </span>
                                        <svg class="w-3.5 h-3.5 text-navy shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2H5a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2Z" />
                                        </svg>
                                    </button>

                                    {{-- Custom Calendar Popover --}}
                                    <div x-show="open"
                                         x-cloak
                                         class="absolute left-0 sm:left-auto {{ $num >= 2 ? 'sm:right-0' : 'sm:left-0' }} z-30 mt-1 w-64 bg-white border border-navy/30 rounded-xl shadow-lg p-3">
                                        @foreach ($calendarMonths as $mIdx => $month)
                                            <div x-show="monthIdx === {{ $mIdx }}">
                                                <div class="flex items-center justify-between mb-2">
                                                    <button type="button"
                                                            @click="if (monthIdx > 0) monthIdx--"
                                                            :disabled="monthIdx === 0"
                                                            class="w-7 h-7 rounded border border-border-subtle text-xs font-bold disabled:opacity-30 hover:bg-cream">
                                                        &lsaquo;
                                                    </button>
                                                    <span class="text-xs font-bold text-navy">{{ $month['label'] }}</span>
                                                    <button type="button"
                                                            @click="if (monthIdx < {{ count($calendarMonths) - 1 }}) monthIdx++"
                                                            :disabled="monthIdx >= {{ count($calendarMonths) - 1 }}"
                                                            class="w-7 h-7 rounded border border-border-subtle text-xs font-bold disabled:opacity-30 hover:bg-cream">
                                                        &rsaquo;
                                                    </button>
                                                </div>

                                                <div class="grid grid-cols-7 gap-1 text-center text-[10px] font-semibold text-muted mb-1">
                                                    <span>Su</span><span>Mo</span><span>Tu</span><span>We</span><span>Th</span><span>Fr</span><span>Sa</span>
                                                </div>

                                                <div class="space-y-1">
                                                    @foreach ($month['weeks'] as $week)
                                                        <div class="grid grid-cols-7 gap-1">
                                                            @foreach ($week as $cell)
                                                                @if ($cell === null)
                                                                    <span></span>
                                                                @else
                                                                    @php
                                                                        $dStr = $cell['date'];
                                                                        $inWindow = $dStr >= $minDate && $dStr <= $maxDate;
                                                                        $dayInfo = $bookableDates[$dStr] ?? null;
                                                                        $freeCount = $dayInfo['free_count'] ?? 0;
                                                                        $isBlockedDay = (bool) ($dayInfo['is_blocked'] ?? false);
                                                                        $blockedReason = $dayInfo['blocked_reason'] ?? __('booking.slot_reasons.blocked');
                                                                        $isSelectedHere = $dateVal === $dStr;
                                                                        $isSelectedElsewhere = in_array($dStr, $otherSelected, true);
                                                                        $isDisabled = ! $inWindow || $freeCount === 0 || $isSelectedElsewhere;
                                                                    @endphp
                                                                    <button type="button"
                                                                            @if ($isDisabled) disabled @endif
                                                                            @if (! $isDisabled)
                                                                                wire:click="selectPreferenceDate({{ $num }}, '{{ $dStr }}')"
                                                                                @click="open = false"
                                                                            @endif
                                                                            @if ($isSelectedElsewhere)
                                                                                title="{{ __('booking.form.already_selected_date') }}"
                                                                            @elseif ($isBlockedDay && $inWindow)
                                                                                title="{{ $blockedReason }}"
                                                                            @endif
                                                                            class="h-7 rounded text-xs font-medium transition-colors
                                                                                {{ $isSelectedHere ? 'bg-navy text-white font-bold' : '' }}
                                                                                {{ $isSelectedElsewhere ? 'bg-amber-100 text-warning-text line-through cursor-not-allowed' : '' }}
                                                                                {{ ! $isSelectedHere && ! $isSelectedElsewhere && $isBlockedDay && $inWindow ? 'bg-red-50 text-danger/70 line-through cursor-not-allowed' : '' }}
                                                                                {{ ! $isSelectedHere && ! $isSelectedElsewhere && ! $isBlockedDay && $isDisabled ? 'text-gray-300 cursor-not-allowed' : '' }}
                                                                                {{ ! $isSelectedHere && ! $isDisabled ? 'hover:bg-selected-tint text-ink' : '' }}">
                                                                        {{ $cell['day'] }}
                                                                    </button>
                                                                @endif
                                                            @endforeach
                                                        </div>
                                                    @endforeach
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>

                                    @error("pref{$num}Date")
                                        <p class="mt-1 text-[11px] text-danger">{{ $message }}</p>
                                    @enderror
                                    @if ($noticeMsg)
                                        <p class="mt-1 text-[11px] text-warning-text">{{ $noticeMsg }}</p>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    </section>

                    {{-- 5. Document upload + live Image/PDF preview beside it --}}
                    <section class="bg-white border border-border-subtle rounded-xl p-3"
                             x-data="{
                                 previewUrl: null,
                                 previewType: null,
                                 fileName: '',
                                 fileSize: '',
                                 handleFile(event) {
                                     if (this.previewUrl) {
                                         URL.revokeObjectURL(this.previewUrl);
                                         this.previewUrl = null;
                                     }
                                     const file = event.target.files[0];
                                     if (!file) {
                                         this.previewType = null;
                                         this.fileName = '';
                                         this.fileSize = '';
                                         return;
                                     }
                                     this.fileName = file.name;
                                     this.fileSize = (file.size / 1024).toFixed(0) + ' KB';
                                     if (file.type.startsWith('image/')) {
                                         this.previewType = 'image';
                                         this.previewUrl = URL.createObjectURL(file);
                                     } else if (file.type === 'application/pdf') {
                                         this.previewType = 'pdf';
                                         this.previewUrl = URL.createObjectURL(file);
                                     } else {
                                         this.previewType = 'other';
                                     }
                                 }
                             }">
                        <h2 class="text-sm font-bold text-navy mb-1.5">{{ __('booking.form.step_document') }}</h2>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 items-stretch">
                            <div class="flex flex-col justify-between space-y-1.5">
                                <label for="booking_document" class="block text-[11px] font-medium text-muted">
                                    {{ __('booking.form.document_label') }}
                                </label>
                                <input type="file"
                                       id="booking_document"
                                       wire:model="document"
                                       @change="handleFile($event)"
                                       accept=".pdf,.jpg,.jpeg,.png"
                                       class="block w-full text-[11px] text-ink file:mr-2 file:py-1.5 file:px-2.5 file:rounded-lg file:border file:border-navy file:bg-selected-tint file:text-navy file:font-semibold hover:file:bg-navy hover:file:text-white">
                                @if ($document)
                                    <p class="text-[11px] text-success font-medium truncate">
                                        {{ __('booking.form.document_selected', ['name' => $document->getClientOriginalName()]) }}
                                    </p>
                                @endif
                                @error('document')
                                    <p class="text-[11px] text-danger">{{ $message }}</p>
                                @enderror
                            </div>

                            <div class="border border-dashed border-border-subtle rounded-lg bg-cream/60 p-2 flex flex-col items-center justify-center min-h-[82px]">
                                <template x-if="!previewType">
                                    <p class="text-[11px] text-muted text-center px-1">{{ __('booking.form.no_preview') }}</p>
                                </template>

                                <template x-if="previewType === 'image' && previewUrl">
                                    <div class="w-full space-y-0.5 text-center">
                                        <img :src="previewUrl" :alt="fileName" class="w-full h-16 object-contain rounded bg-white border border-border-subtle">
                                        <p class="text-[10px] text-muted truncate" x-text="fileName + ' (' + fileSize + ')'"></p>
                                    </div>
                                </template>

                                <template x-if="previewType === 'pdf' && previewUrl">
                                    <div class="w-full space-y-0.5">
                                        <iframe :src="previewUrl" title="PDF Preview" class="w-full h-16 rounded border border-border-subtle bg-white"></iframe>
                                        <p class="text-[10px] text-navy font-medium truncate" x-text="'PDF: ' + fileName + ' (' + fileSize + ')'"></p>
                                    </div>
                                </template>
                            </div>
                        </div>
                    </section>

                    {{-- Numeric CAPTCHA + Submit --}}
                    <section class="bg-white border border-border-subtle rounded-xl p-3 space-y-2">
                        <label for="booking_captcha" class="block text-xs font-bold text-navy">
                            {{ __('booking.captcha.label') }} <span class="text-danger">*</span>
                        </label>
                        <div class="flex flex-wrap items-center gap-2">
                            <img src="{{ route('captcha.image', ['v' => $captchaSeed]) }}"
                                 alt="{{ __('booking.captcha.image_alt') }}"
                                 class="h-10 w-auto rounded-lg border border-border-subtle shrink-0">

                            <button type="button"
                                    wire:click="refreshCaptcha"
                                    class="min-h-[40px] px-2.5 rounded-lg border border-navy text-navy hover:bg-selected-tint text-xs font-semibold shrink-0">
                                {{ __('booking.captcha.refresh') }}
                            </button>

                            <input type="text"
                                   id="booking_captcha"
                                   wire:model="captchaCode"
                                   inputmode="numeric"
                                   pattern="[0-9]{5}"
                                   maxlength="5"
                                   autocomplete="off"
                                   placeholder="{{ __('booking.captcha.placeholder') }}"
                                   required
                                   class="flex-1 min-w-[90px] min-h-[40px] px-3 rounded-lg border border-border-subtle bg-white text-ink text-sm font-bold tracking-widest">
                        </div>
                        @error('captchaCode')
                            <p class="text-xs text-danger font-semibold">{{ $message }}</p>
                        @enderror

                        <button type="submit"
                                wire:loading.attr="disabled"
                                class="w-full min-h-[44px] px-5 py-2 rounded-lg bg-saffron hover:bg-saffron-dark disabled:opacity-60 text-ink font-bold text-sm sm:text-base transition-colors">
                            <span wire:loading.remove wire:target="confirmSubmission">{{ __('booking.form.submit') }}</span>
                            <span wire:loading wire:target="confirmSubmission">{{ __('booking.form.submitting') }}</span>
                        </button>
                        <p class="text-[11px] text-center text-muted">{{ __('booking.form.helper') }}</p>
                    </section>
                </div>
            </div>
        @endif
    </form>

    {{-- Confirmation Popup Modal before final submission --}}
    @if ($showConfirmModal)
        @php
            $selectedPurpose = $purposes->firstWhere('id', (int) $purposeId);
            $meetingTypeEnum = \App\Enums\MeetingType::tryFrom($meetingType);
        @endphp
        <div role="dialog"
             aria-modal="true"
             aria-labelledby="confirm-modal-title"
             @keydown.escape.window="$wire.closeConfirmModal()"
             class="fixed inset-0 z-50 flex items-center justify-center bg-ink/60 p-4">
            <div class="bg-white border border-border-subtle rounded-xl shadow-xl max-w-lg w-full p-5 space-y-4">
                <div class="flex items-start justify-between gap-3 border-b border-border-subtle pb-3">
                    <div>
                        <h3 id="confirm-modal-title" class="text-lg font-bold text-navy">
                            {{ __('booking.form.confirm_modal.title') }}
                        </h3>
                        <p class="text-xs text-muted mt-0.5">
                            {{ __('booking.form.confirm_modal.subtitle') }}
                        </p>
                    </div>
                    <button type="button"
                            wire:click="closeConfirmModal"
                            aria-label="{{ __('booking.form.confirm_modal.edit_btn') }}"
                            class="w-8 h-8 rounded-lg text-muted hover:bg-cream flex items-center justify-center">
                        &times;
                    </button>
                </div>

                <dl class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 text-xs sm:text-sm">
                    <div class="bg-cream/60 rounded-lg p-2.5">
                        <dt class="text-[11px] text-muted">{{ __('booking.form.step_meeting_type') }}</dt>
                        <dd class="font-bold text-ink">{{ $meetingTypeEnum?->label($locale) }}</dd>
                    </div>
                    <div class="bg-cream/60 rounded-lg p-2.5">
                        <dt class="text-[11px] text-muted">{{ __('booking.form.purpose_label') }}</dt>
                        <dd class="font-bold text-ink">{{ $selectedPurpose?->localizedName($locale) }}</dd>
                    </div>
                    <div class="bg-cream/60 rounded-lg p-2.5">
                        <dt class="text-[11px] text-muted">{{ __('booking.form.name_label') }}</dt>
                        <dd class="font-semibold text-ink">{{ $name }}</dd>
                    </div>
                    <div class="bg-cream/60 rounded-lg p-2.5">
                        <dt class="text-[11px] text-muted">{{ __('booking.form.mobile_label') }}</dt>
                        <dd class="font-semibold text-ink">{{ $mobile }}</dd>
                    </div>
                    <div class="sm:col-span-2 bg-cream/60 rounded-lg p-2.5">
                        <dt class="text-[11px] text-muted">{{ __('booking.otp.email_label') }}</dt>
                        <dd class="font-semibold text-ink">{{ $email }}</dd>
                    </div>
                    <div class="sm:col-span-2 bg-cream/60 rounded-lg p-2.5">
                        <dt class="text-[11px] text-muted mb-1">{{ __('booking.form.step_preferences') }}</dt>
                        <dd class="flex flex-wrap gap-1.5">
                            <span class="px-2 py-0.5 rounded bg-selected-tint text-navy text-xs font-semibold">
                                1: {{ \App\Support\DateHelper::formatDate($pref1Date, $locale) }}
                            </span>
                            <span class="px-2 py-0.5 rounded bg-selected-tint text-navy text-xs font-semibold">
                                2: {{ \App\Support\DateHelper::formatDate($pref2Date, $locale) }}
                            </span>
                            @if ($pref3Date !== '')
                                <span class="px-2 py-0.5 rounded bg-selected-tint text-navy text-xs font-semibold">
                                    3: {{ \App\Support\DateHelper::formatDate($pref3Date, $locale) }}
                                </span>
                            @endif
                        </dd>
                    </div>
                    <div class="sm:col-span-2 bg-cream/60 rounded-lg p-2.5">
                        <dt class="text-[11px] text-muted">{{ __('booking.form.description_label') }}</dt>
                        <dd class="text-xs text-ink line-clamp-3">{{ $description }}</dd>
                    </div>
                    <div class="sm:col-span-2 bg-cream/60 rounded-lg p-2.5">
                        <dt class="text-[11px] text-muted">{{ __('booking.form.step_document') }}</dt>
                        <dd class="text-xs font-medium text-ink">
                            {{ $document ? $document->getClientOriginalName() : __('booking.form.confirm_modal.document_none') }}
                        </dd>
                    </div>
                </dl>

                <div class="flex flex-col-reverse sm:flex-row justify-end gap-2.5 pt-2 border-t border-border-subtle">
                    <button type="button"
                            wire:click="closeConfirmModal"
                            wire:loading.attr="disabled"
                            class="min-h-[44px] px-4 py-2 rounded-lg border border-navy text-navy hover:bg-selected-tint font-semibold text-sm">
                        {{ __('booking.form.confirm_modal.edit_btn') }}
                    </button>
                    <button type="button"
                            wire:click="submit"
                            wire:loading.attr="disabled"
                            class="min-h-[44px] px-5 py-2 rounded-lg bg-saffron hover:bg-saffron-dark disabled:opacity-60 text-ink font-bold text-sm">
                        <span wire:loading.remove wire:target="submit">{{ __('booking.form.confirm_modal.confirm_btn') }}</span>
                        <span wire:loading wire:target="submit">{{ __('booking.form.submitting') }}</span>
                    </button>
                </div>
            </div>
        </div>
    @endif
</div>
