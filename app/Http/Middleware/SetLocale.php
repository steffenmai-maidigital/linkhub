<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/**
 * Sprache setzen: gewählte Sprache aus der Sitzung oder dem Cookie, sonst die
 * bevorzugte Sprache des Browsers, Rückfall Englisch.
 *
 * Set the language: chosen language from the session or the cookie, otherwise
 * the preferred language of the browser, fallback English.
 */
class SetLocale
{
    /** Cookie mit der gewählten Sprache / Cookie with the chosen language */
    public const COOKIE = 'locale';

    public function handle(Request $request, Closure $next)
    {
        $locale = $request->session()->get('locale') ?? $request->cookie(self::COOKIE);

        if (! in_array($locale, ['de', 'en'], true)) {
            // Reihenfolge des Browsers beachten: „en-DE“ und „en-US, de;q=0.8“ sind Englisch
            // Respect the browser's order: "en-DE" and "en-US, de;q=0.8" are English
            $locale = $request->getPreferredLanguage(['en', 'de']);
        }

        app()->setLocale($locale);

        return $next($request);
    }
}
