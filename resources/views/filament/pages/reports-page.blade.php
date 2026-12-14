<x-filament-panels::page>
    <style>
        .dc-rep-filter {
            display: flex;
            flex-wrap: wrap;
            align-items: flex-end;
            gap: 1rem;
            background: #ffffff;
            border: 1px solid #e4e4e7;
            border-radius: 0.75rem;
            padding: 1rem 1.25rem;
            margin-bottom: 1.5rem;
        }
        .dark .dc-rep-filter {
            background: #18181b;
            border-color: #27272a;
        }
        .dc-rep-input {
            border: 1px solid #d4d4d8;
            border-radius: 0.5rem;
            padding: 0.45rem 0.7rem;
            font-size: 0.875rem;
            background: #ffffff;
            color: #09090b;
        }
        .dark .dc-rep-input {
            background: #09090b;
            border-color: #3f3f46;
            color: #fafafa;
        }
        .dc-rep-grid {
            display: grid;
            grid-template-columns: 1fr;
            gap: 1.5rem;
        }
        @media (min-width: 768px) {
            .dc-rep-grid {
                grid-template-columns: repeat(3, minmax(0, 1fr));
            }
        }
        .dc-rep-row {
            display: flex;
            justify-content: space-between;
            border-bottom: 1px solid #f4f4f5;
            padding: 0.45rem 0;
            font-size: 0.875rem;
        }
        .dark .dc-rep-row {
            border-bottom-color: #27272a;
        }
    </style>

    <div>
        <div class="dc-rep-filter">
            <div>
                <label style="display: block; font-size: 0.75rem; font-weight: 500; color: #71717a; margin-bottom: 0.25rem;">From Date</label>
                <input type="date" wire:model.live="fromDate" class="dc-rep-input">
            </div>
            <div>
                <label style="display: block; font-size: 0.75rem; font-weight: 500; color: #71717a; margin-bottom: 0.25rem;">To Date</label>
                <input type="date" wire:model.live="toDate" class="dc-rep-input">
            </div>
        </div>

        <div class="dc-rep-grid">
            <x-filament::section heading="By Status">
                <dl style="margin: 0;">
                    @foreach ($this->statusCounts as $label => $count)
                        <div class="dc-rep-row">
                            <dt>{{ $label }}</dt>
                            <dd style="margin: 0; font-weight: 700;">{{ $count }}</dd>
                        </div>
                    @endforeach
                </dl>
            </x-filament::section>

            <x-filament::section heading="By Purpose">
                <dl style="margin: 0;">
                    @forelse ($this->purposeCounts as $row)
                        <div class="dc-rep-row">
                            <dt>{{ $row['purpose'] }}</dt>
                            <dd style="margin: 0; font-weight: 700;">{{ $row['total'] }}</dd>
                        </div>
                    @empty
                        <p style="font-size: 0.875rem; color: #71717a; margin: 0;">No requests in range.</p>
                    @endforelse
                </dl>
            </x-filament::section>

            <x-filament::section heading="Requests Per Day">
                <dl style="margin: 0; max-height: 18rem; overflow-y: auto;">
                    @forelse ($this->dailyCounts as $row)
                        <div class="dc-rep-row">
                            <dt>{{ $row['day'] }}</dt>
                            <dd style="margin: 0; font-weight: 700;">{{ $row['total'] }}</dd>
                        </div>
                    @empty
                        <p style="font-size: 0.875rem; color: #71717a; margin: 0;">No requests in range.</p>
                    @endforelse
                </dl>
            </x-filament::section>
        </div>
    </div>
</x-filament-panels::page>
