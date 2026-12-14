@php
    $req = $this->getRecord()->loadMissing(['purpose', 'appointment', 'auditLogs.user', 'latestProposal', 'recommendedByUser']);
    $canApprove = auth()->user()?->can('approve', $req) ?? false;
    $canReject = auth()->user()?->can('reject', $req) ?? false;
    $canRecommend = auth()->user()?->can('recommend', $req) ?? false;
    $canEditPrefSlot = auth()->user()?->can('editPreferenceSlot', $req) ?? false;
    $hasDocument = ! empty($req->document_path);
    $docUrl = $hasDocument ? route('admin.requests.document', $req) : null;
    $docExt = $hasDocument ? strtolower(pathinfo((string) ($req->document_original_name ?: $req->document_path), PATHINFO_EXTENSION)) : '';
    $isImageDoc = in_array($docExt, ['jpg', 'jpeg', 'png', 'webp', 'gif'], true);
    $isPdfDoc = $docExt === 'pdf';
@endphp

<x-filament-panels::page>
    <style>
        .dc-admin-layout {
            display: grid;
            grid-template-columns: 1fr;
            gap: 1.5rem;
            align-items: start;
        }
        @media (min-width: 1024px) {
            .dc-admin-layout {
                grid-template-columns: minmax(0, 7fr) minmax(0, 5fr);
            }
        }
        .dc-stack {
            display: flex;
            flex-direction: column;
            gap: 1.5rem;
            min-width: 0;
        }
        .dc-card {
            background-color: #ffffff;
            border: 1px solid #e4e4e7;
            border-radius: 0.75rem;
            box-shadow: 0 1px 2px 0 rgba(0, 0, 0, 0.04);
            overflow: hidden;
        }
        .dark .dc-card {
            background-color: #18181b;
            border-color: #27272a;
        }
        .dc-card-header {
            padding: 1rem 1.25rem;
            border-bottom: 1px solid #e4e4e7;
            background-color: #fafafa;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 0.75rem;
        }
        .dark .dc-card-header {
            background-color: rgba(39, 39, 42, 0.55);
            border-bottom-color: #27272a;
        }
        .dc-card-title {
            font-size: 1rem;
            font-weight: 600;
            color: #09090b;
            margin: 0;
        }
        .dark .dc-card-title {
            color: #fafafa;
        }
        .dc-card-subtitle {
            font-size: 0.75rem;
            color: #71717a;
            margin: 0.2rem 0 0 0;
        }
        .dark .dc-card-subtitle {
            color: #a1a1aa;
        }
        .dc-card-body {
            padding: 1.25rem;
            display: flex;
            flex-direction: column;
            gap: 1rem;
        }
        .dc-fields-grid {
            display: grid;
            grid-template-columns: 1fr;
            gap: 0.875rem;
        }
        @media (min-width: 640px) {
            .dc-fields-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }
        .dc-field-box {
            background-color: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 0.5rem;
            padding: 0.65rem 0.875rem;
        }
        .dark .dc-field-box {
            background-color: rgba(39, 39, 42, 0.45);
            border-color: #3f3f46;
        }
        .dc-field-full {
            grid-column: 1 / -1;
        }
        .dc-field-label {
            display: block;
            font-size: 0.6875rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            color: #64748b;
            margin-bottom: 0.25rem;
        }
        .dark .dc-field-label {
            color: #a1a1aa;
        }
        .dc-field-value {
            font-size: 0.875rem;
            font-weight: 500;
            color: #0f172a;
            word-break: break-word;
            line-height: 1.5;
        }
        .dark .dc-field-value {
            color: #f4f4f5;
        }
        .dc-input,
        .dc-textarea {
            width: 100%;
            border: 1px solid #d4d4d8;
            border-radius: 0.5rem;
            padding: 0.55rem 0.75rem;
            font-size: 0.875rem;
            background-color: #ffffff;
            color: #09090b;
            box-sizing: border-box;
        }
        .dark .dc-input,
        .dark .dc-textarea {
            background-color: #09090b;
            border-color: #3f3f46;
            color: #fafafa;
        }
        .dc-input:focus,
        .dc-textarea:focus {
            outline: 2px solid #12305A;
            outline-offset: 1px;
        }
        .dc-doc-frame {
            width: 100%;
            height: 18rem;
            border: 1px solid #e2e8f0;
            border-radius: 0.5rem;
            background-color: #f1f5f9;
            overflow: hidden;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .dark .dc-doc-frame {
            background-color: #09090b;
            border-color: #27272a;
        }
        .dc-doc-frame img {
            max-width: 100%;
            max-height: 100%;
            width: auto;
            height: auto;
            object-fit: contain;
            display: block;
        }
        .dc-doc-frame iframe {
            width: 100%;
            height: 100%;
            border: 0;
            display: block;
            background: #ffffff;
        }
        .dc-doc-actions {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 0.625rem;
            padding-top: 0.25rem;
        }
        .dc-pref-card {
            border: 1px solid #e4e4e7;
            border-radius: 0.625rem;
            padding: 0.875rem 1rem;
            background-color: #fafafa;
            display: flex;
            flex-direction: column;
            gap: 0.45rem;
        }
        .dark .dc-pref-card {
            background-color: rgba(39, 39, 42, 0.35);
            border-color: #3f3f46;
        }
        .dc-pref-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.5rem;
        }
        .dc-audit-item {
            border-left: 2px solid #12305A;
            padding-left: 0.875rem;
            padding-bottom: 0.5rem;
        }
        .dc-audit-pre {
            margin-top: 0.375rem;
            font-size: 0.72rem;
            background-color: #f4f4f5;
            border: 1px solid #e4e4e7;
            padding: 0.5rem;
            border-radius: 0.375rem;
            overflow-x: auto;
        }
        .dark .dc-audit-pre {
            background-color: #09090b;
            border-color: #27272a;
        }
        .dc-modal-backdrop {
            position: fixed;
            inset: 0;
            z-index: 9999;
            background-color: rgba(9, 9, 11, 0.82);
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 1.25rem;
        }
        .dc-modal-panel {
            background-color: #ffffff;
            border: 1px solid #e4e4e7;
            border-radius: 0.75rem;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.45);
            width: 100%;
            max-width: 72rem;
            height: 88vh;
            display: flex;
            flex-direction: column;
            overflow: hidden;
        }
        .dark .dc-modal-panel {
            background-color: #18181b;
            border-color: #3f3f46;
        }
        .dc-modal-body {
            flex: 1;
            min-height: 0;
            background-color: #f1f5f9;
            padding: 1rem;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: auto;
        }
        .dark .dc-modal-body {
            background-color: #09090b;
        }
        .dc-modal-body img {
            max-width: 100%;
            max-height: 100%;
            width: auto;
            height: auto;
            object-fit: contain;
            display: block;
            border-radius: 0.375rem;
        }
        .dc-modal-body iframe {
            width: 100%;
            height: 100%;
            border: 0;
            border-radius: 0.375rem;
            background: #ffffff;
        }
    </style>

    <div x-data="{ docFullscreen: false }"
         @keydown.escape.window="docFullscreen = false">

        <div class="dc-admin-layout">
            {{-- LEFT SIDE: Citizen Form Fields, Priority & Office Notes, Audit Trail --}}
            <div class="dc-stack">
                <div class="dc-card">
                    <div class="dc-card-header">
                        <div>
                            <h2 class="dc-card-title">Citizen Form Submission</h2>
                            <p class="dc-card-subtitle">
                                Request ID: <strong>{{ $req->ref_no }}</strong>
                                &middot; Submitted {{ $req->created_at?->format('d M Y, h:i A') }}
                            </p>
                        </div>

                        {{-- Status & Priority Badges in Card Header Right Corner --}}
                        <div style="display: flex; align-items: center; gap: 0.5rem; margin-left: auto;">
                            @if ($req->is_priority)
                                <x-filament::badge color="warning" icon="heroicon-s-star">
                                    Priority
                                </x-filament::badge>
                            @endif
                            <x-filament::badge :color="$req->status->badgeColor()" size="lg">
                                {{ $req->status->label('en') }}
                            </x-filament::badge>
                        </div>
                    </div>

                    <div class="dc-card-body">
                        <div class="dc-fields-grid">
                            <div class="dc-field-box">
                                <span class="dc-field-label">Citizen Name</span>
                                <div class="dc-field-value" style="font-weight: 600;">{{ $req->name }}</div>
                            </div>

                            <div class="dc-field-box">
                                <span class="dc-field-label">Meeting Mode</span>
                                <div style="margin-top: 0.15rem;">
                                    <x-filament::badge
                                        :color="$req->meeting_type->badgeColor()"
                                        :icon="$req->meeting_type === \App\Enums\MeetingType::InPerson ? 'heroicon-o-building-office' : 'heroicon-o-video-camera'">
                                        {{ $req->meeting_type->label('en') }}
                                    </x-filament::badge>
                                </div>
                            </div>

                            <div class="dc-field-box">
                                <span class="dc-field-label">Email Address</span>
                                <div class="dc-field-value">{{ $req->email }}</div>
                            </div>

                            <div class="dc-field-box">
                                <span class="dc-field-label">Mobile Number</span>
                                <div class="dc-field-value">{{ $req->mobile }}</div>
                            </div>

                            <div class="dc-field-box dc-field-full">
                                <span class="dc-field-label">Purpose of Meeting</span>
                                <div class="dc-field-value" style="font-weight: 600;">
                                    {{ $req->purpose?->name_en }}
                                    @if ($req->purpose?->name_hi)
                                        <span style="font-weight: 400; color: #64748b;">({{ $req->purpose->name_hi }})</span>
                                    @endif
                                </div>
                            </div>

                            <div class="dc-field-box dc-field-full">
                                <span class="dc-field-label">Description</span>
                                <div class="dc-field-value" style="white-space: pre-line;">{{ $req->description }}</div>
                            </div>
                        </div>

                        @if ($req->rejection_reason)
                            <div style="border-radius: 0.5rem; background: #fef2f2; border: 1px solid #fecaca; padding: 0.875rem;">
                                <span style="display: block; font-size: 0.75rem; font-weight: 700; color: #b91c1c; margin-bottom: 0.25rem;">Rejection Reason</span>
                                <div style="font-size: 0.875rem; color: #7f1d1d;">{{ $req->rejection_reason }}</div>
                            </div>
                        @endif

                        @if ($req->cancellation_reason)
                            <div class="dc-field-box">
                                <span class="dc-field-label">Cancellation Reason ({{ ucfirst((string) $req->cancelled_by) }})</span>
                                <div class="dc-field-value">{{ $req->cancellation_reason }}</div>
                            </div>
                        @endif
                    </div>
                </div>

                <x-filament::section heading="Priority & Office Notes" icon="heroicon-o-pencil-square">
                    <form wire:submit="saveNotesAndPriority" style="display: flex; flex-direction: column; gap: 1rem;">
                        <label style="display: flex; align-items: center; gap: 0.5rem; font-size: 0.875rem; font-weight: 500; cursor: pointer;">
                            <input type="checkbox" wire:model="priorityToggle" style="width: 1rem; height: 1rem;">
                            <span>Mark as Priority (elderly, disabled, urgent)</span>
                        </label>

                        <div>
                            <label class="dc-field-label" style="text-transform: none; font-size: 0.75rem;">Priority Note</label>
                            <input type="text" wire:model="priorityNoteInput"
                                   placeholder="Reason for priority handling..."
                                   class="dc-input">
                        </div>

                        <div>
                            <label class="dc-field-label" style="text-transform: none; font-size: 0.75rem;">Internal Admin Remark</label>
                            <textarea wire:model="adminRemarkInput" rows="3"
                                      placeholder="Internal office notes (not shown to citizen)..."
                                      class="dc-textarea"></textarea>
                        </div>

                        <div>
                            <x-filament::button type="submit" size="sm" icon="heroicon-o-check">
                                Save Notes & Priority
                            </x-filament::button>
                        </div>
                    </form>
                </x-filament::section>

                <x-filament::section heading="Activity & Audit History" icon="heroicon-o-shield-check" collapsible>
                    @if ($req->auditLogs->isEmpty())
                        <p style="font-size: 0.875rem; color: #71717a;">No activity recorded yet.</p>
                    @else
                        <div style="display: flex; flex-direction: column; gap: 0.85rem; font-size: 0.8125rem;">
                            @foreach ($req->auditLogs as $log)
                                @php
                                    $summary = $log->humanSummary();
                                @endphp
                                <div class="dc-audit-item">
                                    <div style="display: flex; flex-wrap: wrap; justify-content: space-between; gap: 0.5rem; font-weight: 600;">
                                        <span>{{ $log->humanTitle() }}</span>
                                        <span style="color: #71717a; font-weight: 400; font-size: 0.75rem;">
                                            {{ $log->created_at?->format('d M Y, h:i A') }}
                                        </span>
                                    </div>
                                    <div style="color: #64748b; font-size: 0.75rem; margin-top: 0.15rem;">
                                        By {{ $log->user?->name ?? 'Citizen / System' }}
                                    </div>
                                    @if ($summary)
                                        <p style="margin: 0.3rem 0 0 0; font-size: 0.8125rem; color: #334155;">
                                            {{ $summary }}
                                        </p>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    @endif
                </x-filament::section>
            </div>

            {{-- RIGHT SIDE: Supporting Document Preview + Fullscreen Button, Confirmed Appointment, Live Preferences --}}
            <div class="dc-stack">
                @if ($req->meeting_type === \App\Enums\MeetingType::Video && config('booking.meet_provider') === 'google' && $req->status === \App\Enums\RequestStatus::Pending)
                    @php
                        $googleProvider = app(\App\Services\Meet\GoogleCalendarMeetProvider::class);
                        $googleConnected = $googleProvider->isConnected();
                    @endphp
                    @if (! $googleConnected && $canApprove)
                        <div class="dc-card" style="border-color: #fcd34d;">
                            <div class="dc-card-header" style="background-color: #fffbeb; border-bottom-color: #fde68a;">
                                <div>
                                    <h3 class="dc-card-title" style="font-size: 0.9375rem; color: #92400e;">Google Calendar Not Connected</h3>
                                    <p class="dc-card-subtitle" style="color: #78350f;">Connect Google once to auto-generate &amp; email Google Meet links on approval.</p>
                                </div>
                                <x-filament::button
                                    tag="a"
                                    size="sm"
                                    color="primary"
                                    icon="heroicon-o-link"
                                    href="{{ route('google.connect') }}">
                                    Connect Google
                                </x-filament::button>
                            </div>
                        </div>
                    @endif
                @endif

                @if ($hasDocument && $docUrl)
                    <div class="dc-card">
                        <div class="dc-card-header">
                            <div style="display: flex; align-items: center; gap: 0.5rem; min-width: 0;">
                                <x-filament::icon icon="heroicon-o-paper-clip" style="width: 1.1rem; height: 1.1rem; flex-shrink: 0;" />
                                <h3 class="dc-card-title" style="font-size: 0.9375rem;">Supporting Document</h3>
                            </div>
                            <x-filament::badge color="gray" size="sm">
                                {{ strtoupper($docExt ?: 'FILE') }}
                            </x-filament::badge>
                        </div>

                        <div class="dc-card-body">
                            <p style="font-size: 0.75rem; color: #71717a; margin: 0; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;"
                               title="{{ $req->document_original_name }}">
                                {{ $req->document_original_name ?? basename((string) $req->document_path) }}
                            </p>

                            <div class="dc-doc-frame">
                                @if ($isImageDoc)
                                    <img src="{{ $docUrl }}"
                                         alt="{{ $req->document_original_name ?? 'Uploaded document' }}">
                                @elseif ($isPdfDoc)
                                    <iframe src="{{ $docUrl }}"
                                            title="{{ $req->document_original_name ?? 'PDF Document' }}"></iframe>
                                @else
                                    <div style="font-size: 0.75rem; color: #71717a; padding: 1rem; text-align: center;">
                                        Preview not available for this file type.
                                    </div>
                                @endif
                            </div>

                            <div class="dc-doc-actions">
                                <x-filament::button
                                    type="button"
                                    size="sm"
                                    color="primary"
                                    icon="heroicon-o-arrows-pointing-out"
                                    @click="docFullscreen = true">
                                    View in Full Screen
                                </x-filament::button>

                                <x-filament::button
                                    tag="a"
                                    size="sm"
                                    color="gray"
                                    icon="heroicon-o-arrow-down-tray"
                                    href="{{ $docUrl }}?download=1">
                                    Download
                                </x-filament::button>
                            </div>
                        </div>
                    </div>
                @endif

                @if ($req->staff_recommendation && $req->status === \App\Enums\RequestStatus::Pending)
                    @php
                        $isRecApprove = $req->staff_recommendation === 'approve';
                    @endphp
                    <div class="dc-card" style="border-color: {{ $isRecApprove ? '#93c5fd' : '#fca5a5' }};">
                        <div class="dc-card-header" style="background-color: {{ $isRecApprove ? '#eff6ff' : '#fef2f2' }}; border-bottom-color: {{ $isRecApprove ? '#bfdbfe' : '#fecaca' }};">
                            <div>
                                <h3 class="dc-card-title" style="font-size: 0.9375rem; color: {{ $isRecApprove ? '#1e3a8a' : '#991b1b' }};">
                                    Staff Forwarded Recommendation
                                </h3>
                                <p class="dc-card-subtitle">
                                    By {{ $req->recommendedByUser?->name ?? 'Staff' }}
                                    @if ($req->recommended_at)
                                        &middot; {{ $req->recommended_at->format('d M Y, h:i A') }}
                                    @endif
                                </p>
                            </div>
                            <x-filament::badge :color="$isRecApprove ? 'info' : 'danger'">
                                {{ $isRecApprove ? 'Approve Slot' : 'Reject Request' }}
                            </x-filament::badge>
                        </div>

                        <div class="dc-card-body" style="gap: 0.75rem;">
                            @if ($isRecApprove && $req->recommended_date)
                                <div class="dc-field-box">
                                    <span class="dc-field-label">Recommended Free Slot</span>
                                    <div class="dc-field-value" style="font-weight: 600;">
                                        {{ $req->recommended_date->format('d M Y (D)') }}
                                        &middot;
                                        {{ \App\Support\DateHelper::formatSlotRange((string) $req->recommended_start, (string) $req->recommended_end) }}
                                    </div>
                                </div>
                                @if ($req->recommended_reason)
                                    <div style="font-size: 0.8125rem; color: #475569;">
                                        <strong>Staff Note:</strong> {{ $req->recommended_reason }}
                                    </div>
                                @endif
                                @if ($canApprove)
                                    <div>
                                        {{ $this->approveRecommendedAction }}
                                    </div>
                                @endif
                            @else
                                <div class="dc-field-box" style="background-color: #fef2f2; border-color: #fecaca;">
                                    <span class="dc-field-label" style="color: #991b1b;">Recommended Rejection Reason</span>
                                    <div class="dc-field-value" style="color: #7f1d1d;">{{ $req->recommended_reason }}</div>
                                </div>
                                @if ($canReject)
                                    <div>
                                        {{ $this->confirmRecommendedRejectionAction }}
                                    </div>
                                @endif
                            @endif
                        </div>
                    </div>
                @endif

                @if ($req->appointment)
                    <div class="dc-card" style="border-color: #a7f3d0;">
                        <div class="dc-card-header" style="background-color: #ecfdf5; border-bottom-color: #a7f3d0;">
                            <h3 class="dc-card-title" style="font-size: 0.9375rem; color: #065f46;">Confirmed Appointment</h3>
                            <x-filament::badge color="success" icon="heroicon-o-check-circle">
                                Scheduled
                            </x-filament::badge>
                        </div>
                        <div class="dc-card-body" style="font-size: 0.875rem; gap: 0.5rem;">
                            <p style="margin: 0;"><strong>Date:</strong> {{ $req->appointment->slot_date->format('d M Y (D)') }}</p>
                            <p style="margin: 0;"><strong>Time:</strong> {{ \App\Support\DateHelper::formatSlotRange($req->appointment->start_time, $req->appointment->end_time) }}</p>
                            @if ($req->appointment->location)
                                <p style="margin: 0;"><strong>Location:</strong> {{ $req->appointment->location }}</p>
                            @endif
                            @if ($req->appointment->token_no)
                                <p style="margin: 0;"><strong>Token No.:</strong> {{ $req->appointment->token_no }}</p>
                            @endif
                            @if ($req->appointment->meeting_link)
                                <p style="margin: 0; word-break: break-all;"><strong>Meet Link:</strong>
                                    <a href="{{ $req->appointment->meeting_link }}" target="_blank" rel="noopener noreferrer" style="color: #12305A; text-decoration: underline;">
                                        {{ $req->appointment->meeting_link }}
                                    </a>
                                </p>
                            @endif
                            @if ($req->appointment->is_override)
                                <p style="margin: 0.25rem 0 0 0; color: #b45309; font-weight: 600;">
                                    Rule Override: {{ $req->appointment->override_reason }}
                                </p>
                            @endif
                        </div>
                    </div>
                @endif

                <x-filament::section heading="Citizen Preferences (Live Availability)" icon="heroicon-o-calendar-days">
                    <div style="display: flex; flex-direction: column; gap: 0.75rem;">
                        @foreach ($this->preferenceCards as $card)
                            @php
                                $pref = $card['preference'];
                                $slot = $card['slot'];
                                $others = $card['other_count'];
                                $badgeColor = match ($slot->status) {
                                    'free' => 'success',
                                    'taken' => 'danger',
                                    default => 'warning',
                                };
                            @endphp
                            <div class="dc-pref-card">
                                <div class="dc-pref-head">
                                    <span style="font-size: 0.875rem; font-weight: 700;">Preference {{ $pref->priority }}</span>
                                    <x-filament::badge :color="$badgeColor" size="sm">
                                        {{ ucfirst($slot->status) }}
                                    </x-filament::badge>
                                </div>

                                <div style="font-size: 0.875rem; font-weight: 500;">
                                    {{ $pref->preferred_date->format('d M Y (D)') }}
                                    &middot;
                                    {{ \App\Support\DateHelper::formatSlotRange($pref->preferred_start, $pref->preferred_end) }}
                                </div>

                                @if ($others > 0)
                                    <p style="margin: 0; font-size: 0.75rem; color: #b45309; font-weight: 500;">
                                        {{ $others }} other request(s) prefer this slot
                                    </p>
                                @endif

                                @if ($canEditPrefSlot || ($canApprove && $slot->isFree()) || ($canRecommend && ! $canApprove && $slot->isFree()))
                                    <div style="padding-top: 0.25rem; display: flex; flex-wrap: wrap; gap: 0.5rem;">
                                        @if ($canEditPrefSlot)
                                            {{ ($this->editPreferenceSlotAction)(['preference_id' => $pref->id]) }}
                                        @endif

                                        @if ($canApprove && $slot->isFree())
                                            {{ ($this->approvePreferenceAction)(['preference_id' => $pref->id]) }}
                                        @elseif ($canRecommend && ! $canApprove && $slot->isFree())
                                            {{ ($this->forwardPreferenceAction)(['preference_id' => $pref->id]) }}
                                        @endif
                                    </div>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </x-filament::section>
            </div>
        </div>

        {{-- Full-Screen Document Popup Modal --}}
        @if ($hasDocument && $docUrl)
            <div x-show="docFullscreen"
                 x-cloak
                 role="dialog"
                 aria-modal="true"
                 aria-label="Full Screen Document Viewer"
                 class="dc-modal-backdrop">
                <div @click.outside="docFullscreen = false" class="dc-modal-panel">
                    <div class="dc-card-header">
                        <div style="display: flex; align-items: center; gap: 0.5rem; min-width: 0;">
                            <x-filament::icon icon="heroicon-o-document-text" style="width: 1.2rem; height: 1.2rem; flex-shrink: 0;" />
                            <span class="dc-card-title" style="font-size: 0.875rem; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">
                                {{ $req->document_original_name ?? basename((string) $req->document_path) }}
                            </span>
                        </div>

                        <div style="display: flex; align-items: center; gap: 0.5rem; flex-shrink: 0;">
                            <x-filament::button
                                tag="a"
                                size="sm"
                                color="gray"
                                icon="heroicon-o-arrow-down-tray"
                                href="{{ $docUrl }}?download=1">
                                Download
                            </x-filament::button>
                            <x-filament::button
                                type="button"
                                size="sm"
                                color="danger"
                                icon="heroicon-o-x-mark"
                                @click="docFullscreen = false">
                                Close
                            </x-filament::button>
                        </div>
                    </div>

                    <div class="dc-modal-body">
                        @if ($isImageDoc)
                            <img src="{{ $docUrl }}"
                                 alt="{{ $req->document_original_name ?? 'Uploaded document' }}">
                        @elseif ($isPdfDoc)
                            <iframe src="{{ $docUrl }}"
                                    title="{{ $req->document_original_name ?? 'PDF Document' }}"></iframe>
                        @else
                            <div style="font-size: 0.875rem; color: #71717a;">
                                Preview unavailable. Use the Download button above.
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        @endif
    </div>
</x-filament-panels::page>
