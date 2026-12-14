<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\SlotProposal;
use App\Services\AppointmentDecisionService;
use App\Services\BookingException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProposalController extends Controller
{
    public function show(string $token): View
    {
        $proposal = SlotProposal::query()
            ->where('token', $token)
            ->with(['appointmentRequest.purpose'])
            ->firstOrFail();

        return view('public.proposal', [
            'proposal' => $proposal,
        ]);
    }

    public function respond(
        Request $request,
        string $token,
        AppointmentDecisionService $decisionService,
    ): RedirectResponse {
        $proposal = SlotProposal::query()
            ->where('token', $token)
            ->firstOrFail();

        $validated = $request->validate([
            'decision' => ['required', 'in:accept,decline'],
            'decline_note' => ['nullable', 'string', 'max:300'],
        ]);

        $accept = $validated['decision'] === 'accept';

        try {
            $decisionService->respondToProposal(
                $proposal,
                $accept,
                $validated['decline_note'] ?? null,
            );
        } catch (BookingException $e) {
            return back()->withErrors(['proposal' => $e->getMessage()]);
        }

        return back()->with('proposal_result', $accept
            ? __('booking.proposal.accepted_msg')
            : __('booking.proposal.declined_msg'));
    }
}
