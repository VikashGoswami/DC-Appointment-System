<?php

namespace App\Services;

use App\Enums\MeetingType;
use App\Enums\PreferenceState;
use App\Enums\RequestStatus;
use App\Mail\RequestReceivedMail;
use App\Models\AppointmentRequest;
use App\Models\RequestPreference;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class AppointmentRequestService
{
    public function __construct(
        private readonly OtpService $otpService,
        private readonly SlotAvailabilityService $availabilityService,
        private readonly RefNumberService $refNumberService,
        private readonly AuditLogger $auditLogger,
    ) {}

    /**
     * @param  array{
     *     meeting_type: MeetingType|string,
     *     purpose_id: int,
     *     name: string,
     *     email: string,
     *     mobile: string,
     *     description: string,
     *     otp_token: string,
     *     preferences: array<int, array{date: string, start: string, end?: string}>,
     *     document?: UploadedFile|null,
     *     locale?: string,
     *     ip_address?: string|null,
     * }  $data
     */
    public function submit(array $data): AppointmentRequest
    {
        $email = $this->otpService->normalizeEmail($data['email']);

        if (! $this->otpService->validateVerificationToken($data['otp_token'], $email)) {
            throw new BookingException(__('booking.otp.token_invalid'), 'otp_token_invalid');
        }

        $meetingType = $data['meeting_type'] instanceof MeetingType
            ? $data['meeting_type']
            : MeetingType::from($data['meeting_type']);

        $preferences = array_values($data['preferences']);
        if (count($preferences) < 2 || count($preferences) > 3) {
            throw new BookingException(__('booking.validation.preferences_count'), 'invalid_preferences');
        }

        $dates = array_map(static fn (array $pref): string => $pref['date'], $preferences);
        if (count($dates) !== count(array_unique($dates))) {
            throw new BookingException(__('booking.validation.distinct_dates'), 'duplicate_dates');
        }

        $resolvedPreferences = [];
        foreach ($preferences as $index => $pref) {
            $slots = $this->availabilityService->getSlots($pref['date'], $meetingType);
            $startNormalized = strlen($pref['start']) === 5 ? $pref['start'].':00' : $pref['start'];

            $matched = $slots->first(
                fn ($slot): bool => $slot->start === $startNormalized && $slot->isFree()
            );

            if ($matched === null) {
                throw new BookingException(
                    __('booking.validation.slot_unavailable', ['number' => $index + 1]),
                    'slot_unavailable',
                    ['preference_index' => $index],
                );
            }

            $resolvedPreferences[] = [
                'priority' => $index + 1,
                'preferred_date' => $matched->date,
                'preferred_start' => $matched->start,
                'preferred_end' => $matched->end,
            ];
        }

        $storedDocumentPath = null;
        $storedDocumentName = null;
        if (($data['document'] ?? null) instanceof UploadedFile) {
            $file = $data['document'];
            $extension = strtolower($file->getClientOriginalExtension() ?: 'bin');
            $directory = 'appointments/'.now('Asia/Kolkata')->format('Y/m');
            $filename = Str::uuid()->toString().'.'.$extension;
            $storedDocumentPath = $file->storeAs($directory, $filename, [
                'disk' => config('booking.upload.disk', 'private'),
            ]);
            $storedDocumentName = $file->getClientOriginalName();
        }

        try {
            $appointmentRequest = DB::transaction(function () use (
                $data,
                $email,
                $meetingType,
                $resolvedPreferences,
                $storedDocumentPath,
                $storedDocumentName,
            ): AppointmentRequest {
                $maxActive = (int) config('booking.max_active_per_email', 2);
                $activeRequests = AppointmentRequest::query()
                    ->where('email', $email)
                    ->active()
                    ->lockForUpdate()
                    ->get(['id', 'ref_no']);

                if ($activeRequests->count() >= $maxActive) {
                    throw new BookingException(
                        __('booking.validation.max_active_reached', [
                            'max' => $maxActive,
                            'refs' => $activeRequests->pluck('ref_no')->implode(', '),
                        ]),
                        'max_active_reached',
                        ['existing_refs' => $activeRequests->pluck('ref_no')->all()],
                    );
                }

                $request = AppointmentRequest::query()->create([
                    'ref_no' => $this->refNumberService->next(),
                    'meeting_type' => $meetingType,
                    'status' => RequestStatus::Pending,
                    'purpose_id' => $data['purpose_id'],
                    'name' => trim($data['name']),
                    'email' => $email,
                    'mobile' => trim($data['mobile']),
                    'email_verified_at' => now(),
                    'description' => trim($data['description']),
                    'document_path' => $storedDocumentPath ?: null,
                    'document_original_name' => $storedDocumentName,
                    'locale' => $data['locale'] ?? app()->getLocale(),
                    'ip_address' => $data['ip_address'] ?? request()->ip(),
                ]);

                foreach ($resolvedPreferences as $pref) {
                    RequestPreference::query()->create([
                        'appointment_request_id' => $request->id,
                        'priority' => $pref['priority'],
                        'preferred_date' => $pref['preferred_date'],
                        'preferred_start' => $pref['preferred_start'],
                        'preferred_end' => $pref['preferred_end'],
                        'state' => PreferenceState::Open,
                    ]);
                }

                $this->auditLogger->log(
                    action: 'request_submitted',
                    request: $request,
                    actor: null,
                    oldValues: null,
                    newValues: [
                        'ref_no' => $request->ref_no,
                        'meeting_type' => $meetingType->value,
                        'status' => RequestStatus::Pending->value,
                    ],
                    ipAddress: $data['ip_address'] ?? request()->ip(),
                );

                DB::afterCommit(function () use ($request): void {
                    Mail::to($request->email)->queue(new RequestReceivedMail($request->fresh(['purpose', 'preferences'])));
                });

                return $request->load(['purpose', 'preferences']);
            });
        } catch (\Throwable $e) {
            if ($storedDocumentPath !== null && $storedDocumentPath !== false) {
                Storage::disk(config('booking.upload.disk', 'private'))
                    ->delete($storedDocumentPath);
            }

            throw $e;
        }

        return $appointmentRequest;
    }
}
