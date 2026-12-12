<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class SetLocale
{
    // Runs on every request — sets the app language from the session
    public function handle(Request $request, Closure $next)
    {
        $locale = session('locale', config('app.locale', 'en'));

        if (in_array($locale, ['en', 'fr', 'ar'])) {
            app()->setLocale($locale);
        }

        return $next($request);
    }
}
