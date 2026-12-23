<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;

/** The address decides the language of public pages; admin and login keep the last one used. */
class Locale
{
    public function handle(Request $request, Closure $next)
    {
        $prefix = $request->segment(1);

        $locale = match (true) {
            in_array($prefix, ['en', 'fr'], true) => $prefix,
            (bool) $request->route()?->getAction('localized') => 'ar',
            default => $request->session()->get('locale', 'ar'),
        };

        if (! array_key_exists($locale, config('locale.languages'))) {
            $locale = 'ar';
        }

        App::setLocale($locale);
        $request->session()->put('locale', $locale);

        return $next($request);
    }
}
