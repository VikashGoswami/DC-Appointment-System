<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Services\CaptchaService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class CaptchaController extends Controller
{
    public function image(Request $request, CaptchaService $captchaService): Response
    {
        $scope = $request->query('scope') === 'admin_login' ? 'admin_login' : 'booking';

        return response($captchaService->generatePng($scope), 200, [
            'Content-Type' => 'image/png',
            'Cache-Control' => 'no-store, no-cache, must-revalidate, max-age=0',
            'Pragma' => 'no-cache',
        ]);
    }
}
