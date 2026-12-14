<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class LocaleController extends Controller
{
    public function switch(Request $request, string $locale): RedirectResponse
    {
        if (! in_array($locale, ['hi', 'en'], true)) {
            $locale = 'hi';
        }

        $request->session()->put('locale', $locale);

        return redirect()->back(fallback: route('landing'));
    }
}
