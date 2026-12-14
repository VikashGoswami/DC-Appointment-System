<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AppointmentRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DocumentDownloadController extends Controller
{
    public function __invoke(Request $request, AppointmentRequest $appointmentRequest): StreamedResponse
    {
        $user = $request->user();
        abort_unless($user !== null && $user->is_active, 403);

        abort_if(empty($appointmentRequest->document_path), 404);

        $disk = Storage::disk(config('booking.upload.disk', 'private'));
        abort_unless($disk->exists($appointmentRequest->document_path), 404);

        $filename = $appointmentRequest->document_original_name ?? basename($appointmentRequest->document_path);

        if ($request->boolean('download')) {
            return $disk->download($appointmentRequest->document_path, $filename);
        }

        return $disk->response($appointmentRequest->document_path, $filename);
    }
}
