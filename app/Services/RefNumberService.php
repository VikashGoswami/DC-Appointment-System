<?php

namespace App\Services;

use App\Models\RefCounter;
use Illuminate\Support\Facades\DB;

class RefNumberService
{
    public function next(?int $year = null): string
    {
        $year ??= (int) now('Asia/Kolkata')->format('Y');

        $nextNumber = DB::transaction(function () use ($year): int {
            $counter = RefCounter::query()
                ->where('year', $year)
                ->lockForUpdate()
                ->first();

            if (! $counter) {
                // Seed from existing appointment_requests if counter row does not exist yet
                $maxExisting = $this->maxSequenceForYear($year);
                RefCounter::query()->insertOrIgnore([
                    'year' => $year,
                    'last_number' => $maxExisting,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                $counter = RefCounter::query()
                    ->where('year', $year)
                    ->lockForUpdate()
                    ->firstOrFail();
            }

            $next = $counter->last_number + 1;
            $counter->update(['last_number' => $next]);

            return $next;
        });

        return sprintf('DCD-%d-%05d', $year, $nextNumber);
    }

    private function maxSequenceForYear(int $year): int
    {
        $prefix = sprintf('DCD-%d-', $year);

        $latest = DB::table('appointment_requests')
            ->where('ref_no', 'like', $prefix.'%')
            ->orderByDesc('ref_no')
            ->value('ref_no');

        if (! is_string($latest)) {
            return 0;
        }

        return (int) substr($latest, strlen($prefix));
    }
}
