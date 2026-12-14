<?php

namespace App\Console\Commands;

use App\Enums\RequestStatus;
use App\Mail\ReminderMail;
use App\Models\Appointment;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

class SendReminders2h extends Command
{
    protected $signature = 'reminders:send-2h';

    protected $description = 'Send 2-hours-before appointment reminder emails';

    public function handle(): int
    {
        $now = CarbonImmutable::now('Asia/Kolkata');
        $windowEnd = $now->addHours(2)->addMinutes(15);

        $candidates = Appointment::query()
            ->whereBetween('slot_date', [$now->format('Y-m-d'), $windowEnd->format('Y-m-d')])
            ->whereNull('reminded_2h_at')
            ->whereHas('appointmentRequest', fn ($q) => $q->where('status', RequestStatus::Approved->value))
            ->with('appointmentRequest')
            ->get();

        $sent = 0;

        foreach ($candidates as $appointment) {
            $startAt = $appointment->startDateTime();
            if ($startAt->lt($now) || $startAt->gt($windowEnd)) {
                continue;
            }

            $claimed = DB::transaction(function () use ($appointment): bool {
                $updated = Appointment::query()
                    ->whereKey($appointment->id)
                    ->whereNull('reminded_2h_at')
                    ->update(['reminded_2h_at' => now()]);

                return $updated === 1;
            });

            if ($claimed) {
                Mail::to($appointment->appointmentRequest->email)
                    ->queue(new ReminderMail($appointment->fresh(['appointmentRequest']), '2h'));
                $sent++;
            }
        }

        $this->info("Queued {$sent} 2-hour reminder(s).");

        return self::SUCCESS;
    }
}
