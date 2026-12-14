<?php

namespace App\Console\Commands;

use App\Models\EmailOtp;
use Illuminate\Console\Command;

class PruneOtps extends Command
{
    protected $signature = 'otp:prune';

    protected $description = 'Delete expired or old email OTP records';

    public function handle(): int
    {
        $deleted = EmailOtp::query()
            ->where('created_at', '<', now()->subDay())
            ->delete();

        $this->info("Pruned {$deleted} old OTP record(s).");

        return self::SUCCESS;
    }
}
