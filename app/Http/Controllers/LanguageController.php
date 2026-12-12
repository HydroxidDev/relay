<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class LanguageController extends Controller
{
    // POST /language — store chosen locale in the session
    public function set(Request $request)
    {
        $locale = $request->input('locale', 'en');

        // Only allow the three supported languages
        if (!in_array($locale, ['en', 'fr', 'ar'])) {
            $locale = 'en';
        }

        session(['locale' => $locale]);

        return back();
    }
}
