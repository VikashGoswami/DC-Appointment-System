<?php

namespace App\Http\Controllers\Public;

use App\Enums\MeetingType;
use App\Http\Controllers\Controller;
use App\Http\Requests\SendOtpRequest;
use App\Http\Requests\StoreAppointmentRequestRequest;
use App\Http\Requests\VerifyOtpRequest;
use App\Models\AppointmentRequest;
use App\Services\AppointmentRequestService;
use App\Services\BookingException;
use App\Services\OtpException;
use App\Services\OtpService;
use App\Services\SlotAvailabilityService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class BookingController extends Controller
{
    public function create(): View
    {
        return view('public.book');
    }

    public function sendOtp(SendOtpRequest $request, OtpService $otpService): JsonResponse
    {
        try {
            $otpService->send($request->validated('email'), $request->ip());
        } catch (OtpException $e) {
            $status = in_array($e->reasonCode, ['cooldown', 'email_hourly_limit', 'ip_hourly_limit'], true) ? 429 : 422;

            return response()->json([
                'message' => $e->getMessage(),
                'reason' => $e->reasonCode,
                'retry_after' => $e->retryAfter,
            ], $status);
        }

        return response()->json([
            'message' => __('booking.otp.sent_notice', [
                'minutes' => config('booking.otp.ttl_minutes', 5),
            ]),
            'cooldown' => (int) config('booking.otp.resend_cooldown_seconds', 60),
        ]);
    }

    public function verifyOtp(VerifyOtpRequest $request, OtpService $otpService): JsonResponse
    {
        try {
            $token = $otpService->verify(
                $request->validated('email'),
                $request->validated('otp'),
            );
        } catch (OtpException $e) {
            return response()->json([
                'message' => $e->getMessage(),
                'reason' => $e->reasonCode,
                'remaining_attempts' => $e->remainingAttempts,
            ], 422);
        }

        return response()->json([
            'message' => __('booking.otp.verified_badge'),
            'otp_token' => $token,
        ]);
    }

    public function slots(Request $request, SlotAvailabilityService $availabilityService): JsonResponse
    {
        $validated = $request->validate([
            'date' => ['required', 'date_format:Y-m-d'],
            'type' => ['required', Rule::enum(MeetingType::class)],
        ]);

        $meetingType = MeetingType::from($validated['type']);
        $windowErrorKey = $availabilityService->getWindowErrorKey($validated['date']);
        $slots = $availabilityService->getSlots($validated['date'], $meetingType);
        $locale = app()->getLocale();

        return response()->json([
            'date' => $validated['date'],
            'meeting_type' => $meetingType->value,
            'window_error' => $windowErrorKey ? __($windowErrorKey) : null,
            'slots' => $slots->map(fn ($slot): array => $slot->toArray($locale))->values(),
        ]);
    }

    public function store(
        StoreAppointmentRequestRequest $request,
        AppointmentRequestService $requestService,
    ): RedirectResponse|JsonResponse {
        $validated = $request->validated();

        $loadedAt = isset($validated['form_loaded_at']) ? (int) $validated['form_loaded_at'] : null;
        $minFillSeconds = (int) config('booking.min_fill_seconds', 3);
        if ($loadedAt !== null && (now()->timestamp - $loadedAt) < $minFillSeconds) {
            if ($request->expectsJson()) {
                return response()->json(['message' => __('booking.validation.too_fast')], 422);
            }

            return back()->withInput()->withErrors(['form' => __('booking.validation.too_fast')]);
        }

        $preferences = [
            ['date' => $validated['pref1_date'], 'start' => $validated['pref1_start']],
            ['date' => $validated['pref2_date'], 'start' => $validated['pref2_start']],
        ];

        if (! empty($validated['pref3_date']) && ! empty($validated['pref3_start'])) {
            $preferences[] = ['date' => $validated['pref3_date'], 'start' => $validated['pref3_start']];
        }

        try {
            $created = $requestService->submit([
                'meeting_type' => $validated['meeting_type'],
                'purpose_id' => (int) $validated['purpose_id'],
                'name' => $validated['name'],
                'email' => $validated['email'],
                'mobile' => $validated['mobile'],
                'description' => $validated['description'],
                'otp_token' => $validated['otp_token'],
                'preferences' => $preferences,
                'document' => $request->file('document'),
                'locale' => app()->getLocale(),
                'ip_address' => $request->ip(),
            ]);
        } catch (BookingException $e) {
            if ($request->expectsJson()) {
                return response()->json(['message' => $e->getMessage(), 'code' => $e->codeKey], 422);
            }

            return back()->withInput()->withErrors(['form' => $e->getMessage()]);
        }

        $doneUrl = URL::temporarySignedRoute('book.done', now()->addHours(2), [
            'appointmentRequest' => $created,
        ]);

        if ($request->expectsJson()) {
            return response()->json([
                'ref_no' => $created->ref_no,
                'redirect_url' => $doneUrl,
            ], 201);
        }

        return redirect()->to($doneUrl);
    }

    public function done(AppointmentRequest $appointmentRequest): View
    {
        $appointmentRequest->load(['purpose', 'preferences']);

        return view('public.done', [
            'appointmentRequest' => $appointmentRequest,
        ]);
    }
}
