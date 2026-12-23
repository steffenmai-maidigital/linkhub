@extends('layouts.app')
@section('title', __('Benutzer'))
@section('content')
    <div class="page-head">
        <h1>{{ __('Benutzer') }}</h1>
        @unless($editing)<a class="btn" href="#new"><x-icon name="plus" />{{ __('Konto anlegen') }}</a>@endunless
        <p>
            {{ __('Eigene Konten melden sich mit Benutzername und Passwort an; die Rechte vergeben Sie hier. Das Portal selbst ist ohne Anmeldung nutzbar.') }}
            @if($directory)
                {{ __('Verzeichniskonten entstehen bei der ersten Anmeldung; ihre Rechte kommen aus den Gruppen (Einstellungen → Rollen).') }}
            @else
                {{ __('Ein Verzeichnis (Active Directory / LDAP) lässt sich unter Einstellungen → Anmeldung einschalten.') }}
            @endif
        </p>
    </div>

    @if($credentials)
        <div class="panel spot ok">
            <h2>{{ __('Zugangsdaten') }}</h2>
            <p>{{ __('Das Passwort wird nur jetzt angezeigt. Bitte sicher weitergeben.') }}</p>
            <p class="credentials"><code>{{ $credentials['username'] }}</code> · <code>{{ $credentials['password'] }}</code></p>
        </div>
    @endif

    <div class="panel">
        <form method="get" class="search-bar">
            <div><label for="search">{{ __('Suche') }}</label><input type="search" id="search" name="search" value="{{ $search }}" placeholder="{{ __('Name, Benutzername oder E-Mail') }}"></div>
            <div><button class="secondary"><x-icon name="search" />{{ __('Filtern') }}</button></div>
        </form>
        <table class="cards users">
            <tr><th>{{ __('Name') }}</th><th>{{ __('Benutzername') }}</th><th>{{ __('Herkunft') }}</th><th>{{ __('Rechte') }}</th><th>{{ __('Zuletzt angemeldet') }}</th><th><span class="sr-only">{{ __('Aktionen') }}</span></th></tr>
            @forelse($users as $u)
                <tr @if(! $u->active) class="inactive" @endif>
                    <td class="lead" data-label="{{ __('Name') }}"><b>{{ $u->name }}</b>@if($u->email)<br><span class="hint">{{ $u->email }}</span>@endif</td>
                    <td data-label="{{ __('Benutzername') }}"><code>{{ $u->username }}</code></td>
                    <td data-label="{{ __('Herkunft') }}"><span class="badge">{{ $u->origin() }}</span>
                        @if($u->hasTwoFactor()) <span class="badge" title="{{ __('Zwei-Faktor eingerichtet') }}">2FA</span>@elseif(\App\Support\Mfa::isRequired($u)) <span class="badge open" title="{{ __('Zwei-Faktor ist Pflicht, aber noch nicht eingerichtet') }}">2FA !</span>@endif
                        @if($u->mustChangePassword()) <span class="badge open" title="{{ __('Muss das Startpasswort bei der nächsten Anmeldung ändern') }}">{{ __('Startpasswort') }}</span>@endif
                        @unless($u->active) <span class="badge cancelled">{{ __('gesperrt') }}</span>@endunless</td>
                    <td data-label="{{ __('Rechte') }}">
                        @if($u->is_admin)<span class="badge info">{{ __('Administrator') }}</span> @endif
                        @if($u->is_manager && ! $u->is_admin)<span class="badge">{{ __('Manager') }}</span> @endif
                        @if(! $u->canEdit())<span class="hint">{{ __('keine Pflegerechte') }}</span>@endif
                    </td>
                    <td class="hint date" data-label="{{ __('Zuletzt angemeldet') }}">{{ $u->last_login_at?->format('d.m.Y H:i') ?? '–' }}</td>
                    <td class="actions"><a class="btn secondary small" href="{{ route('users.index', ['edit' => $u->id]) }}#edit" aria-label="{{ __('Bearbeiten') }}: {{ $u->name }}">{{ __('Bearbeiten') }}</a></td>
                </tr>
            @empty
                <tr><td colspan="6"><div class="empty"><x-icon name="users" /><h2>{{ __('Keine Konten gefunden.') }}</h2><p>{{ __('Suchen Sie nach einem Teil des Namens, des Benutzernamens oder der E-Mail-Adresse.') }}</p></div></td></tr>
            @endforelse
        </table>
    </div>

    @if($editing)
        @php($u = $editing)
        <div class="panel spot" id="edit">
            <h2>{{ __('Konto bearbeiten') }}: {{ $u->name }} <span class="badge">{{ $u->origin() }}</span></h2>
            <form method="post" action="{{ route('users.update', $u) }}">
                @csrf @method('PUT')
                @if($u->isLocal())
                    @include('settings.partials.user-fields', ['user' => $u])
                    <label for="edit-password">{{ __('Neues Passwort (leer = unverändert, mindestens 8 Zeichen)') }}</label>
                    <input type="text" id="edit-password" name="password" value="" autocomplete="off" minlength="8" @invalid('password', 'edit-', old('form') === 'edit-')>
                    @fieldError('password', 'edit-', old('form') === 'edit-')
                    <p class="hint">
                        @if($u->is(auth()->user()))
                            {{ __('Ein neues Passwort meldet Sie auf allen anderen Geräten ab.') }}
                        @else
                            {{ __('Laufende Sitzungen dieses Kontos enden.') }}
                            @unless(config('demo.enabled')){{ __('Die Person muss das neue Passwort bei der nächsten Anmeldung ändern.') }}@endunless
                        @endif
                    </p>
                @else
                    <p class="hint">{{ __('Name, E-Mail und Rechte dieses Kontos kommen bei jeder Anmeldung aus dem Verzeichnis und lassen sich hier nicht ändern.') }}</p>
                @endif
                @unless($u->is(auth()->user()))
                    <label class="choice"><input type="checkbox" name="active" value="1" @checked(old('form') === 'edit-' ? old('active') : $u->active)> {{ __('Konto aktiv (ohne Haken: gesperrt, keine Anmeldung möglich)') }}</label>
                @else
                    <input type="hidden" name="active" value="1">
                @endunless
                <div class="row">
                    <div class="medium">
                        <label for="edit-mfa_policy">{{ __('Zwei-Faktor-Anmeldung (Ausnahme für dieses Konto)') }}</label>
                        <select id="edit-mfa_policy" name="mfa_policy">
                            <option value="" @selected(! $u->mfa_policy)>{{ __('wie Gruppe') }} ({{ \App\Support\Mfa::label(\App\Support\Mfa::policy($u->replicate(['mfa_policy']))) }})</option>
                            @foreach(\App\Support\Mfa::LEVELS as $level => $levelLabel)
                                <option value="{{ $level }}" @selected($u->mfa_policy === $level)>{{ __($levelLabel) }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="form-actions">
                    <button class="primary">{{ __('Speichern') }}</button>
                    <a class="btn secondary" href="{{ route('users.index') }}">{{ __('Abbrechen') }}</a>
                </div>
            </form>
            <div class="form-danger actions-row">
                @if($u->isLocal() && ! $u->is(auth()->user()))
                    <form method="post" action="{{ route('users.password', $u) }}" class="inline-form" onsubmit="return confirm(@js(__('Neues Startpasswort für :name vergeben?', ['name' => $u->name])))">
                        @csrf <button class="secondary small">{{ __('Passwort zurücksetzen') }}</button>
                    </form>
                @endif
                @if($u->hasTwoFactor())
                    <form method="post" action="{{ route('users.2fa', $u) }}" class="inline-form" onsubmit="return confirm(@js(__('Zwei-Faktor für :name zurücksetzen (z. B. Handy verloren)?', ['name' => $u->name])))">
                        @csrf @method('DELETE') <button class="secondary small">{{ __('Zwei-Faktor zurücksetzen') }}</button>
                    </form>
                @endif
                @unless($u->is(auth()->user()))
                    <form method="post" action="{{ route('users.destroy', $u) }}" class="inline-form" onsubmit="return confirm(@js(__('Konto :name wirklich löschen?', ['name' => $u->name])))">
                        @csrf @method('DELETE') <button class="quiet small danger"><x-icon name="trash" />{{ __('Konto löschen') }}</button>
                    </form>
                @endunless
            </div>
        </div>
    @endif

    {{-- Beim Bearbeiten eingeklappt, damit nicht zwei gleiche Formulare untereinander stehen
         Folded while editing, so that two equal forms do not stand below each other --}}
    <details class="panel fold" id="new" @if(! $editing || old('form') === 'new-') open @endif>
        <summary><x-icon name="chevron-right" />{{ __('Eigenes Konto anlegen') }}</summary>
        <form method="post" action="{{ route('users.store') }}">
            @csrf
            @include('settings.partials.user-fields', ['user' => null])
            <label for="new-password">{{ __('Passwort (leer = Startpasswort wird erzeugt und einmal angezeigt)') }}</label>
            <input type="text" id="new-password" name="password" value="" autocomplete="off" minlength="8" @invalid('password', 'new-', old('form') === 'new-')>
            @fieldError('password', 'new-', old('form') === 'new-')
            @unless(config('demo.enabled'))<p class="hint">{{ __('Die Person muss das Startpasswort bei der ersten Anmeldung ändern.') }}</p>@endunless
            <div class="form-actions"><button class="primary">{{ __('Anlegen') }}</button></div>
        </form>
    </details>
@endsection
