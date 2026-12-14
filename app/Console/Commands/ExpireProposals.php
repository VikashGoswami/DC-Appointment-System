<?php

namespace App\Console\Commands;

use App\Enums\ProposalResponse;
use App\Enums\RequestStatus;
use App\Models\AppointmentRequest;
use App\Models\SlotProposal;
use App\Services\AuditLogger;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ExpireProposals extends Command
{
    protected $signature = 'proposals:expire';

    protected $description = 'Expire unresponded slot proposals after 48 hours and return requests to pending';

    public function handle(AuditLogger $auditLogger): int
    {
        $expiredProposals = SlotProposal::query()
            ->where('response', ProposalResponse::Pending->value)
            ->where('expires_at', '<=', now())
            ->get();

        $count = 0;

        foreach ($expiredProposals as $proposal) {
            DB::transaction(function () use ($proposal, $auditLogger, &$count): void {
                $lockedProposal = SlotProposal::query()
                    ->whereKey($proposal->id)
                    ->lockForUpdate()
                    ->first();

                if ($lockedProposal === null || $lockedProposal->response !== ProposalResponse::Pending) {
                    return;
                }

                $lockedProposal->update(['response' => ProposalResponse::Expired]);

                $req = AppointmentRequest::query()
                    ->whereKey($lockedProposal->appointment_request_id)
                    ->lockForUpdate()
                    ->first();

                if ($req !== null && $req->status === RequestStatus::RescheduleSuggested) {
                    $remark = $req->admin_remark ? $req->admin_remark."\n" : '';
                    $req->update([
                        'status' => RequestStatus::Pending,
                        'admin_remark' => $remark.'Suggested slot proposal expired without citizen response.',
                    ]);

                    $auditLogger->log(
                        action: 'proposal_expired',
                        request: $req,
                        actor: null,
                        oldValues: ['status' => RequestStatus::RescheduleSuggested->value],
                        newValues: ['status' => RequestStatus::Pending->value],
                    );
                }

                $count++;
            });
        }

        $this->info("Expired {$count} proposal(s).");

        return self::SUCCESS;
    }
}
