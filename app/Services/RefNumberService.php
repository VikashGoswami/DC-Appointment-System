<?php

namespace App\Services;

use App\Models\RefCounter;
use Illuminate\Support\Facades\DB;

class RefNumberService
{
    public function next(?int $year = null, ?int $month = null): string
    {
        $now = now('Asia/Kolkata');
        $year ??= (int) $now->format('Y');
        $month ??= (int) $now->format('n');

        $periodKey = (int) sprintf('%02d%02d', $year % 100, $month);

        $nextNumber = DB::transaction(function () use ($periodKey): int {
            $counter = RefCounter::query()
                ->where('year', $periodKey)
                ->lockForUpdate()
                ->first();

            if (! $counter) {
                // Seed from existing appointment_requests if counter row does not exist yet
                $maxExisting = $this->maxSequenceForPeriod($periodKey);
                RefCounter::query()->insertOrIgnore([
                    'year' => $periodKey,
                    'last_number' => $maxExisting,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                $counter = RefCounter::query()
                    ->where('year', $periodKey)
                    ->lockForUpdate()
                    ->firstOrFail();
            }

            $next = $counter->last_number + 1;
            $counter->update(['last_number' => $next]);

            return $next;
        });

        return sprintf('DCD-%04d-%04d', $periodKey, $nextNumber);
    }

    private function maxSequenceForPeriod(int $periodKey): int
    {
        $prefix = sprintf('DCD-%04d-', $periodKey);

        $max = DB::table('appointment_requests')
            ->where('ref_no', 'like', $prefix.'%')
            ->pluck('ref_no')
            ->map(fn (string $ref): int => (int) substr($ref, strlen($prefix)))
            ->max();

        return is_int($max) ? $max : 0;
    }
}
