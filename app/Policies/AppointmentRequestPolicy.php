<?php

namespace App\Policies;

use App\Enums\RequestStatus;
use App\Models\AppointmentRequest;
use App\Models\User;

class AppointmentRequestPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_active;
    }

    public function view(User $user, AppointmentRequest $appointmentRequest): bool
    {
        return $user->is_active;
    }

    public function create(User $user): bool
    {
        return $user->is_active && $user->isSuperAdmin();
    }

    public function update(User $user, AppointmentRequest $appointmentRequest): bool
    {
        return $user->is_active;
    }

    public function delete(User $user, AppointmentRequest $appointmentRequest): bool
    {
        return $user->is_active && $user->isSuperAdmin();
    }

    public function approve(User $user, AppointmentRequest $appointmentRequest): bool
    {
        return $user->is_active
            && $user->isSuperAdmin()
            && $appointmentRequest->status->canTransitionTo(RequestStatus::Approved);
    }

    public function override(User $user, AppointmentRequest $appointmentRequest): bool
    {
        return $user->is_active && $user->isSuperAdmin();
    }

    public function suggest(User $user, AppointmentRequest $appointmentRequest): bool
    {
        return $user->is_active
            && $appointmentRequest->status->canTransitionTo(RequestStatus::RescheduleSuggested);
    }

    public function recommend(User $user, AppointmentRequest $appointmentRequest): bool
    {
        return $user->is_active
            && $appointmentRequest->status === RequestStatus::Pending;
    }

    public function editPreferenceSlot(User $user, AppointmentRequest $appointmentRequest): bool
    {
        return $user->is_active
            && in_array($appointmentRequest->status, [
                RequestStatus::Pending,
                RequestStatus::RescheduleSuggested,
            ], true);
    }

    public function reject(User $user, AppointmentRequest $appointmentRequest): bool
    {
        return $user->is_active
            && $user->isSuperAdmin()
            && $appointmentRequest->status->canTransitionTo(RequestStatus::Rejected);
    }

    public function cancel(User $user, AppointmentRequest $appointmentRequest): bool
    {
        return $user->is_active
            && $user->isSuperAdmin()
            && $appointmentRequest->status->canTransitionTo(RequestStatus::Cancelled);
    }

    public function complete(User $user, AppointmentRequest $appointmentRequest): bool
    {
        return $user->is_active
            && $appointmentRequest->status->canTransitionTo(RequestStatus::Completed);
    }

    public function markNoShow(User $user, AppointmentRequest $appointmentRequest): bool
    {
        return $user->is_active
            && $appointmentRequest->status->canTransitionTo(RequestStatus::NoShow);
    }
}
