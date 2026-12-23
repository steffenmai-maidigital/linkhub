<?php

namespace App\Http\Middleware;

use App\Support\Directory;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Gesperrte Konten verlieren ihre laufende Sitzung sofort, nicht erst bei der
 * nächsten Anmeldung (Standard 09: „active = false sperrt“). Die Anmeldung mit
 * einem Verzeichniskonto endet spätestens nach Directory::SESSION_HOURS. Läuft für jede
 * Seite der web-Gruppe, auch für das öffentliche Portal.
 *
 * Locked accounts lose their running session right away, not only at the next
 * sign-in (standard 09: "active = false locks"). A sign-in with a directory
 * account ends after Directory::SESSION_HOURS at the latest. Runs for every page of the
 * web group, the public portal included.
 */
class EnsureActiveAccount
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();
        if ($user && ! $user->active) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors(['username' => __('Dieses Konto ist gesperrt.')]);
        }

        // Verzeichniskonto: Anmeldung gilt höchstens 10 Stunden, dann fragt die App das
        // Verzeichnis neu. Sitzungen von vor dem Update zählen ab jetzt.
        // Directory account: a sign-in is valid for 10 hours at most, then the app asks the
        // directory again. Sessions from before the update count from now on.
        if ($user && ! $user->isLocal()) {
            $since = (int) $request->session()->get('signed_in_at');
            if (! $since) {
                $request->session()->put('signed_in_at', now()->timestamp);
            } elseif (Directory::sessionOver($request, $since)) {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return redirect()->guest(route('login'))->withErrors(['username' => __('Ihre Anmeldung ist nach :hours Stunden abgelaufen. Bitte melden Sie sich neu an.', ['hours' => Directory::SESSION_HOURS])]);
            }
        }

        return $next($request);
    }
}
