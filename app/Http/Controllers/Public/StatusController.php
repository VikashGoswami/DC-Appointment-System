<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Mail\ActiveRefsMail;
use App\Models\AppointmentRequest;
use App\Services\AppointmentDecisionService;
use App\Services\BookingException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\View\View;

class StatusController extends Controller
{
    public function index(): View
    {
        return view('public.status-lookup');
    }

    public function lookup(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'ref_no' => ['required', 'string', 'max:30'],
            'email' => ['required', 'string', 'email:rfc', 'max:255'],
        ]);

        $refNo = strtoupper(trim($validated['ref_no']));
        $email = mb_strtolower(trim($validated['email']));

        $record = AppointmentRequest::query()
            ->where('ref_no', $refNo)
            ->where('email', $email)
            ->first();

        if ($record === null) {
            return back()
                ->withInput($request->only('ref_no', 'email'))
                ->withErrors(['lookup' => __('booking.status.mismatch_error')]);
        }

        $authorized = $request->session()->get('authorized_refs', []);
        if (! in_array($record->ref_no, $authorized, true)) {
            $authorized[] = $record->ref_no;
            $request->session()->put('authorized_refs', $authorized);
        }

        return redirect()->route('status.show', $record);
    }

    public function show(Request $request, AppointmentRequest $appointmentRequest): View|RedirectResponse
    {
        $authorized = $request->session()->get('authorized_refs', []);
        if (! in_array($appointmentRequest->ref_no, $authorized, true)) {
            return redirect()->route('status.index');
        }

        $appointmentRequest->load(['purpose', 'preferences', 'appointment', 'latestProposal']);

        return view('public.status-detail', [
            'appointmentRequest' => $appointmentRequest,
        ]);
    }

    public function cancel(
        Request $request,
        AppointmentRequest $appointmentRequest,
        AppointmentDecisionService $decisionService,
    ): RedirectResponse {
        $authorized = $request->session()->get('authorized_refs', []);
        if (! in_array($appointmentRequest->ref_no, $authorized, true)) {
            return redirect()->route('status.index');
        }

        $validated = $request->validate([
            'reason' => ['nullable', 'string', 'max:300'],
        ]);

        try {
            $decisionService->cancel(
                request: $appointmentRequest,
                cancelledBy: 'citizen',
                actor: null,
                reason: $validated['reason'] ?? null,
            );
        } catch (BookingException $e) {
            return back()->withErrors(['cancel' => $e->getMessage()]);
        }

        return back()->with('status_message', __('booking.status.cancel_success'));
    }

    public function resendRefs(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'string', 'email:rfc', 'max:255'],
        ]);

        $email = mb_strtolower(trim($validated['email']));
        $activeRequests = AppointmentRequest::query()
            ->where('email', $email)
            ->active()
            ->latest('created_at')
            ->get();

        if ($activeRequests->isNotEmpty()) {
            Mail::to($email)->queue(new ActiveRefsMail($activeRequests, app()->getLocale()));
        }

        return back()->with('resend_message', __('booking.status.forgot_ref_sent'));
    }
}
