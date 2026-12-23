@extends('layouts.app')
@section('title', __('Einstellungen'))
@section('content')
    <div class="page-head"><h1>{{ __('Einstellungen') }}</h1></div>
    {{-- Nach einem Fehler zählen die Eingaben, auch abgewählte Kästchen / after an error the entries count, unticked boxes too --}}
    @php($returned = old('_token') !== null)

    <div class="settings-layout">
    <nav class="settings-nav" aria-label="{{ __('Abschnitte') }}">
        <ol>
            <li><a href="#company">{{ __('Firma & Erscheinungsbild') }}</a></li>
            <li><a href="#sign-in">{{ __('Anmeldung') }}</a></li>
            <li><a href="#roles">{{ __('Rollen') }}</a></li>
            <li><a href="#licence">{{ __('Lizenz') }}</a></li>
            <li><a href="#backup">{{ __('Backup') }}</a></li>
            <li><a href="#legal">{{ __('Impressum und Datenschutz') }}</a></li>
            <li class="apart"><a href="#test-connection">{{ __('Verbindung testen') }}</a></li>
            <li><a href="#backup-now">{{ __('Backup jetzt erstellen') }}</a></li>
            @if(config('test.enabled'))<li><a href="#test-system">{{ __('Testsystem') }}</a></li>@endif
        </ol>
    </nav>
    <div>
    <form method="post" action="{{ route('settings.update') }}" enctype="multipart/form-data">
        @csrf @method('PUT')

        {{-- ===== 1. Firma & Erscheinungsbild / Company & appearance ===== --}}
        <div class="panel" id="company">
            <h2>1 · {{ __('Firma & Erscheinungsbild') }}</h2>
            <div class="row">
                <div><label for="brand_company_name">{{ __('Firmenname (im Header, ersetzt „LinkHub“)') }}</label><input type="text" id="brand_company_name" name="brand_company_name" value="{{ old('brand_company_name', $settings['brand_company_name']) }}" placeholder="Musterfirma GmbH"></div>
            </div>
            <label for="logo">{{ __('Firmenlogo (PNG, JPG, SVG oder WebP, max. 2 MB)') }}</label>
            @if($settings['brand_logo_path'])
                <p><img src="{{ asset($settings['brand_logo_path']) }}" alt="{{ __('Aktuelles Logo') }}" class="logo-preview"></p>
                <label class="choice"><input type="checkbox" name="remove_logo" value="1"> {{ __('Logo entfernen') }}</label>
            @endif
            <input type="file" id="logo" name="logo" accept=".png,.jpg,.jpeg,.svg,.webp" @invalid('logo')>
            @fieldError('logo')
            <div class="colors">
                @foreach(['brand_header_color' => __('Header-Farbe'), 'brand_accent_color' => __('Akzentfarbe (Buttons, Links)'), 'brand_footer_color' => __('Footer-Farbe')] as $key => $label)
                    <div><label for="{{ $key }}">{{ $label }}</label><input type="color" id="{{ $key }}" name="{{ $key }}" value="{{ old($key, $settings[$key] ?: config('product.colors.' . $key)) }}"></div>
                @endforeach
            </div>
            <label for="brand_footer_text">{{ __('Footer-Text') }}</label>
            <input type="text" id="brand_footer_text" name="brand_footer_text" value="{{ old('brand_footer_text', $settings['brand_footer_text']) }}" placeholder="© Musterfirma GmbH · {{ __('Link- und Applikationsportal') }}">
            <p class="hint">{{ __('Die Farben gelten im hellen und im dunklen Modus. Schrift und Links passen sich an, damit sie auf jeder Farbe lesbar bleiben.') }}</p>
        </div>

        {{-- ===== 2. Anmeldung / Sign-in ===== --}}
        <div class="panel" id="sign-in">
            <h2>2 · {{ __('Anmeldung') }}</h2>
            <p>{{ __('Das Portal selbst ist ohne Anmeldung nutzbar. Zum Pflegen melden sich Manager und Administratoren an – mit eigenen Konten (Menü „Benutzer“) und zusätzlich, wenn eingeschaltet, mit ihrem Konto aus dem Verzeichnis: Active Directory, Samba AD, OpenLDAP oder Univention.') }}</p>
            @if($demo)
                <div class="flash"><x-icon name="info" /><div>{{ __('Demo-Modus: Die Anmeldung läuft über die eingebauten Demo-Konten. Ein Verzeichnis wird nicht angesprochen.') }}</div></div>
            @endif
            <label class="choice"><input type="checkbox" name="ldap_enabled" value="1" @checked($returned ? old('ldap_enabled') : $directory['enabled'])> <b>{{ __('Anmeldung über das Verzeichnis einschalten') }}</b></label>
            <div class="row">
                <div><label for="ldap_host">{{ __('Server (Hostname oder IP, mehrere mit Komma)') }}</label><input type="text" id="ldap_host" name="ldap_host" value="{{ old('ldap_host', $directory['host']) }}" placeholder="dc01.firma.local" autocapitalize="none" spellcheck="false" @invalid('ldap_host')>@fieldError('ldap_host')</div>
                <div class="narrow"><label for="ldap_port">{{ __('Port') }}</label><input type="number" id="ldap_port" name="ldap_port" value="{{ old('ldap_port', $directory['port']) }}" min="1" max="65535" @invalid('ldap_port')>@fieldError('ldap_port')</div>
                <div class="medium">
                    <label for="ldap_encryption">{{ __('Verschlüsselung') }}</label>
                    <select id="ldap_encryption" name="ldap_encryption">
                        @foreach(\App\Support\Directory::ENCRYPTION as $value => $label)
                            <option value="{{ $value }}" @selected(old('ldap_encryption', $directory['encryption']) === $value)>{{ __($label) }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <label class="choice"><input type="checkbox" name="ldap_certificate" value="1" @checked($returned ? old('ldap_certificate') : $directory['certificate'])> {{ __('Zertifikat des Servers prüfen (empfohlen; aus bei selbst signierten Zertifikaten im Testnetz)') }}</label>
            <label for="ldap_ca_certificate">{{ __('Eigene Zertifizierungsstelle (CA-Zertifikat im PEM-Format, optional)') }}</label>
            <textarea id="ldap_ca_certificate" name="ldap_ca_certificate" rows="4" spellcheck="false" autocapitalize="none" placeholder="-----BEGIN CERTIFICATE-----&#10;…&#10;-----END CERTIFICATE-----" class="raw" @invalid('ldap_ca_certificate')>{{ old('ldap_ca_certificate', $directory['ca_certificate']) }}</textarea>
            @fieldError('ldap_ca_certificate')
            <p class="hint">{{ __('Nötig, wenn das Verzeichnis ein Zertifikat der eigenen Firmen- oder Schul-CA verwendet. Dann die Prüfung eingeschaltet lassen, statt sie abzuschalten.') }}</p>
            <label for="ldap_base_dn">{{ __('Suchbasis (Base DN)') }}</label>
            <input type="text" id="ldap_base_dn" name="ldap_base_dn" value="{{ old('ldap_base_dn', $directory['base_dn']) }}" placeholder="DC=firma,DC=local" autocapitalize="none" spellcheck="false" @invalid('ldap_base_dn')>@fieldError('ldap_base_dn')
            <div class="row">
                <div><label for="ldap_bind_dn">{{ __('Servicekonto (DN oder Anmeldename, nur lesend)') }}</label><input type="text" id="ldap_bind_dn" name="ldap_bind_dn" value="{{ old('ldap_bind_dn', $directory['bind_dn']) }}" placeholder="CN=svc-linkhub,OU=Service,DC=firma,DC=local" autocomplete="off"></div>
                <div><label for="ldap_bind_password">{{ __('Passwort des Servicekontos') }} <span class="optional">({{ __('leer lassen = unverändert; nach einem Serverwechsel neu eingeben') }})</span></label><input type="password" id="ldap_bind_password" name="ldap_bind_password" value="" autocomplete="new-password"></div>
            </div>
            <details class="fold" @if($errors->hasAny(['ldap_user_attribute', 'ldap_user_filter', 'ldap_bind_template', 'ldap_timeout'])) open @endif>
                <summary><x-icon name="chevron-right" />{{ __('Weitere Angaben (meist nicht nötig)') }}</summary>
                <div class="row">
                    <div><label for="ldap_user_attribute">{{ __('Attribut mit dem Benutzernamen') }}</label><input type="text" id="ldap_user_attribute" name="ldap_user_attribute" value="{{ old('ldap_user_attribute', $directory['user_attribute']) }}" placeholder="sAMAccountName"><p class="hint">{{ __('Active Directory: sAMAccountName · OpenLDAP/Univention: uid') }}</p></div>
                    <div><label for="ldap_user_filter">{{ __('Benutzerfilter (LDAP-Filter)') }}</label><input type="text" id="ldap_user_filter" name="ldap_user_filter" value="{{ old('ldap_user_filter', $directory['user_filter']) }}" placeholder="(&(objectClass=user)(!(userAccountControl:1.2.840.113556.1.4.803:=2)))" @invalid('ldap_user_filter')>@fieldError('ldap_user_filter')<p class="hint">{{ __('Schränkt ein, wer sich anmelden darf, z. B. nur aktive Konten einer OU.') }}</p></div>
                </div>
                <div class="row">
                    <div><label for="ldap_bind_template">{{ __('Ohne Servicekonto: Anmeldename nach Vorlage') }}</label><input type="text" id="ldap_bind_template" name="ldap_bind_template" value="{{ old('ldap_bind_template', $directory['bind_template']) }}" placeholder="%s@firma.local"><p class="hint">{{ __('%s wird durch den eingegebenen Benutzernamen ersetzt, z. B. %s@firma.local oder uid=%s,ou=people,dc=firma,dc=local.') }}</p></div>
                    <div class="narrow"><label for="ldap_timeout">{{ __('Zeitlimit (Sekunden)') }}</label><input type="number" id="ldap_timeout" name="ldap_timeout" value="{{ old('ldap_timeout', $directory['timeout']) }}" min="1" max="60" @invalid('ldap_timeout')>@fieldError('ldap_timeout')</div>
                </div>
            </details>
            <p class="hint">{{ __('Nach dem Speichern unten „Verbindung testen“ anklicken. Ein eigenes Admin-Konto bleibt als Notzugang immer möglich (docker exec linkhub php artisan linkhub:admin-password).') }}</p>
            <h3>{{ __('Zwei-Faktor-Anmeldung') }}</h3>
            <p class="hint">{{ __('Zusätzlicher Code aus einer Authenticator-App – je Gruppe: Pflicht (muss eingerichtet werden), wählbar (jeder kann) oder aus. Gehört jemand zu mehreren Gruppen, gilt die strengste Stufe. Ausnahmen je Benutzer unter „Benutzer“.') }}</p>
            <div class="row">
                @foreach(\App\Support\Mfa::groups() as $mfaKey => [$mfaLabel])
                    <div class="third">
                        <label for="mfa_{{ $mfaKey }}">{{ $mfaLabel }}</label>
                        <select id="mfa_{{ $mfaKey }}" name="mfa_{{ $mfaKey }}">
                            @foreach(\App\Support\Mfa::LEVELS as $level => $levelLabel)
                                <option value="{{ $level }}" @selected(old('mfa_' . $mfaKey, \App\Support\Mfa::level($mfaKey)) === $level)>{{ __($levelLabel) }}</option>
                            @endforeach
                        </select>
                    </div>
                @endforeach
            </div>
            <label for="mfa_required_groups">{{ __('Verzeichnisgruppen mit Pflicht (eine je Zeile, DN oder Name)') }}</label>
            <textarea id="mfa_required_groups" name="mfa_required_groups" rows="2" placeholder="Geschaeftsfuehrung&#10;CN=IT-Admins,OU=Gruppen,DC=firma,DC=local" @invalid('mfa_required_groups')>{{ old('mfa_required_groups', \App\Models\Setting::get('mfa_required_groups')) }}</textarea>
            @fieldError('mfa_required_groups')
            <p class="hint">{{ __('Mitglieder dieser Gruppen müssen den zweiten Faktor einrichten – unabhängig von ihren Rechten in der Anwendung. Eine neue Gruppe gilt auch für laufende Sitzungen.') }}</p>
        </div>

        {{-- ===== 3. Rollen aus Gruppen / Roles from groups ===== --}}
        <div class="panel" id="roles">
            <h2>3 · {{ __('Rollen aus Gruppen des Verzeichnisses') }}</h2>
            <p class="hint">{{ __('Gilt für Konten aus dem Verzeichnis: Gruppen als vollständiger DN oder nur als Gruppenname. Bei eigenen Konten vergeben Sie die Rechte unter „Benutzer“.') }}
                {{ __('Ein Gruppenname wird beim Speichern zum vollständigen DN, damit eine gleichnamige Gruppe in einer anderen OU nicht mitzählt. Gibt es den Namen mehrfach, ist der DN einzutragen.') }}</p>
            <label for="ad_group_admins">{{ __('Gruppe: Administratoren') }}</label>
            <input type="text" id="ad_group_admins" name="ad_group_admins" value="{{ old('ad_group_admins', $settings['ad_group_admins']) }}" placeholder="LinkHub-Admins" @invalid('ad_group_admins')>
            @fieldError('ad_group_admins')
            <p class="hint">{{ __('Mitglieder erhalten Vollzugriff inklusive Benutzer, Einstellungen, Audit-Log und Backup. Leer = Wert aus der Konfiguration (AD_GROUP_ADMINS).') }}</p>

            <label for="ad_group_managers">{{ __('Gruppe: Manager') }}</label>
            <input type="text" id="ad_group_managers" name="ad_group_managers" value="{{ old('ad_group_managers', $settings['ad_group_managers']) }}" placeholder="LinkHub-Manager" @invalid('ad_group_managers')>
            @fieldError('ad_group_managers')
            <p class="hint">{{ __('Mitglieder pflegen Applikationen, Bereiche, Abteilungen und Kategorien. Leer = Wert aus der Konfiguration (AD_GROUP_MANAGERS).') }}</p>

            <p class="hint">{{ __('Änderungen an den Gruppen wirken ab der nächsten Anmeldung der Benutzer. Verschachtelte Gruppen werden bei Active Directory aufgelöst.') }}</p>
        </div>

        {{-- ===== 4. Lizenz / Licence ===== --}}
        <div class="panel" id="licence">
            <h2>4 · {{ __('Lizenz') }}</h2>
            <div class="row">
                <div><label for="license_company">{{ __('Firma (Lizenznehmer)') }}</label><input type="text" id="license_company" name="license_company" value="{{ old('license_company', $settings['license_company']) }}" placeholder="Musterfirma GmbH"></div>
                <div><label for="license_key">{{ __('Lizenzschlüssel (20 Zeichen)') }}</label><input type="text" id="license_key" name="license_key" value="{{ old('license_key', $settings['license_key']) }}" maxlength="20" placeholder="2ABCD123426020299999" class="raw" @invalid('license_key')>@fieldError('license_key')</div>
            </div>
            <p class="hint">{{ __('Schema: Stelle 1 = 1 Standard- / 2 Enterprise-Lizenz · Stellen 2–9 = Kundennummer (Buchstaben/Zahlen) · Stellen 10–15 = Support-Ende als JJMMTT (z. B. 260202) · Stellen 16–20 = Lizenzanzahl (99999 = unlimitiert). Nur schema-konforme Schlüssel werden gespeichert. Die Anzeige erfolgt im Footer unter „Hilfe“ – ein abgelaufener Support wird dort rot angezeigt, hat aber keine funktionalen Auswirkungen.') }}</p>
        </div>

        {{-- ===== 5. Backup ===== --}}
        <div class="panel" id="backup">
            <h2>5 · {{ __('Backup') }}</h2>
            <div class="row">
                <div class="medium">
                    <label for="backup_retention_days">{{ __('Aufbewahrung automatischer Backups (Tage)') }}</label>
                    <input type="number" id="backup_retention_days" name="backup_retention_days" value="{{ old('backup_retention_days', $settings['backup_retention_days'] ?? config('linkhub.backup_min_retention_days')) }}" min="1" max="3650" required @invalid('backup_retention_days')>@fieldError('backup_retention_days')
                </div>
            </div>
            <p class="hint">{{ __('Nächtliche Sicherung um 01:30 Uhr in den Backup-Ordner (mit SHA-256-Prüfsummen). Mindestaufbewahrung: :n Tage – kürzere Werte werden automatisch angehoben. Manuelle Backups unter backups/manual werden nie automatisch gelöscht.', ['n' => config('linkhub.backup_min_retention_days')]) }}</p>
            <p class="hint">{{ __('Jede Sicherung enthält Datenbank, Logo und den App-Schlüssel. Ohne den Schlüssel wären Servicekonto-Passwort und Zwei-Faktor nach einer Wiederherstellung auf neuer Hardware nicht lesbar. Den Ordner backups dürfen deshalb nur Administratoren lesen.') }}</p>
        </div>

        @include('partials.legal-settings', ['number' => '6'])

        <div class="save-bar"><button class="primary">{{ __('Einstellungen speichern') }}</button><span class="hint">{{ __('Speichert alle Abschnitte 1 bis 6.') }}</span></div>
    </form>

    <div class="panel" id="test-connection">
        <h2>{{ __('Verbindung zum Verzeichnis testen') }}</h2>
        <p class="hint">{{ __('Prüft mit den gespeicherten Angaben aus Abschnitt 2: Server erreichbar, Verschlüsselung, Servicekonto, Suchbasis lesbar.') }}</p>
        <form method="post" action="{{ route('settings.testldap') }}">
            @csrf
            <button class="secondary">{{ __('Verbindung testen') }}</button>
        </form>
    </div>

    <div class="panel" id="backup-now">
        <h2>{{ __('Backup jetzt erstellen') }}</h2>
        <p class="hint">{{ __('Schreibt unabhängig vom Zeitplan ein Backup mit Prüfsummendatei nach backups/manual – z. B. direkt vor einem Update oder vor der Übernahme in das Testsystem.') }}</p>
        <form method="post" action="{{ route('backup.now') }}">
            @csrf
            <button class="secondary">{{ __('Jetzt zusätzliches Backup erstellen') }}</button>
        </form>
    </div>

    @if(config('test.enabled'))
    <div class="panel spot warn" id="test-system">
        <h2>{{ __('Testsystem') }}</h2>
        <p class="hint">{{ __('Diese Instanz läuft im Testsystem-Modus (eigener Datenbestand, Port 7281). Hier lässt sich der letzte Produktionsstand einspielen – dabei werden alle Testdaten ersetzt. Quelle ist die neueste Sicherung aus dem Backup-Ordner der Produktion (inkl. manueller Backups); die Prüfsumme wird vor dem Einspielen verifiziert. Tipp: In der Produktion vorher „Jetzt zusätzliches Backup erstellen“ klicken, dann ist der Stand minutenaktuell.') }}</p>
        <p class="hint">{{ __('Danach gelten die Konten der Produktion: Sie werden abgemeldet und melden sich mit einem Konto der Produktion neu an. Den App-Schlüssel der Produktion übernimmt das Testsystem nicht. Was damit verschlüsselt ist, wird beim Einspielen zurückgesetzt: die Zwei-Faktor-Anmeldung aller Konten und das Passwort des Servicekontos. Ein Demo-Modus endet.') }}</p>
        @error('restore')<div class="flash err"><x-icon name="alert" /><div>{{ $message }}</div></div>@enderror
        <form method="post" action="{{ route('test-system.restore') }}"
              onsubmit="return confirm(@js(__('Letztes Produktions-Backup ins Testsystem einspielen? ALLE aktuellen Testdaten werden dabei ersetzt. Fortfahren?')))">
            @csrf <button class="primary danger">{{ __('Produktionsstand jetzt einspielen') }}</button>
        </form>
    </div>
    @endif
    </div>
    </div>
@endsection
