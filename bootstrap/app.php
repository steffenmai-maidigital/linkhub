<?php

use App\Http\Middleware\EnsureAdmin;
use App\Http\Middleware\EnsureManager;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Proxy-Angaben (echte Absender-IP, HTTPS) nur aus internen Netzen
        // glauben — sonst könnte jeder eine falsche IP vortäuschen.
        // Mit TRUSTED_PROXIES anpassbar ("*" = allen vertrauen).
        // Only trust proxy details (real sender IP, HTTPS) from internal networks
        // — otherwise anyone could fake an IP address.
        // Adjustable via TRUSTED_PROXIES ("*" = trust all).
        $proxies = env('TRUSTED_PROXIES', '127.0.0.1,10.0.0.0/8,172.16.0.0/12,192.168.0.0/16,::1,fc00::/7');
        // X-Forwarded-Prefix bleibt außen vor: LinkHub läuft nie unter einem Unterpfad, und
        // der Wert landete sonst in jeder Adresse der Antwort
        // X-Forwarded-Prefix is left out: LinkHub never runs below a sub-path, and the
        // value would otherwise end up in every address of the response
        $middleware->trustProxies(
            at: $proxies === '*' ? '*' : array_map('trim', explode(',', $proxies)),
            headers: Request::HEADER_X_FORWARDED_FOR
                | Request::HEADER_X_FORWARDED_HOST
                | Request::HEADER_X_FORWARDED_PORT
                | Request::HEADER_X_FORWARDED_PROTO
                | Request::HEADER_X_FORWARDED_AWS_ELB,
        );

        // Sicherheits-Header und sichere Cookies für jede Antwort (Standard 06)
        // Security headers and secure cookies for every response (Standard 06)
        $middleware->append(\App\Http\Middleware\SecurityHeaders::class);

        $middleware->web(append: [
            \App\Http\Middleware\SetLocale::class,
            // Passwort geändert oder zurückgesetzt: andere Sitzungen dieses Kontos beenden
            // Password changed or reset: end the other sessions of this account
            \App\Http\Middleware\AuthenticateSession::class,
            // Gesperrte Konten sofort abmelden / sign out locked accounts at once
            \App\Http\Middleware\EnsureActiveAccount::class,
        ]);

        // Sprache vor dem Laden der Modelle aus der URL setzen — sonst erscheint
        // die 404-Seite für nicht gefundene Einträge in der falschen Sprache
        // Set the locale before route model binding — otherwise the 404 page
        // for missing records appears in the wrong language
        $middleware->prependToPriorityList(
            before: \Illuminate\Routing\Middleware\SubstituteBindings::class,
            prepend: \App\Http\Middleware\SetLocale::class,
        );

        $middleware->alias([
            'admin'   => EnsureAdmin::class,
            'manager' => EnsureManager::class,
            'mfa'     => \App\Http\Middleware\EnsureMfa::class,
            'password-changed' => \App\Http\Middleware\EnsurePasswordChanged::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Fehlernummer in jeden Protokolleintrag; dieselbe zeigt die Fehlerseite (Standard 03)
        // Error reference in every log entry; the error page shows the same one (Standard 03)
        $exceptions->context(fn () => ['reference' => \App\Support\ErrorPage::reference()]);
    })->create();
