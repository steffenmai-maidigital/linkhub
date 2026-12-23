# Sicherheit / Security

*Erst Deutsch, dann Englisch — German first, English below.*

## Deutsch

### Sicherheitslücke melden

Bitte melden Sie Sicherheitslücken **nicht** öffentlich als Issue, sondern
vertraulich an die Betreuer des Projekts, über die private
Sicherheitsmeldung von GitHub (*Security → Report a vulnerability*). Wir
melden uns so schnell wie möglich und sagen Bescheid, sobald eine
Korrektur veröffentlicht ist.

Hilfreich sind: betroffene Version (Anmeldeseite oder **Hilfe**),
eine kurze Beschreibung, Schritte zum Nachstellen und, falls bekannt,
mögliche Auswirkungen.

### Unterstützte Versionen

Korrekturen gibt es nur für die **neueste Version** (Schema JJMMTTNN, siehe
[README](README.md#versionen-und-docker-images)). Ältere Versionen bleiben auf ghcr.io
abrufbar, bekommen aber keine Patches mehr. Vor einer Meldung bitte prüfen, ob das
Problem in der neuesten Version noch besteht.

GitHub baut das Image der neuesten Version **jeden Montag** neu, mit aktuellen Patches für
PHP, Debian und die PHP-Pakete. Diese Patches kommen mit
`docker compose pull && docker compose up -d` auf den Server, auch wenn die Versionsnummer
gleich bleibt. Wer das Image selbst baut, holt sie mit einem
[Bau ohne Zwischenspeicher](installation/docker.md#selbst-bauen).

### Image prüfen

An jedem Image, das nach Version 26112001 gebaut wurde, hängen eine Stückliste (SBOM) und
ein Herkunftsnachweis (Provenance). Die Stückliste nennt alle enthaltenen Pakete, der
Nachweis den Quellstand und den Lauf auf GitHub:

```bash
docker buildx imagetools inspect ghcr.io/steffenmai-maidigital/linkhub:latest --format '{{ json .SBOM }}'
docker buildx imagetools inspect ghcr.io/steffenmai-maidigital/linkhub:latest --format '{{ json .Provenance }}'
```

Ob für die PHP-Pakete im Image Schwachstellen bekannt sind, zeigt Composer (braucht
Internet):

```bash
docker run --rm --entrypoint composer ghcr.io/steffenmai-maidigital/linkhub:latest audit --no-dev
```

Dieselbe Prüfung läuft auf GitHub bei jedem Neubau. Eine Meldung bedeutet nicht
zwingend, dass LinkHub betroffen ist; meist hilft ein Update.

### Eingebaute Schutzmaßnahmen

- **Portal nur lesend**, zeigt ausschließlich gepflegte Inhalte; jede
  schreibende Aktion erfordert eine Anmeldung.
- **Eigene Konten** mit bcrypt-Passwort, optional zusätzlich ein Verzeichnis
  (Active Directory, LDAP); Verzeichnis-Passwörter speichert LinkHub nicht.
- **Startpasswörter** (erster Administrator, neue Konten, zurückgesetzte
  Passwörter, Notzugang) müssen bei der Anmeldung geändert werden; bis dahin
  ist nur **Mein Konto** erreichbar.
- **Passwortwechsel beendet die anderen Sitzungen** des Kontos, auch nach
  einem Zurücksetzen durch einen Administrator. Eine Anmeldung mit
  Verzeichniskonto gilt höchstens 10 Stunden.
- **Rollen aus Verzeichnisgruppen**, bei jedem Login neu abgeglichen; ein
  Gruppenname wird beim Speichern zum eindeutigen DN, doppelte Namen lehnt
  LinkHub ab.
- **Bremse gegen Passwort-Raten**: 10 Anmeldeversuche je Minute und Adresse,
  dazu 10 Fehlversuche je Konto, egal in welcher Schreibweise; neue
  Sitzung bei jedem Login, CSRF-Schutz aller Formulare.
- **Audit-Log** mit SHA-256-Hash-Kette und Prüf-Knopf.
- **Uploads**: nur PNG, JPG, SVG und WebP bis 2 MB, eigener Dateiname.
- **Handbücher in der Anwendung**: Markdown wird ohne HTML und ohne
  unsichere Links dargestellt.
- **Backups** mit SHA-256-Prüfsumme; das Testsystem prüft sie vor dem
  Einspielen. Sie enthalten den App-Schlüssel, damit verschlüsselte Angaben
  nach einer Wiederherstellung lesbar sind, sind nicht für alle lesbar
  (`0640`) und lassen sich nicht im Browser herunterladen.

Details: [docs/SECURITY.md](docs/SECURITY.md).

### Hinweise für den Betrieb

- Nur über HTTPS betreiben (Reverse Proxy mit Zertifikat), Port `7280`
  nicht direkt freigeben.
- **`TRUSTED_PROXIES`** steht ab Werk auf allen internen Netzen (`10.0.0.0/8`,
  `172.16.0.0/12`, `192.168.0.0/16`), damit ein Reverse Proxy ohne weitere
  Einstellung funktioniert. Bekannte Folge: Jedes Gerät in diesen Netzen kann
  mit einer gefälschten Kopfzeile `X-Forwarded-For` eine andere Adresse
  vortäuschen; die Anmeldebremse je Adresse greift dann nicht, die Sperre je
  Konto schon. Wer das vermeiden will, trägt nur die IP des Reverse
  Proxys ein.
- LDAPS zum Domain Controller verwenden; das Servicekonto braucht nur
  Leserechte.
- Den Demo-Modus nie im Produktivbetrieb verwenden (`admin` / `admin`).
- `APP_DEBUG` im Betrieb immer auf `false` lassen.
- `docker-compose.yml` kann `APP_KEY`, `ADMIN_PASSWORD` und den AD-Zugang
  enthalten: Dateirechte restriktiv halten.
- Den Ordner `backups` und alle Kopien dürfen nur Administratoren lesen: Wer
  eine Sicherung hat, kann mit dem enthaltenen App-Schlüssel das
  Servicekonto-Passwort und die Zwei-Faktor-Geheimnisse entschlüsseln.
- **Protokolle aus der Zeit vor 26112001 löschen.** War das Verzeichnis bei einer
  Anmeldung nicht erreichbar, konnte bis Version 26101802 der Anfang des eingegebenen
  Passworts im Fehlerprotokoll stehen (`storage/logs`). Nach dem Update einmal ausführen:

  ```bash
  docker exec linkhub sh -c 'rm -f storage/logs/laravel*.log'
  ```

  Kopien des Volumes `linkhub_app-storage` ebenfalls löschen. Gab es in dieser Zeit
  Störungen des Verzeichnisses, die Passwörter der Betroffenen ändern.
- Mindestens einmal im Monat aktualisieren, auch ohne neue Versionsnummer.

## English

### Reporting a vulnerability

Please do **not** report security vulnerabilities as a public issue. Report
them privately to the project maintainers via GitHub's private vulnerability
reporting (*Security → Report a vulnerability*). We will get back to you as
soon as possible and let you know once a fix has been released.

Helpful details: the affected version (login page or **Help**),
a short description, steps to reproduce and, if known, the possible impact.

### Supported versions

Fixes are only provided for the **latest version** (scheme YYMMDDNN, see the
[README](README.en.md#versions-and-docker-images)). Older versions remain available on
ghcr.io but no longer get patches. Before reporting, please check whether the problem
still exists in the latest version.

GitHub rebuilds the image of the latest version **every Monday** with current patches for
PHP, Debian and the PHP packages. `docker compose pull && docker compose up -d` brings
these patches to your server, even if the version number stays the same. If you build the
image yourself, you get them with a
[build without the cache](installation/en/docker.md#building-it-yourself).

### Checking the image

Every image built after version 26112001 carries a bill of materials (SBOM) and a
provenance record. The bill of materials lists all packages it contains, the provenance
names the source state and the run on GitHub:

```bash
docker buildx imagetools inspect ghcr.io/steffenmai-maidigital/linkhub:latest --format '{{ json .SBOM }}'
docker buildx imagetools inspect ghcr.io/steffenmai-maidigital/linkhub:latest --format '{{ json .Provenance }}'
```

Composer shows whether vulnerabilities are known for the PHP packages in the image (needs
internet access):

```bash
docker run --rm --entrypoint composer ghcr.io/steffenmai-maidigital/linkhub:latest audit --no-dev
```

GitHub runs the same check on every rebuild. An advisory does not necessarily mean that
LinkHub is affected; usually an update helps.

### Built-in protections

- **Read-only portal** showing only maintained content; every write action
  requires login.
- **Own accounts** with bcrypt passwords, optionally a directory as well
  (Active Directory, LDAP); LinkHub does not store directory passwords.
- **Initial passwords** (first administrator, new accounts, reset passwords,
  emergency access) must be changed at sign-in; until then only **My
  account** is available.
- **A password change ends the other sessions** of the account, also after a
  reset by an administrator. A sign-in with a directory account is valid for
  10 hours at most.
- **Roles from directory groups**, re-synchronised on every login; a group
  name becomes its unambiguous DN when saving, duplicate names are refused.
- **Password-guessing brake**: 10 login attempts per minute and address, plus
  10 failures per account, whatever the spelling; new session on every login,
  CSRF protection on all forms.
- **Audit log** with a SHA-256 hash chain and a verify button.
- **Uploads**: only PNG, JPG, SVG and WebP up to 2 MB, generated file name.
- **In-app manuals**: Markdown is rendered without HTML and without unsafe
  links.
- **Backups** with SHA-256 checksums; the test system verifies them before
  restoring. They contain the app key so that encrypted data stays readable
  after a restore, are not world-readable (`0640`) and cannot be downloaded
  in the browser.

Details (German): [docs/SECURITY.md](docs/SECURITY.md).

### Operating securely

- Only run it over HTTPS behind a reverse proxy; do not expose port `7280`
  directly.
- **`TRUSTED_PROXIES`** covers all internal networks by default (`10.0.0.0/8`,
  `172.16.0.0/12`, `192.168.0.0/16`) so that a reverse proxy works without
  further settings. Known consequence: any device in these networks can fake
  another address with a forged `X-Forwarded-For` header; the sign-in throttle
  per address then does not apply, the lock per account still does. To
  avoid this, enter only the reverse proxy's IP.
- Use LDAPS; the service account only needs read access.
- Never use demo mode in production (`admin` / `admin`).
- Always keep `APP_DEBUG` set to `false` in production.
- `docker-compose.yml` may contain `APP_KEY`, `ADMIN_PASSWORD` and AD
  credentials: keep file permissions tight.
- Only administrators may read the `backups` folder and all copies: whoever
  has a backup can decrypt the service account password and the two-factor
  secrets with the app key inside.
- **Delete logs from before 26112001.** Up to version 26101802, the beginning of the
  password entered could end up in the error log (`storage/logs`) if the directory was not
  reachable during a sign-in. Run this once after the update:

  ```bash
  docker exec linkhub sh -c 'rm -f storage/logs/laravel*.log'
  ```

  Delete copies of the volume `linkhub_app-storage` as well. If the directory had outages in
  that time, change the passwords of the people affected.
- Update at least once a month, even without a new version number.
