<?php

namespace App\Services;

use App\Enums\MeetingType;
use App\Enums\PreferenceState;
use App\Enums\ProposalResponse;
use App\Enums\RequestStatus;
use App\Mail\ApprovedMail;
use App\Mail\CancelledMail;
use App\Mail\RejectedMail;
use App\Mail\SuggestedMail;
use App\Models\Appointment;
use App\Models\AppointmentRequest;
use App\Models\RequestPreference;
use App\Models\SiteSetting;
use App\Models\SlotProposal;
use App\Models\User;
use App\Services\Meet\GoogleCalendarMeetProvider;
use App\Services\Meet\MeetLinkProvider;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class AppointmentDecisionService
{
    public function __construct(
        private readonly SlotAvailabilityService $availabilityService,
        private readonly AuditLogger $auditLogger,
        private readonly MeetLinkProvider $meetLinkProvider,
    ) {}

    public function approve(
        AppointmentRequest $request,
        string $slotDate,
        string $startTime,
        string $endTime,
        ?User $actor,
        ?int $preferenceId = null,
        ?string $meetLink = null,
        ?string $location = null,
        ?string $tokenNo = null,
        bool $isOverride = false,
        ?string $overrideReason = null,
    ): Appointment {
        $startNormalized = $this->normalizeTime($startTime);
        $endNormalized = $this->normalizeTime($endTime);

        return DB::transaction(function () use (
            $request,
            $slotDate,
            $startNormalized,
            $endNormalized,
            $actor,
            $preferenceId,
            $meetLink,
            $location,
            $tokenNo,
            $isOverride,
            $overrideReason,
        ): Appointment {
            /** @var AppointmentRequest $lockedRequest */
            $lockedRequest = AppointmentRequest::query()
                ->whereKey($request->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (! $lockedRequest->status->canTransitionTo(RequestStatus::Approved)) {
                throw new BookingException(
                    __('booking.errors.invalid_transition'),
                    'invalid_transition',
                );
            }

            // Lock all existing appointments for the target date
            Appointment::query()
                ->whereDate('slot_date', $slotDate)
                ->lockForUpdate()
                ->get();

            if (! $this->availabilityService->isSlotFree(
                $slotDate,
                $startNormalized,
                $endNormalized,
                $lockedRequest->meeting_type,
                $isOverride,
                true,
            )) {
                throw new BookingException(
                    __('booking.errors.slot_just_taken'),
                    'slot_just_taken',
                );
            }

            $resolvedMeetLink = $lockedRequest->meeting_type === MeetingType::Video ? $meetLink : null;
            $resolvedGoogleEventId = null;

            if ($lockedRequest->meeting_type === MeetingType::Video && empty($resolvedMeetLink)) {
                $draftAppointment = new Appointment([
                    'meeting_type' => $lockedRequest->meeting_type,
                    'slot_date' => $slotDate,
                    'start_time' => $startNormalized,
                    'end_time' => $endNormalized,
                    'assigned_by' => $actor?->id,
                ]);
                $draftAppointment->setRelation('appointmentRequest', $lockedRequest->loadMissing('purpose'));
                if ($actor !== null) {
                    $draftAppointment->setRelation('assignedByUser', $actor);
                }

                $generated = $this->meetLinkProvider->createFor($draftAppointment);
                if ($generated !== null) {
                    $resolvedMeetLink = $generated['link'];
                    $resolvedGoogleEventId = $generated['event_id'];
                }
            }

            if ($lockedRequest->meeting_type === MeetingType::Video && empty($resolvedMeetLink)) {
                throw new BookingException(
                    __('booking.errors.meet_link_required'),
                    'meet_link_required',
                );
            }

            $resolvedLocation = $lockedRequest->meeting_type === MeetingType::InPerson
                ? ($location ?: SiteSetting::getValue('office_address', 'Collectorate Building, Dhanbad'))
                : null;

            $resolvedTokenNo = $lockedRequest->meeting_type === MeetingType::InPerson
                ? ($tokenNo ?: $this->generateTokenNumber($slotDate))
                : null;

            try {
                $appointment = Appointment::query()->create([
                    'appointment_request_id' => $lockedRequest->id,
                    'request_preference_id' => $preferenceId,
                    'meeting_type' => $lockedRequest->meeting_type,
                    'slot_date' => $slotDate,
                    'start_time' => $startNormalized,
                    'end_time' => $endNormalized,
                    'meeting_link' => $resolvedMeetLink,
                    'google_event_id' => $resolvedGoogleEventId,
                    'location' => $resolvedLocation,
                    'token_no' => $resolvedTokenNo,
                    'is_override' => $isOverride,
                    'override_reason' => $isOverride ? $overrideReason : null,
                    'assigned_by' => $actor?->id,
                ]);
            } catch (UniqueConstraintViolationException|QueryException $e) {
                if ($this->isDuplicateKeyError($e)) {
                    throw new BookingException(
                        __('booking.errors.slot_just_taken'),
                        'slot_just_taken',
                    );
                }

                throw $e;
            }

            // Update preference states
            $lockedRequest->preferences()->get()->each(function ($pref) use ($preferenceId, $slotDate, $startNormalized): void {
                $isChosen = ($preferenceId !== null && $pref->id === $preferenceId)
                    || ($preferenceId === null
                        && $pref->preferred_date->format('Y-m-d') === $slotDate
                        && $pref->preferred_start === $startNormalized);

                $pref->update([
                    'state' => $isChosen ? PreferenceState::Accepted : PreferenceState::Released,
                ]);
            });

            // Expire any open proposals not yet responded to
            $lockedRequest->proposals()
                ->where('response', ProposalResponse::Pending)
                ->update(['response' => ProposalResponse::Expired]);

            $oldStatus = $lockedRequest->status->value;
            $lockedRequest->update([
                'status' => RequestStatus::Approved,
            ]);

            $this->auditLogger->log(
                action: $isOverride ? 'approved_override' : 'approved',
                request: $lockedRequest,
                actor: $actor,
                oldValues: ['status' => $oldStatus],
                newValues: [
                    'status' => RequestStatus::Approved->value,
                    'slot_date' => $slotDate,
                    'start_time' => $startNormalized,
                    'end_time' => $endNormalized,
                    'is_override' => $isOverride,
                    'override_reason' => $overrideReason,
                ],
            );

            DB::afterCommit(function () use ($lockedRequest): void {
                $fresh = $lockedRequest->fresh(['appointment', 'purpose']);
                Mail::to($lockedRequest->email)->queue(new ApprovedMail($fresh));
            });

            return $appointment;
        });
    }

    public function suggest(
        AppointmentRequest $request,
        string $slotDate,
        string $startTime,
        string $endTime,
        string $reason,
        User $actor,
    ): SlotProposal {
        $startNormalized = $this->normalizeTime($startTime);
        $endNormalized = $this->normalizeTime($endTime);
        $trimmedReason = trim($reason);

        if ($trimmedReason === '') {
            throw new BookingException(__('booking.errors.reason_required'), 'reason_required');
        }

        return DB::transaction(function () use ($request, $slotDate, $startNormalized, $endNormalized, $trimmedReason, $actor): SlotProposal {
            /** @var AppointmentRequest $lockedRequest */
            $lockedRequest = AppointmentRequest::query()
                ->whereKey($request->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (! $lockedRequest->status->canTransitionTo(RequestStatus::RescheduleSuggested)) {
                throw new BookingException(__('booking.errors.invalid_transition'), 'invalid_transition');
            }

            if (! $this->availabilityService->isSlotFree(
                $slotDate,
                $startNormalized,
                $endNormalized,
                $lockedRequest->meeting_type,
                false,
                true,
            )) {
                throw new BookingException(__('booking.errors.slot_just_taken'), 'slot_just_taken');
            }

            $lockedRequest->proposals()
                ->where('response', ProposalResponse::Pending)
                ->update(['response' => ProposalResponse::Expired]);

            $proposal = SlotProposal::query()->create([
                'appointment_request_id' => $lockedRequest->id,
                'meeting_type' => $lockedRequest->meeting_type,
                'slot_date' => $slotDate,
                'start_time' => $startNormalized,
                'end_time' => $endNormalized,
                'reason' => $trimmedReason,
                'token' => Str::random(48),
                'response' => ProposalResponse::Pending,
                'expires_at' => now()->addHours((int) config('booking.proposal_ttl_hours', 48)),
                'proposed_by' => $actor->id,
            ]);

            $oldStatus = $lockedRequest->status->value;
            $lockedRequest->update([
                'status' => RequestStatus::RescheduleSuggested,
            ]);

            $this->auditLogger->log(
                action: 'alternative_suggested',
                request: $lockedRequest,
                actor: $actor,
                oldValues: ['status' => $oldStatus],
                newValues: [
                    'status' => RequestStatus::RescheduleSuggested->value,
                    'slot_date' => $slotDate,
                    'start_time' => $startNormalized,
                    'end_time' => $endNormalized,
                    'reason' => $trimmedReason,
                ],
            );

            DB::afterCommit(function () use ($lockedRequest, $proposal): void {
                Mail::to($lockedRequest->email)->queue(
                    new SuggestedMail($lockedRequest->fresh(['purpose']), $proposal->fresh())
                );
            });

            return $proposal;
        });
    }

    public function respondToProposal(SlotProposal $proposal, bool $accept, ?string $declineNote = null): AppointmentRequest
    {
        return DB::transaction(function () use ($proposal, $accept, $declineNote): AppointmentRequest {
            /** @var SlotProposal $lockedProposal */
            $lockedProposal = SlotProposal::query()
                ->whereKey($proposal->id)
                ->lockForUpdate()
                ->firstOrFail();

            /** @var AppointmentRequest $lockedRequest */
            $lockedRequest = AppointmentRequest::query()
                ->whereKey($lockedProposal->appointment_request_id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedProposal->response !== ProposalResponse::Pending) {
                throw new BookingException(__('booking.proposal.already_responded'), 'proposal_already_responded');
            }

            if ($lockedProposal->expires_at->isPast()) {
                $lockedProposal->update(['response' => ProposalResponse::Expired]);

                if ($lockedRequest->status === RequestStatus::RescheduleSuggested) {
                    $lockedRequest->update(['status' => RequestStatus::Pending]);
                }

                throw new BookingException(__('booking.proposal.expired'), 'proposal_expired');
            }

            if ($accept) {
                $dateStr = $lockedProposal->slot_date->format('Y-m-d');
                $startStr = (string) $lockedProposal->start_time;
                $endStr = (string) $lockedProposal->end_time;

                Appointment::query()
                    ->whereDate('slot_date', $dateStr)
                    ->lockForUpdate()
                    ->get();

                if (! $this->availabilityService->isSlotFree(
                    $dateStr,
                    $startStr,
                    $endStr,
                    $lockedRequest->meeting_type,
                    false,
                    true,
                )) {
                    throw new BookingException(__('booking.errors.slot_just_taken'), 'slot_just_taken');
                }

                $resolvedLocation = $lockedRequest->meeting_type === MeetingType::InPerson
                    ? SiteSetting::getValue('office_address', 'Collectorate Building, Dhanbad')
                    : null;

                $resolvedTokenNo = $lockedRequest->meeting_type === MeetingType::InPerson
                    ? $this->generateTokenNumber($dateStr)
                    : null;

                $resolvedMeetLink = null;
                $resolvedGoogleEventId = null;

                if ($lockedRequest->meeting_type === MeetingType::Video) {
                    $draftAppointment = new Appointment([
                        'meeting_type' => $lockedRequest->meeting_type,
                        'slot_date' => $dateStr,
                        'start_time' => $startStr,
                        'end_time' => $endStr,
                        'assigned_by' => $lockedProposal->proposed_by,
                    ]);
                    $draftAppointment->setRelation('appointmentRequest', $lockedRequest->loadMissing('purpose'));
                    if ($lockedProposal->proposer !== null) {
                        $draftAppointment->setRelation('assignedByUser', $lockedProposal->proposer);
                    }

                    $generated = $this->meetLinkProvider->createFor($draftAppointment);
                    if ($generated !== null) {
                        $resolvedMeetLink = $generated['link'];
                        $resolvedGoogleEventId = $generated['event_id'];
                    }
                }

                try {
                    Appointment::query()->create([
                        'appointment_request_id' => $lockedRequest->id,
                        'request_preference_id' => null,
                        'meeting_type' => $lockedRequest->meeting_type,
                        'slot_date' => $dateStr,
                        'start_time' => $startStr,
                        'end_time' => $endStr,
                        'meeting_link' => $resolvedMeetLink,
                        'google_event_id' => $resolvedGoogleEventId,
                        'location' => $resolvedLocation,
                        'token_no' => $resolvedTokenNo,
                        'is_override' => false,
                        'assigned_by' => $lockedProposal->proposed_by,
                    ]);
                } catch (UniqueConstraintViolationException|QueryException $e) {
                    if ($this->isDuplicateKeyError($e)) {
                        throw new BookingException(__('booking.errors.slot_just_taken'), 'slot_just_taken');
                    }

                    throw $e;
                }

                $lockedProposal->update([
                    'response' => ProposalResponse::Accepted,
                    'responded_at' => now(),
                ]);

                $lockedRequest->preferences()->update(['state' => PreferenceState::Released->value]);
                $lockedRequest->update(['status' => RequestStatus::Approved]);

                $this->auditLogger->log(
                    action: 'proposal_accepted',
                    request: $lockedRequest,
                    actor: null,
                    oldValues: ['status' => RequestStatus::RescheduleSuggested->value],
                    newValues: [
                        'status' => RequestStatus::Approved->value,
                        'slot_date' => $dateStr,
                        'start_time' => $startStr,
                    ],
                );

                DB::afterCommit(function () use ($lockedRequest): void {
                    Mail::to($lockedRequest->email)->queue(new ApprovedMail($lockedRequest->fresh(['appointment', 'purpose'])));
                });

                return $lockedRequest->fresh(['appointment', 'preferences', 'purpose']);
            }

            // Citizen declined the suggested alternative -> return request to pending
            $lockedProposal->update([
                'response' => ProposalResponse::Declined,
                'responded_at' => now(),
            ]);

            $notePrefix = 'Citizen declined suggested slot ('.$lockedProposal->slot_date->format('d M Y').' '.substr((string) $lockedProposal->start_time, 0, 5).')';
            $fullNote = $declineNote ? "{$notePrefix}: {$declineNote}" : $notePrefix;
            $existingRemark = $lockedRequest->admin_remark ? $lockedRequest->admin_remark."\n" : '';

            $lockedRequest->update([
                'status' => RequestStatus::Pending,
                'admin_remark' => $existingRemark.$fullNote,
            ]);

            $this->auditLogger->log(
                action: 'proposal_declined',
                request: $lockedRequest,
                actor: null,
                oldValues: ['status' => RequestStatus::RescheduleSuggested->value],
                newValues: ['status' => RequestStatus::Pending->value, 'note' => $fullNote],
            );

            return $lockedRequest->fresh(['preferences', 'purpose']);
        });
    }

    public function updatePreferenceSlot(
        RequestPreference $preference,
        string $startTime,
        string $endTime,
        User $actor,
    ): RequestPreference {
        $startNormalized = $this->normalizeTime($startTime);
        $endNormalized = $this->normalizeTime($endTime);

        if ($startNormalized >= $endNormalized) {
            throw new BookingException(__('booking.errors.invalid_transition'), 'invalid_time_range');
        }

        return DB::transaction(function () use ($preference, $startNormalized, $endNormalized, $actor): RequestPreference {
            /** @var RequestPreference $lockedPref */
            $lockedPref = RequestPreference::query()
                ->whereKey($preference->id)
                ->lockForUpdate()
                ->firstOrFail();

            /** @var AppointmentRequest $lockedRequest */
            $lockedRequest = AppointmentRequest::query()
                ->whereKey($lockedPref->appointment_request_id)
                ->lockForUpdate()
                ->firstOrFail();

            if (! in_array($lockedRequest->status, [RequestStatus::Pending, RequestStatus::RescheduleSuggested], true)) {
                throw new BookingException(__('booking.errors.invalid_transition'), 'invalid_transition');
            }

            $dateStr = $lockedPref->preferred_date->format('Y-m-d');
            $hasOverlap = Appointment::query()
                ->whereDate('slot_date', $dateStr)
                ->get(['start_time', 'end_time'])
                ->contains(fn (Appointment $appt): bool => $startNormalized < (string) $appt->end_time
                    && $endNormalized > (string) $appt->start_time);

            if ($hasOverlap) {
                throw new BookingException(__('booking.errors.slot_just_taken'), 'slot_just_taken');
            }

            $oldValues = [
                'preference_id' => $lockedPref->id,
                'priority' => $lockedPref->priority,
                'preferred_date' => $dateStr,
                'preferred_start' => $lockedPref->preferred_start,
                'preferred_end' => $lockedPref->preferred_end,
            ];

            $lockedPref->update([
                'preferred_start' => $startNormalized,
                'preferred_end' => $endNormalized,
            ]);

            if ($lockedRequest->recommended_preference_id === $lockedPref->id) {
                $lockedRequest->update([
                    'recommended_start' => $startNormalized,
                    'recommended_end' => $endNormalized,
                ]);
            }

            $this->auditLogger->log(
                action: 'preference_slot_updated',
                request: $lockedRequest,
                actor: $actor,
                oldValues: $oldValues,
                newValues: [
                    'preference_id' => $lockedPref->id,
                    'priority' => $lockedPref->priority,
                    'preferred_date' => $dateStr,
                    'preferred_start' => $startNormalized,
                    'preferred_end' => $endNormalized,
                ],
            );

            return $lockedPref->fresh();
        });
    }

    public function recommendApproval(
        AppointmentRequest $request,
        string $slotDate,
        string $startTime,
        string $endTime,
        User $actor,
        ?int $preferenceId = null,
        ?string $note = null,
    ): AppointmentRequest {
        $startNormalized = $this->normalizeTime($startTime);
        $endNormalized = $this->normalizeTime($endTime);

        return DB::transaction(function () use (
            $request,
            $slotDate,
            $startNormalized,
            $endNormalized,
            $actor,
            $preferenceId,
            $note,
        ): AppointmentRequest {
            /** @var AppointmentRequest $lockedRequest */
            $lockedRequest = AppointmentRequest::query()
                ->whereKey($request->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedRequest->status !== RequestStatus::Pending) {
                throw new BookingException(__('booking.errors.invalid_transition'), 'invalid_transition');
            }

            if (! $this->availabilityService->isSlotFree(
                $slotDate,
                $startNormalized,
                $endNormalized,
                $lockedRequest->meeting_type,
                false,
                true,
            )) {
                throw new BookingException(__('booking.errors.slot_just_taken'), 'slot_just_taken');
            }

            $trimmedNote = $note !== null && trim($note) !== '' ? trim($note) : null;

            $lockedRequest->update([
                'staff_recommendation' => 'approve',
                'recommended_preference_id' => $preferenceId,
                'recommended_date' => $slotDate,
                'recommended_start' => $startNormalized,
                'recommended_end' => $endNormalized,
                'recommended_reason' => $trimmedNote,
                'recommended_by' => $actor->id,
                'recommended_at' => now(),
            ]);

            $this->auditLogger->log(
                action: 'staff_recommended_approval',
                request: $lockedRequest,
                actor: $actor,
                oldValues: null,
                newValues: [
                    'recommended_date' => $slotDate,
                    'recommended_start' => $startNormalized,
                    'recommended_end' => $endNormalized,
                    'note' => $trimmedNote,
                ],
            );

            return $lockedRequest->fresh();
        });
    }

    public function recommendRejection(
        AppointmentRequest $request,
        string $reason,
        User $actor,
    ): AppointmentRequest {
        $trimmedReason = trim($reason);
        if ($trimmedReason === '') {
            throw new BookingException(__('booking.errors.reason_required'), 'reason_required');
        }

        return DB::transaction(function () use ($request, $trimmedReason, $actor): AppointmentRequest {
            /** @var AppointmentRequest $lockedRequest */
            $lockedRequest = AppointmentRequest::query()
                ->whereKey($request->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedRequest->status !== RequestStatus::Pending) {
                throw new BookingException(__('booking.errors.invalid_transition'), 'invalid_transition');
            }

            $lockedRequest->update([
                'staff_recommendation' => 'reject',
                'recommended_preference_id' => null,
                'recommended_date' => null,
                'recommended_start' => null,
                'recommended_end' => null,
                'recommended_reason' => $trimmedReason,
                'recommended_by' => $actor->id,
                'recommended_at' => now(),
            ]);

            $this->auditLogger->log(
                action: 'staff_recommended_rejection',
                request: $lockedRequest,
                actor: $actor,
                oldValues: null,
                newValues: [
                    'rejection_reason' => $trimmedReason,
                ],
            );

            return $lockedRequest->fresh();
        });
    }

    public function reject(AppointmentRequest $request, string $reason, User $actor): AppointmentRequest
    {
        $trimmedReason = trim($reason);
        if ($trimmedReason === '') {
            throw new BookingException(__('booking.errors.reason_required'), 'reason_required');
        }

        return DB::transaction(function () use ($request, $trimmedReason, $actor): AppointmentRequest {
            /** @var AppointmentRequest $lockedRequest */
            $lockedRequest = AppointmentRequest::query()
                ->whereKey($request->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (! $lockedRequest->status->canTransitionTo(RequestStatus::Rejected)) {
                throw new BookingException(__('booking.errors.invalid_transition'), 'invalid_transition');
            }

            $oldStatus = $lockedRequest->status->value;
            $lockedRequest->preferences()->update(['state' => PreferenceState::Released->value]);
            $lockedRequest->update([
                'status' => RequestStatus::Rejected,
                'rejection_reason' => $trimmedReason,
            ]);

            $this->auditLogger->log(
                action: 'rejected',
                request: $lockedRequest,
                actor: $actor,
                oldValues: ['status' => $oldStatus],
                newValues: [
                    'status' => RequestStatus::Rejected->value,
                    'rejection_reason' => $trimmedReason,
                ],
            );

            DB::afterCommit(function () use ($lockedRequest): void {
                Mail::to($lockedRequest->email)->queue(new RejectedMail($lockedRequest->fresh(['purpose'])));
            });

            return $lockedRequest->fresh();
        });
    }

    public function cancel(
        AppointmentRequest $request,
        string $cancelledBy,
        ?User $actor = null,
        ?string $reason = null,
    ): AppointmentRequest {
        return DB::transaction(function () use ($request, $cancelledBy, $actor, $reason): AppointmentRequest {
            /** @var AppointmentRequest $lockedRequest */
            $lockedRequest = AppointmentRequest::query()
                ->whereKey($request->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (! $lockedRequest->status->canTransitionTo(RequestStatus::Cancelled)) {
                throw new BookingException(__('booking.errors.invalid_transition'), 'invalid_transition');
            }

            $appointment = $lockedRequest->appointment()->lockForUpdate()->first();

            if ($cancelledBy === 'citizen' && $appointment !== null) {
                $cutoffHours = (int) config('booking.cancel_cutoff_hours', 2);
                if (now('Asia/Kolkata')->greaterThan($appointment->startDateTime()->subHours($cutoffHours))) {
                    throw new BookingException(
                        __('booking.errors.cancel_cutoff_passed', ['hours' => $cutoffHours]),
                        'cancel_cutoff_passed',
                    );
                }
            }

            $releasedSlot = null;
            $appointmentForCancel = null;
            if ($appointment !== null) {
                $releasedSlot = [
                    'slot_date' => $appointment->slot_date->format('Y-m-d'),
                    'start_time' => $appointment->start_time,
                ];
                $appointmentForCancel = clone $appointment;
                $appointment->delete();
            }

            $lockedRequest->preferences()->update(['state' => PreferenceState::Released->value]);
            $lockedRequest->proposals()
                ->where('response', ProposalResponse::Pending)
                ->update(['response' => ProposalResponse::Expired]);

            $oldStatus = $lockedRequest->status->value;
            $lockedRequest->update([
                'status' => RequestStatus::Cancelled,
                'cancelled_by' => $cancelledBy,
                'cancellation_reason' => $reason,
                'cancelled_at' => now(),
            ]);

            $this->auditLogger->log(
                action: 'cancelled',
                request: $lockedRequest,
                actor: $actor,
                oldValues: ['status' => $oldStatus, 'released_slot' => $releasedSlot],
                newValues: [
                    'status' => RequestStatus::Cancelled->value,
                    'cancelled_by' => $cancelledBy,
                    'reason' => $reason,
                ],
            );

            DB::afterCommit(function () use ($lockedRequest, $appointmentForCancel): void {
                if ($appointmentForCancel !== null && $this->meetLinkProvider instanceof GoogleCalendarMeetProvider) {
                    $this->meetLinkProvider->cancelEvent($appointmentForCancel);
                }
                Mail::to($lockedRequest->email)->queue(new CancelledMail($lockedRequest->fresh(['purpose'])));
            });

            return $lockedRequest->fresh();
        });
    }

    public function complete(AppointmentRequest $request, User $actor): AppointmentRequest
    {
        return DB::transaction(function () use ($request, $actor): AppointmentRequest {
            /** @var AppointmentRequest $lockedRequest */
            $lockedRequest = AppointmentRequest::query()
                ->whereKey($request->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (! $lockedRequest->status->canTransitionTo(RequestStatus::Completed)) {
                throw new BookingException(__('booking.errors.invalid_transition'), 'invalid_transition');
            }

            $oldStatus = $lockedRequest->status->value;
            $lockedRequest->update(['status' => RequestStatus::Completed]);
            $lockedRequest->appointment()->update(['completed_at' => now()]);

            $this->auditLogger->log(
                action: 'completed',
                request: $lockedRequest,
                actor: $actor,
                oldValues: ['status' => $oldStatus],
                newValues: ['status' => RequestStatus::Completed->value],
            );

            return $lockedRequest->fresh(['appointment']);
        });
    }

    public function markNoShow(AppointmentRequest $request, User $actor): AppointmentRequest
    {
        return DB::transaction(function () use ($request, $actor): AppointmentRequest {
            /** @var AppointmentRequest $lockedRequest */
            $lockedRequest = AppointmentRequest::query()
                ->whereKey($request->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (! $lockedRequest->status->canTransitionTo(RequestStatus::NoShow)) {
                throw new BookingException(__('booking.errors.invalid_transition'), 'invalid_transition');
            }

            $appointment = $lockedRequest->appointment()->first();
            if ($appointment !== null && ! $appointment->canMarkNoShow()) {
                throw new BookingException(__('booking.errors.no_show_too_early'), 'no_show_too_early');
            }

            $oldStatus = $lockedRequest->status->value;
            $lockedRequest->update(['status' => RequestStatus::NoShow]);
            $lockedRequest->appointment()->update(['no_show_at' => now()]);

            $this->auditLogger->log(
                action: 'no_show',
                request: $lockedRequest,
                actor: $actor,
                oldValues: ['status' => $oldStatus],
                newValues: ['status' => RequestStatus::NoShow->value],
            );

            return $lockedRequest->fresh(['appointment']);
        });
    }

    private function generateTokenNumber(string $slotDate): string
    {
        $count = Appointment::query()
            ->whereDate('slot_date', $slotDate)
            ->where('meeting_type', MeetingType::InPerson->value)
            ->count();

        return sprintf('DCD-%02d', $count + 1);
    }

    private function normalizeTime(string $time): string
    {
        return strlen($time) === 5 ? $time.':00' : $time;
    }

    private function isDuplicateKeyError(QueryException $e): bool
    {
        return $e instanceof UniqueConstraintViolationException
            || (string) $e->getCode() === '23000';
    }
}
