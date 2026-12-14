<?php

namespace App\Livewire\Public;

use App\Models\AppointmentRequest;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\View\View;
use Livewire\Component;

class StatusLookup extends Component
{
    public string $refNo = '';

    public string $email = '';

    public ?string $errorMessage = null;

    public function lookup(): void
    {
        $this->errorMessage = null;

        $rateKey = 'livewire-status-lookup:'.request()->ip();
        if (RateLimiter::tooManyAttempts($rateKey, 10)) {
            $this->errorMessage = __('booking.errors.429_desc');

            return;
        }
        RateLimiter::hit($rateKey, 3600);

        $this->validate([
            'refNo' => ['required', 'string', 'max:30'],
            'email' => ['required', 'string', 'email:rfc', 'max:255'],
        ]);

        $normalizedRef = strtoupper(trim($this->refNo));
        $normalizedEmail = mb_strtolower(trim($this->email));

        $record = AppointmentRequest::query()
            ->where('ref_no', $normalizedRef)
            ->where('email', $normalizedEmail)
            ->first();

        if ($record === null) {
            $this->errorMessage = __('booking.status.mismatch_error');

            return;
        }

        $authorized = session('authorized_refs', []);
        if (! in_array($record->ref_no, $authorized, true)) {
            $authorized[] = $record->ref_no;
            session(['authorized_refs' => $authorized]);
        }

        $this->redirect(route('status.show', $record));
    }

    public function render(): View
    {
        return view('livewire.public.status-lookup');
    }
}
