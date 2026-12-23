@extends('layouts.app')
@section('title', __('Anmelden'))
@section('content')
    <div class="auth">
        <div class="auth-brand">
            <img src="{{ asset(\App\Models\Setting::get('brand_logo_path') ?: config('product.symbol')) }}" alt="">
            <strong>{{ \App\Models\Setting::get('brand_company_name') ?: config('product.name') }}</strong>
        </div>
        <div class="panel">
        <h1>{{ __('Anmelden') }}</h1>
        <p class="hint">
            @if(config('demo.enabled'))
                {{ __('Melden Sie sich mit einem der Demo-Konten an.') }}
            @elseif($directory)
                {{ __('Melden Sie sich mit Ihrem Firmenkonto (Windows-Anmeldung) oder mit Ihrem LinkHub-Konto an.') }}
            @else
                {{ __('Melden Sie sich mit Ihrem LinkHub-Konto an.') }}
            @endif
            {{ __('Nötig ist das nur, um Einträge zu pflegen; das Portal steht allen offen.') }}
        </p>
        @if(session('session_ended'))
            {{-- AuthenticateSession: Passwort anderswo geändert oder zurückgesetzt / password changed or reset elsewhere --}}
            <div class="flash err"><x-icon name="info" /><div>{{ __('Sie wurden abgemeldet, weil das Passwort dieses Kontos geändert wurde. Bitte melden Sie sich neu an.') }}</div></div>
        @endif
        @if(config('demo.enabled'))
            <div class="flash"><x-icon name="info" /><div>
                <strong>{{ __('Demo-Modus aktiv') }}</strong> – {{ __('kein Verzeichnis nötig.') }}
                <dl class="accounts">
                    <dt><code>admin</code> / <code>admin</code></dt><dd>{{ __('Administration & Einstellungen') }}</dd>
                    <dt><code>manager</code> / <code>manager</code></dt><dd>{{ __('Pflege der Inhalte') }}</dd>
                </dl>
            </div></div>
        @endif
        <form method="post" action="{{ route('login') }}">
            @csrf
            <label for="username">{{ __('Benutzername') }}</label>
            <input type="text" id="username" name="username" value="{{ old('username') }}" autofocus required autocomplete="username" autocapitalize="none" autocorrect="off" spellcheck="false">
            <label for="password">{{ __('Passwort') }}</label>
            <input type="password" id="password" name="password" required autocomplete="current-password">
            <button class="primary">{{ __('Anmelden') }}</button>
        </form>
        </div>
        <p class="login-legal"><a href="{{ route('home') }}">{{ __('Zurück zum Portal') }}</a></p>
        @include('partials.legal-links')
    </div>
@endsection
