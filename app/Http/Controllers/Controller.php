<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Mail;

abstract class Controller
{
    public function sendTestEmail()
    {
        $recipient = 'vikashk931@gmail.com';

        Mail::raw(
            'Hello! This is a test email from Laravel.',
            function ($message) use ($recipient) {
                $message->to($recipient)
                    ->subject('Laravel Gmail Integration Test');
            }
        );

        return response()->json([
            'status' => true,
            'message' => 'Email sent successfully',
        ]);
    }
}
