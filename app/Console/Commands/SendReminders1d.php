<?php

namespace App\Console\Commands;

use App\Enums\RequestStatus;
use App\Mail\ReminderMail;
use App\Models\Appointment;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

class SendReminders1d extends Command
{
    protected $signature = 'reminders:send-1d';

    protected $description = 'Send 1-day-before appointment reminder emails';

    public function handle(): int
    {
        $tomorrow = CarbonImmutable::now('Asia/Kolkata')->addDay()->format('Y-m-d');

        $appointments = Appointment::query()
            ->whereDate('slot_date', $tomorrow)
            ->whereNull('reminded_1d_at')
            ->whereHas('appointmentRequest', fn ($q) => $q->where('status', RequestStatus::Approved->value))
            ->with('appointmentRequest')
            ->get();

        $sent = 0;

        foreach ($appointments as $appointment) {
            $claimed = DB::transaction(function () use ($appointment): bool {
                $updated = Appointment::query()
                    ->whereKey($appointment->id)
                    ->whereNull('reminded_1d_at')
                    ->update(['reminded_1d_at' => now()]);

                return $updated === 1;
            });

            if ($claimed) {
                Mail::to($appointment->appointmentRequest->email)
                    ->queue(new ReminderMail($appointment->fresh(['appointmentRequest']), '1d'));
                $sent++;
            }
        }

        $this->info("Queued {$sent} 1-day reminder(s).");

        return self::SUCCESS;
    }
}
