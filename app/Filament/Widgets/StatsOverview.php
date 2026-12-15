<?php

namespace App\Filament\Widgets;

use App\Enums\RequestStatus;
use App\Models\Appointment;
use App\Models\AppointmentRequest;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

// use Illuminate\Support\Facades\DB;

class StatsOverview extends StatsOverviewWidget
{
    protected function getStats(): array
    {
        $today = now('Asia/Kolkata')->format('Y-m-d');

        $todayCount = Appointment::query()
            ->whereDate('slot_date', $today)
            ->count();

        $pendingCount = AppointmentRequest::query()
            ->where('status', RequestStatus::Pending->value)
            ->count();

        $approvedCount = AppointmentRequest::query()
            ->where('status', RequestStatus::Approved->value)
            ->count();

        // $completedCount = AppointmentRequest::query()
        //     ->where('status', RequestStatus::Completed->value)
        //     ->count();
        //
        // $failedJobsCount = DB::table('failed_jobs')->count();

        $stats = [
            Stat::make("Today's Appointments", (string) $todayCount)
                ->color('info'),
            Stat::make('Pending Requests', (string) $pendingCount)
                ->color('warning'),
            Stat::make('Approved (Upcoming)', (string) $approvedCount)
                ->color('success'),
            // Stat::make('Completed', (string) $completedCount)
            //     ->color('primary'),
        ];

        // if ($failedJobsCount > 0) {
        //     $stats[] = Stat::make('Failed Mail/Queue Jobs', (string) $failedJobsCount)
        //         ->color('danger');
        // }

        return $stats;
    }
}
