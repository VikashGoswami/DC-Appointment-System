<?php

use App\Http\Controllers\Admin\DocumentDownloadController;
use App\Http\Controllers\GoogleMeetingController;
use App\Http\Controllers\Public\BookingController;
use App\Http\Controllers\Public\CaptchaController;
use App\Http\Controllers\Public\LandingController;
use App\Http\Controllers\Public\LocaleController;
use App\Http\Controllers\Public\ProposalController;
use App\Http\Controllers\Public\StatusController;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->group(function (): void {
    Route::get('/google/connect', [GoogleMeetingController::class, 'connect'])->name('google.connect');
    Route::get('/google/callback', [GoogleMeetingController::class, 'callback'])->name('google.callback');
    Route::post('/google/disconnect', [GoogleMeetingController::class, 'disconnect'])->name('google.disconnect');
    Route::post('/schedule-meeting', [GoogleMeetingController::class, 'scheduleMeeting'])->name('google.schedule');
});

if (app()->environment('local')) {
    Route::get('/test-gmail', function () {
        Mail::raw('Testing Gmail integration with Laravel 12', function ($message) {
            $message->to('yourtestemail@gmail.com')
                ->subject('Laravel Test Email');
        });

        return 'Email sent successfully!';
    });
}

Route::get('/', [LandingController::class, 'index'])->name('landing');
Route::get('/lang/{locale}', [LocaleController::class, 'switch'])->name('lang.switch');

Route::get('/book', [BookingController::class, 'create'])->name('book.create');
Route::get('/captcha/image', [CaptchaController::class, 'image'])->name('captcha.image');
Route::post('/book/otp/send', [BookingController::class, 'sendOtp'])
    ->middleware('throttle:otp-send')
    ->name('book.otp.send');
Route::post('/book/otp/verify', [BookingController::class, 'verifyOtp'])
    ->middleware('throttle:otp-verify')
    ->name('book.otp.verify');
Route::get('/book/slots', [BookingController::class, 'slots'])
    ->middleware('throttle:slots')
    ->name('book.slots');
Route::post('/book', [BookingController::class, 'store'])
    ->middleware('throttle:booking-submit')
    ->name('book.store');
Route::get('/book/done/{appointmentRequest}', [BookingController::class, 'done'])
    ->middleware('signed')
    ->name('book.done');

Route::get('/status', [StatusController::class, 'index'])->name('status.index');
Route::post('/status', [StatusController::class, 'lookup'])
    ->middleware('throttle:status-lookup')
    ->name('status.lookup');
Route::post('/status/resend-refs', [StatusController::class, 'resendRefs'])
    ->middleware('throttle:otp-send')
    ->name('status.resend-refs');
Route::get('/status/{appointmentRequest}', [StatusController::class, 'show'])->name('status.show');
Route::post('/status/{appointmentRequest}/cancel', [StatusController::class, 'cancel'])->name('status.cancel');

Route::get('/proposal/{token}', [ProposalController::class, 'show'])
    ->middleware('signed')
    ->name('proposal.show');
Route::post('/proposal/{token}', [ProposalController::class, 'respond'])
    ->middleware('signed')
    ->name('proposal.respond');

Route::get('/admin/requests/{appointmentRequest}/document', DocumentDownloadController::class)
    ->middleware('auth')
    ->name('admin.requests.document');
