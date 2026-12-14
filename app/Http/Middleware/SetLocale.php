<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SetLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        $locale = $request->session()->get('locale', config('app.locale', 'hi'));
        if (! in_array($locale, ['hi', 'en'], true)) {
            $locale = 'hi';
        }

        app()->setLocale($locale);

        return $next($request);
    }
}
