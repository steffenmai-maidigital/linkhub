@extends('layouts.app')
@section('title', __('Mein Konto'))
@section('content')
    <div class="page-head"><h1>{{ __('Mein Konto') }}</h1></div>

    @if($mustChangePassword)
        <div class="flash err"><x-icon name="key" /><div>{{ __('Bitte ändern Sie zuerst das Startpasswort. Bis dahin sind nur diese Seite und das Abmelden erreichbar.') }}</div></div>
    @endif
    @if($mfaPending)
        <div class="flash err"><x-icon name="shield" /><div>{{ __('Für Ihre Gruppe ist die Zwei-Faktor-Anmeldung vorgeschrieben. Bitte richten Sie sie jetzt ein – vorher ist die Anwendung gesperrt.') }}</div></div>
    @endif

    <div class="panel">
        <div class="panel-head">
            <h2>{{ $user->name }}</h2>
            @if($user->is_admin ?? false)<span class="badge info">{{ __('Administrator') }}</span>@elseif($user->is_manager)<span class="badge">{{ __('Manager') }}</span>@endif
        </div>
        <table class="kv">
            <tr><th>{{ __('Benutzername') }}</th><td><code>{{ $user->username }}</code></td></tr>
            <tr><th>{{ __('Herkunft') }}</th><td>{{ $user->origin() }}</td></tr>
            @if($user->email)<tr><th>{{ __('E-Mail') }}</th><td>{{ $user->email }}</td></tr>@endif
        </table>
    </div>

    @if($user->isLocal())
        <div class="panel">
            <h2>{{ __('Passwort ändern') }}</h2>
            <form method="post" action="{{ route('account.password') }}" class="form-narrow">
                @csrf @method('PUT')
                {{-- Drei Formulare auf dieser Seite haben ein Feld „password“ / three forms on this page have a field "password" --}}
                <input type="hidden" name="form" value="change">
                <label for="current">{{ __('Bisheriges Passwort') }}</label>
                <input type="password" id="current" name="current" required autocomplete="current-password" @invalid('current')>
                @fieldError('current')
                <label for="password">{{ __('Neues Passwort (mindestens 8 Zeichen)') }}</label>
                <input type="password" id="password" name="password" required autocomplete="new-password" minlength="8" @invalid('password', '', old('form') === 'change')>
                @fieldError('password', '', old('form') === 'change')
                <label for="password_confirmation">{{ __('Neues Passwort wiederholen') }}</label>
                <input type="password" id="password_confirmation" name="password_confirmation" required autocomplete="new-password">
                <p class="hint">{{ __('Ein neues Passwort meldet Sie auf allen anderen Geräten ab; diese Sitzung bleibt.') }}</p>
                <div class="form-actions"><button class="primary">{{ __('Passwort speichern') }}</button></div>
            </form>
        </div>
    @else
        <div class="panel">
            <h2>{{ __('Verzeichniskonto') }}</h2>
            <p>{{ __('Sie melden sich mit Ihrem Firmenkonto an. Das Passwort ändern Sie dort, nicht hier.') }}</p>
        </div>
    @endif

    @if($policy !== \App\Support\Mfa::OFF)
    <div class="panel">
        <h2>{{ __('Zwei-Faktor-Anmeldung') }}</h2>
        @if($codes)
            <div class="flash ok"><x-icon name="key" /><div>
                <b>{{ __('Wiederherstellungscodes – jetzt notieren oder ausdrucken!') }}</b><br>
                {{ __('Jeder Code funktioniert genau einmal, falls das Handy fehlt. Sie werden nur jetzt angezeigt.') }}
            </div></div>
            <div class="codes">@foreach($codes as $c)<div>{{ $c }}</div>@endforeach</div>
        @endif

        @if($user->hasTwoFactor())
            <p><span class="badge done">{{ __('eingeschaltet') }}</span>
                {{ __('seit :datum. Bei jeder Anmeldung wird zusätzlich ein Code aus der App abgefragt.', ['datum' => $user->two_factor_confirmed_at->format('d.m.Y')]) }}
                {{ __('Noch :n Wiederherstellungscodes übrig.', ['n' => count($user->two_factor_recovery_codes ?? [])]) }}</p>
            @php($confirmation = $user->isLocal() ? __('Zur Bestätigung Ihr Passwort') : __('Zur Bestätigung ein aktueller Code aus der App'))
            <div class="stack">
                <form method="post" action="{{ route('account.2fa.codes') }}">
                    @csrf
                    <input type="hidden" name="form" value="codes">
                    <label for="codes-password">{{ __('Neue Wiederherstellungscodes') }} <span class="optional">({{ $confirmation }})</span></label>
                    <div class="row"><div><input type="password" id="codes-password" name="password" required autocomplete="{{ $user->isLocal() ? 'current-password' : 'one-time-code' }}" @invalid('password', 'codes-', old('form') === 'codes')>@fieldError('password', 'codes-', old('form') === 'codes')</div><div class="fit"><button class="secondary">{{ __('Neu erzeugen') }}</button></div></div>
                </form>
                @if($policy !== \App\Support\Mfa::REQUIRED)
                    <form method="post" action="{{ route('account.2fa.disable') }}">
                        @csrf @method('DELETE')
                        <input type="hidden" name="form" value="disable">
                        <label for="disable-password">{{ __('Ausschalten') }} <span class="optional">({{ $confirmation }})</span></label>
                        <div class="row"><div><input type="password" id="disable-password" name="password" required autocomplete="{{ $user->isLocal() ? 'current-password' : 'one-time-code' }}" @invalid('password', 'disable-', old('form') === 'disable')>@fieldError('password', 'disable-', old('form') === 'disable')</div><div class="fit"><button class="danger">{{ __('Ausschalten') }}</button></div></div>
                    </form>
                @else
                    <p class="hint">{{ __('Für Ihre Gruppe ist die Zwei-Faktor-Anmeldung vorgeschrieben und kann nicht ausgeschaltet werden.') }}</p>
                @endif
            </div>
        @elseif($setup)
            <ol class="help-list">
                <li>{{ __('Authenticator-App öffnen (z. B. Aegis, FreeOTP, Google oder Microsoft Authenticator).') }}</li>
                <li>{{ __('Diesen QR-Code scannen – oder den Schlüssel von Hand eingeben.') }}</li>
                <li>{{ __('Den angezeigten 6-stelligen Code unten eintragen.') }}</li>
            </ol>
            <div class="two-factor">
                <div class="qr">{!! $setup['qr'] !!}</div>
                <div>
                    <div class="hint">{{ __('Schlüssel') }}</div>
                    <code>{{ $setup['secret'] }}</code>
                    <form method="post" action="{{ route('account.2fa.confirm') }}">
                        @csrf
                        <label for="code">{{ __('Code aus der App') }}</label>
                        <div class="row"><div><input type="text" id="code" name="code" inputmode="numeric" autocomplete="one-time-code" maxlength="10" required @invalid('code')>@fieldError('code')</div>
                            <div class="fit"><button class="primary">{{ __('Einschalten') }}</button></div></div>
                    </form>
                </div>
            </div>
        @else
            <p>{{ __('Schützt das Konto zusätzlich mit einem Code aus einer Authenticator-App auf dem Handy.') }}
                @if($policy === \App\Support\Mfa::REQUIRED)<b>{{ __('Für Ihre Gruppe ist das vorgeschrieben.') }}</b>@else {{ __('Empfohlen für alle, die Daten pflegen.') }}@endif</p>
            <form method="post" action="{{ route('account.2fa.start') }}">@csrf<button class="primary">{{ __('Zwei-Faktor einrichten') }}</button></form>
        @endif
    </div>
    @endif
@endsection
