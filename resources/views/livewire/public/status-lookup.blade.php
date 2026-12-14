<div class="bg-white border border-border-subtle rounded-xl p-6 space-y-5">
    @if ($errorMessage)
        <div role="alert" class="bg-[#FDF2F2] border border-danger rounded-lg p-3.5 text-sm text-danger flex items-center gap-2">
            <svg class="w-5 h-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 3.75h.008v.008H12v-.008Z" />
            </svg>
            <span>{{ $errorMessage }}</span>
        </div>
    @endif

    <form wire:submit="lookup" class="space-y-4">
        <div>
            <label for="status_ref_no" class="block text-sm font-semibold text-ink mb-1.5">
                {{ __('booking.status.ref_label') }} <span class="text-danger">*</span>
            </label>
            <input type="text" id="status_ref_no" wire:model="refNo"
                   placeholder="{{ __('booking.status.ref_placeholder') }}"
                   required
                   class="w-full min-h-[48px] px-3.5 rounded-lg border border-border-subtle bg-white text-ink uppercase">
            @error('refNo')
                <p class="mt-1 text-sm text-danger">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="status_email" class="block text-sm font-semibold text-ink mb-1.5">
                {{ __('booking.status.email_label') }} <span class="text-danger">*</span>
            </label>
            <input type="email" id="status_email" wire:model="email"
                   placeholder="{{ __('booking.otp.email_placeholder') }}"
                   required
                   class="w-full min-h-[48px] px-3.5 rounded-lg border border-border-subtle bg-white text-ink">
            @error('email')
                <p class="mt-1 text-sm text-danger">{{ $message }}</p>
            @enderror
        </div>

        <button type="submit"
                wire:loading.attr="disabled"
                class="w-full min-h-[48px] px-6 py-3 rounded-lg bg-saffron hover:bg-saffron-dark text-ink font-bold text-base">
            {{ __('booking.status.lookup_btn') }}
        </button>
    </form>
</div>
