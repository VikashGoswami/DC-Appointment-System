<div>
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
        <div>
            <label for="slot_picker_date_{{ $priority }}" class="block text-xs font-semibold text-muted mb-1">
                {{ __('booking.form.date_label') }} @if ($required)<span class="text-danger">*</span>@endif
            </label>
            <input type="date"
                   id="slot_picker_date_{{ $priority }}"
                   wire:model.live="date"
                   min="{{ $minDate }}"
                   max="{{ $maxDate }}"
                   class="w-full min-h-[48px] px-3 rounded-lg border border-border-subtle bg-white text-ink">
        </div>

        <div>
            <label for="slot_picker_time_{{ $priority }}" class="block text-xs font-semibold text-muted mb-1">
                {{ __('booking.form.time_label') }} @if ($required)<span class="text-danger">*</span>@endif
            </label>
            <select id="slot_picker_time_{{ $priority }}"
                    wire:model="selectedStart"
                    @if ($date === '' || empty($slots)) disabled @endif
                    class="w-full min-h-[48px] px-3 rounded-lg border border-border-subtle bg-white text-ink disabled:bg-gray-100">
                @if ($date === '')
                    <option value="">{{ __('booking.form.select_date_first') }}</option>
                @elseif (empty($slots))
                    <option value="">{{ $notice ?? __('booking.slot_reasons.no_slots_day') }}</option>
                @else
                    <option value="">{{ __('booking.form.select_time') }}</option>
                    @foreach ($slots as $slot)
                        <option value="{{ $slot['start'] }}" @if (! $slot['is_free']) disabled @endif>
                            {{ $slot['label'] }}@if (! $slot['is_free'] && $slot['reason']) ({{ $slot['reason'] }})@endif
                        </option>
                    @endforeach
                @endif
            </select>
        </div>
    </div>
</div>
