<img src="public/img/linkhub.svg" alt="" width="72" height="72">

# LinkHub – Community Edition

**Deutsch** · [English](README.en.md)

[![Aktuelle Version](https://img.shields.io/github/v/release/steffenmai-maidigital/linkhub?label=Version&color=2b6cb0)](https://github.com/steffenmai-maidigital/linkhub/releases/latest)
[![Lizenz: AGPL-3.0-or-later](https://img.shields.io/badge/Lizenz-AGPL--3.0--or--later-2b6cb0)](LICENSE)
[![Docker: amd64, arm64](https://img.shields.io/badge/Docker-amd64%20%C2%B7%20arm64-2b6cb0)](https://github.com/steffenmai-maidigital/linkhub/pkgs/container/linkhub)

**Die Startseite für alle Web-Anwendungen eines Unternehmens, gepflegt statt gewachsen.**

- **Für Mitarbeiter:** eine Seite mit allen Anwendungen, Kurzbeschreibung und Anleitung. Suche und Filter nach Bereich
  und Abteilung, ohne Anmeldung.
- **Für die Pflege:** Manager ändern Einträge im Browser. Jede Änderung steht im Audit-Log mit SHA-256-Hash-Kette.
- **Für die IT:** ein Docker-Image mit SQLite, nächtliche Sicherung und auf Wunsch ein getrenntes Testsystem. Anmeldung
  mit eigenen Konten, zusätzlich über Active Directory oder LDAP möglich.

![Das Portal von LinkHub: Anwendungen als Kacheln, nach Kategorien geordnet, darüber Suche und Filter](docs/images/linkhub-portal-de.webp)

Weitere Bilder: [www.mai-digital.de/linkhub.html](https://www.mai-digital.de/linkhub.html)

## In zwei Minuten ausprobieren

Voraussetzung ist Docker. Der Befehl lädt das fertige Image (gut 200 MB) und startet es mit zwölf Beispielanwendungen:

```bash
docker run --rm --name linkhub-demo -p 127.0.0.1:7280:80 -e DEMO_MODE=true ghcr.io/steffenmai-maidigital/linkhub:latest
```

Dann <http://localhost:7280> öffnen. Zum Pflegen oben rechts als `manager` / `manager` oder `admin` / `admin` anmelden.
`Strg + C` beendet die Demo und löscht ihre Daten.

Dauerhaft betreiben: siehe [Schnellstart](#schnellstart). Alle Anleitungen: [Anleitungen](#anleitungen).

## Gut zu wissen

- Wer das Portal erreicht, sieht alle Einträge. Bereiche und Abteilungen sind Filter, kein Zugriffsschutz; vertrauliche
  Adressen gehören nicht hinein.
- LinkHub meldet niemanden in den verlinkten Anwendungen an (kein Single Sign-on).
- Es gibt kein Hosting-Angebot; LinkHub läuft im eigenen Netz.
- Korrekturen gibt es für die neueste Version. Neue Versionen meldet GitHub per E-Mail: **Watch → Custom → Releases**.

## Warum?

Lesezeichen-Listen im Intranet veralten, und neue Kollegen wissen nicht, wo
welche Anwendung liegt. LinkHub macht daraus ein gepflegtes Portal:

- **Portal ohne Anmeldung**, nur lesend — es zeigt ausschließlich gepflegte
  Links und Beschreibungen, keine personenbezogenen Daten.
- **Pflege mit eigenem Konto oder Windows-Konto**: Administratoren legen
  Konten in der Oberfläche an; zusätzlich kann ein Verzeichnis (Active
  Directory, Samba AD, OpenLDAP, Univention) angebunden werden — Rollen
  kommen dann bei jedem Login aus den Gruppen.
- **Nachvollziehbar**: jede Änderung im Audit-Log mit SHA-256-Hash-Kette.
- **Gesichert**: nächtliches Backup mit Prüfsummen, dazu ein Testsystem mit
  Übernahme des Produktionsstands per Klick.

## Funktionen

| Bereich | Was geht |
|---|---|
| Portal | Kacheln mit farbigem Kürzel und Kurzbeschreibung, ein Klick öffnet die Anwendung, das Buch-Symbol ihre Anleitung; Suche ganz oben, die Eingabetaste öffnet den ersten Treffer; hell und dunkel; druckbar als Aushang |
| Filter | Bereiche als Reiter, darunter die Abteilungen des Bereichs; „Alle“ zeigt den ganzen Katalog |
| Sichtbarkeit | Anwendungen gehören zu Bereichen und/oder Abteilungen; ohne Zuordnung nur unter „Alle“ |
| Kategorien | Abschnitte auf der Startseite (z. B. „Kommunikation“); ohne Kategorie unter „Weitere“ |
| Pflege | Anwendungen per Formular; Bereiche, Abteilungen und Kategorien mit Inline-Bearbeitung |
| Sprachen | Oberfläche Deutsch/Englisch mit Umschalter; optionale englische Namen und Beschreibungen für alle Inhalte |
| Gestaltung | Firmenname (ersetzt „LinkHub“ im Header), Logo, Header-, Akzent- und Footer-Farbe, Footer-Text; Schrift und Links bleiben auf jeder gewählten Farbe lesbar, hell und dunkel |
| Impressum und Datenschutz | einzeln einschaltbar, als eigener Text oder Link auf die Firmen-Homepage; ohne Anmeldung erreichbar, mit Vorlage für die Datenschutzhinweise |
| Audit | jede Eingabe, Änderung und Löschung sowie An- und Abmeldungen (spatie/activitylog) mit Hash-Kette und Prüf-Knopf |
| Backup | nächtlich um 01:30 Uhr, Aufbewahrung einstellbar (mindestens 4 Tage); „Jetzt sichern“ mit Prüfsummendatei, wird nie automatisch gelöscht; jede Sicherung enthält Datenbank, Logo und App-Schlüssel und bleibt auf dem Server (kein Download im Browser) |
| Testsystem | zweite, getrennte Instanz (Port 7281) mit TESTSYSTEM-Banner und Einspielen des letzten Produktionsstands |
| Hilfe | Version, Lizenz, Handbücher und Changelog direkt in der Anwendung (Footer → **Hilfe**) |
| Anmeldung | eigene Konten (Menü **Benutzer**) immer, Startpasswörter müssen bei der ersten Anmeldung geändert werden, ein Passwortwechsel beendet die anderen Sitzungen; Verzeichnis optional mit „Verbindung testen“; Gruppen als DN oder Name (ein Name wird beim Speichern zum DN), verschachtelte AD-Gruppen; Notzugang per `php artisan linkhub:admin-password` (mit `--disable-2fa` auch ohne zweiten Faktor) |
| Zwei-Faktor | TOTP mit Authenticator-App; je Gruppe Pflicht, wählbar oder aus, Verzeichnisgruppen mit Pflicht, Ausnahme je Benutzer; Wiederherstellungscodes; Zurücksetzen durch Administratoren |
| Betrieb | Docker, SQLite (WAL), sicheres Update mit Downgrade-Schutz, Demo-Modus ohne Verzeichnis |
| Sicherheit | Sicherheits-Header (CSP, HSTS), Bremse gegen Passwort-Raten je Adresse und je Benutzername, Proxy-Angaben nur aus internen Netzen |

## Rollen

| Rolle | Darf |
|---|---|
| **Besucher** | Portal ansehen, suchen, filtern — ohne Anmeldung |
| **Benutzer ohne Pflegerechte** | angemeldet: zusätzlich Hilfe und eigenes Konto (Passwort, Zwei-Faktor) |
| **Manager** | Anwendungen, Bereiche, Abteilungen und Kategorien pflegen |
| **Administrator** | zusätzlich Benutzer, Einstellungen, Audit-Log, Backup und Testsystem |

Manager und Administratoren sind entweder **eigene Konten** (Menü
**Benutzer**, Rechte per Haken) oder **Verzeichniskonten**: Dann bestimmt je
eine Gruppe die Rolle (**Einstellungen → 3 · Rollen aus Gruppen**, Startwerte
aus `AD_GROUP_MANAGERS` und `AD_GROUP_ADMINS`). Der Abgleich läuft bei jedem
Login; bei Active Directory werden auch verschachtelte Gruppen aufgelöst.
Verzeichniskonten entstehen automatisch beim ersten Login.

## Anleitungen

- [Installation mit Docker](installation/docker.md) — Linux-Server, Mini-PC, Docker Desktop, Reverse Proxy
- [Installation auf Synology (Container Manager)](installation/synology.md)
- [Betrieb](installation/betrieb.md) — Updates, Sicherung, Wiederherstellung, Testsystem
- Handbücher: [Benutzer](docs/USER-GUIDE.md) · [Administrator](docs/ADMIN-GUIDE.md) · [Architektur](docs/ARCHITECTURE.md) · [Sicherheit](docs/SECURITY.md) · [Überblick](docs/DOCUMENTATION.md)

## Schnellstart

Voraussetzung ist Docker mit Compose. Eine Datei genügt, das Programm steckt im
fertigen Image:

```bash
mkdir -p linkhub/backups && cd linkhub
curl -fLO https://raw.githubusercontent.com/steffenmai-maidigital/linkhub/main/docker-compose.yml
docker compose up -d --wait
docker compose logs app | grep -A1 "Erstes Admin"
```

Danach ist LinkHub unter <http://localhost:7280> erreichbar. Die letzte Zeile zeigt
das zufällig erzeugte Startpasswort für `admin`; es muss bei der ersten Anmeldung
geändert werden. Wer lieber ein eigenes festlegt, trägt es vor dem ersten Start als
`ADMIN_PASSWORD` in die `docker-compose.yml` ein. Dort stehen auch Port und Adresse.

**Update:** `docker compose pull && docker compose up -d`. GitHub baut das Image jeden
Montag mit aktuellen Patches neu, deshalb lohnt es sich auch ohne neue Versionsnummer.
Mehr in der Anleitung [Betrieb](installation/betrieb.md).

**Bisher selbst gebaut?** Bis Version 26112001 war das der übliche Weg. Die Daten bleiben beim
[Umstieg auf das fertige Image](installation/betrieb.md#umstieg-von-einer-selbst-gebauten-installation)
erhalten.

**Nur ausprobieren:** Dieser Befehl startet eine Demo auf dem eigenen Rechner. Beim
Beenden mit **Strg+C** gehen ihre Daten verloren.

```bash
docker run --rm -p 127.0.0.1:7280:80 -e DEMO_MODE=true ghcr.io/steffenmai-maidigital/linkhub:latest
```

Das Portal ist ohne Anmeldung offen. Zum Pflegen oben rechts als `admin` / `admin` oder
`manager` / `manager` anmelden. Mit Compose geht es genauso: `DEMO_MODE: "true"` in der
`docker-compose.yml`.

### Normalbetrieb

1. `DEMO_MODE` bleibt auf `"false"` (Auslieferungszustand). Eine `.env` ist
   nicht nötig. Beim ersten Start legt LinkHub den Administrator `admin` als eigenes
   Konto an; das Startpasswort steht im Container-Protokoll
   (`docker compose logs app`) oder wird vorher als `ADMIN_PASSWORD` gesetzt.
   Ein Startpasswort aus dem Protokoll muss bei der ersten Anmeldung unter
   **Mein Konto** geändert werden; bis dahin ist nur diese Seite erreichbar.
   Lief die Datenbank vorher im Demo-Modus, gelten `admin/admin` und
   `manager/manager` danach nicht mehr: `admin` bekommt ein neues
   Startpasswort (Protokoll bzw. `ADMIN_PASSWORD`), `manager` wird gesperrt.
2. Als `admin` anmelden → **Mein Konto**: eigenes Passwort vergeben. Unter
   **Benutzer** weitere Konten anlegen (auch sie ändern ihr Startpasswort bei
   der ersten Anmeldung) — oder unter **Einstellungen → 2 · Anmeldung** das
   Verzeichnis eintragen, speichern und „Verbindung testen“; die Rollen
   kommen dann aus den Gruppen unter **Einstellungen → 3**.
3. **Einstellungen**: Firma und Erscheinungsbild, Backup, Impressum und
   Datenschutz.
4. **Struktur** (Bereiche, Abteilungen, Kategorien) anlegen, dann die
   **Applikationen**.

Niemand ausgesperrt: `docker exec linkhub php artisan linkhub:admin-password`
legt jederzeit ein eigenes Admin-Konto an oder setzt dessen Passwort neu (ein
Startpasswort, das bei der Anmeldung geändert wird). Ist das Handy mit der
Authenticator-App weg, setzt `--disable-2fa` zusätzlich die
Zwei-Faktor-Anmeldung dieses Kontos zurück.

Den Schlüssel `APP_KEY` erzeugt LinkHub beim ersten Start selbst und legt ihn
unter `/data/.app_key` ab. Schritt für Schritt: [installation/docker.md](installation/docker.md).

Hinter einem Reverse Proxy `APP_URL` auf die öffentliche Adresse setzen
(siehe [installation/reverse-proxy.md](installation/reverse-proxy.md)).

### Einstellungen (Umgebungsvariablen)

| Variable | Standard | Bedeutung |
|---|---|---|
| `DEMO_MODE` | false | `true` = Demo-Konten und Beispieldaten, kein Verzeichnis; nur zum Ausprobieren |
| `ADMIN_USERNAME` / `ADMIN_PASSWORD` | admin / *(leer = zufällig, steht im Protokoll)* | erster Administrator als eigenes Konto, nur beim allerersten Start |
| `TEST_MODE` | false | kennzeichnet die Instanz als „TESTSYSTEM“ |
| `APP_NAME` | LinkHub | Name der Anwendung (der Firmenname aus den Einstellungen ersetzt ihn im Header) |
| `APP_URL` | http://localhost:7280 | öffentliche Adresse |
| `APP_KEY` | *(leer = beim ersten Start erzeugt, liegt in `/data/.app_key`)* | nur setzen, wenn ein bestimmter Schlüssel gelten soll |
| `TRUSTED_PROXIES` | interne Netze | Reverse Proxys, deren `X-Forwarded-*`-Angaben geglaubt werden; `*` = allen (nicht empfohlen) |
| `APP_TIMEZONE` | Europe/Berlin | Zeitzone für Uhrzeiten und nächtliche Aufgaben; bei beiden Diensten gleich |
| `SOURCE_URL` | *(leer)* | Link zum Quellcode in der Fußzeile; bei eigenen Änderungen auf das eigene Repo setzen (AGPL) |
| `GITHUB_URL`, `PROJECT_URL` | GitHub-Projekt, www.mai-digital.de | Links unter **Hilfe** und in der Fußzeile |
| `APP_DEBUG` | false | zeigt Fehlermeldungen im Browser — nur kurzzeitig zur Fehlersuche |
| `DB_DATABASE` | /data/linkhub.sqlite | Datenbankdatei im Volume `app-data` |
| `BACKUP_PATH` | /backups | Zielordner der Sicherungen (im Compose `./backups`) |
| `LDAP_HOST`, `LDAP_PORT`, `LDAP_SSL`, `LDAP_TLS` | — | optionale Startwerte für das Verzeichnis (sonst alles unter **Einstellungen → Anmeldung**); ein gesetzter Host schaltet die Verzeichnis-Anmeldung ein |
| `LDAP_BASE_DN`, `LDAP_USERNAME`, `LDAP_PASSWORD` | — | Suchbasis und Servicekonto (Startwerte) |
| `LDAP_ENABLED`, `LDAP_USER_ATTRIBUTE`, `LDAP_USER_FILTER`, `LDAP_BIND_TEMPLATE`, `LDAP_VERIFY_CERT`, `LDAP_TIMEOUT` | — | weitere Startwerte, siehe `.env.example` |
| `AD_GROUP_ADMINS`, `AD_GROUP_MANAGERS` | LinkHub-Admins, LinkHub-Manager | Startwerte für die Rollen (danach in den Einstellungen) |
| `FRESH_DB` | 0 | `1` löscht beim Start die Datenbank. Danach sofort wieder auf `0` stellen |

### Daten und Sicherung

- `app-data` (Volume): Datenbank `linkhub.sqlite`, Schlüssel `.app_key` und die
  Sicherungen vor jedem Update unter `/data/backups/` (die 10 neuesten bleiben)
- `app-storage` (Volume): Sitzungen, Protokolle, Zwischenspeicher
- `app-uploads` (Volume): Firmenlogo
- `./backups` (Ordner, vorher anlegen): nächtliche Sicherungen als ZIP mit
  Prüfsumme, manuelle Sicherungen unter `./backups/manual`

Jede Sicherung enthält neben der Datenbank den App-Schlüssel
(`database/.app_key`). Ohne ihn wären das Passwort des Servicekontos und die
Zwei-Faktor-Geheimnisse nach einer Wiederherstellung auf neuer Hardware nicht
lesbar. Wer eine Sicherung hat, kann diese Angaben also entschlüsseln: Den
Ordner `backups` und seine Kopien dürfen nur Administratoren lesen. LinkHub
legt die ZIP-Dateien deshalb ohne Leserecht für andere an (`0640`). Einen
Download im Browser gibt es nicht.

Wiederherstellen und Umziehen: siehe [installation/betrieb.md](installation/betrieb.md).

### Testsystem

`docker-compose.test.yml` startet eine vollständig getrennte zweite Instanz
auf Port 7281 (eigene Volumes, eigener Ordner `backups-test`) mit unübersehbarem
TESTSYSTEM-Banner. Der Backup-Ordner der
Produktion ist dort nur lesend eingebunden; unter **Einstellungen →
Testsystem** lässt sich der letzte Produktionsstand per Klick einspielen.
Danach gelten die Konten der Produktion ohne Zwei-Faktor, der Demo-Modus endet
(Einzelheiten: [installation/betrieb.md](installation/betrieb.md#testsystem)).

### Editionen und Lizenz

| Edition | Was |
|---|---|
| **Community Edition** | die Open-Source-Fassung. Vollständig, ohne Einschränkungen und ohne Ablaufdatum. |
| **Supported Edition** | dieselbe Software mit einer gepflegten Support-Lizenz (Standard oder Enterprise). |

Die Lizenz ist **rein informativ und hat keine funktionalen Auswirkungen**.
Admins tragen sie unter **Einstellungen → Lizenz** ein (Lizenznehmer und
20-stelliger Schlüssel), angezeigt wird sie unter **Hilfe**.

| Stellen | Bedeutung | Beispiel |
|---|---|---|
| 1 | `1` = Standard-Lizenz, `2` = Enterprise-Lizenz | `1` |
| 2–9 | Kundennummer (8 Zeichen, Buchstaben und Zahlen) | `MUSTER01` |
| 10–15 | Support-Ende als `JJMMTT` | `270731` |
| 16–20 | Lizenzanzahl (5 Ziffern, `99999` = unlimitiert) | `00500` |

## Versionen und Docker-Images

Versionsnummern folgen dem Schema **JJMMTTNN**: Datum plus laufende Nummer
des Tages. `26101701` ist die erste Version am 17.10.2026. Ältere Stände
trugen Nummern nach MAJOR.MINOR.PATCH (bis 2.1.3, siehe [CHANGELOG](CHANGELOG.md)).

Das Image gibt es für Intel/AMD und ARM:

| Name | Inhalt |
|---|---|
| `ghcr.io/steffenmai-maidigital/linkhub:latest` | die neueste Version |
| `ghcr.io/steffenmai-maidigital/linkhub:<version>` | eine bestimmte Version, z. B. `:26112001` |

GitHub baut die neueste Version jeden Montag neu, damit aktuelle Patches für PHP,
Debian und die PHP-Pakete hineinkommen. Am Programm ändert der Neubau nichts. Wie
man eine Version festhält oder zurückgeht, steht unter
[Betrieb](installation/betrieb.md#versionen), wie man ein Image prüft, in der
[SECURITY.md](SECURITY.md#image-prüfen). Was sich in jeder Version ändert, steht im
[CHANGELOG](CHANGELOG.md).

## Entwicklung

```bash
docker build --pull -t linkhub:dev .
docker run --rm -p 7280:80 -e DEMO_MODE=true -e APP_DEBUG=true linkhub:dev
```

Ohne Docker:

```bash
composer install
cp .env.example .env
php artisan key:generate
touch database/data/linkhub.sqlite
DB_DATABASE=$PWD/database/data/linkhub.sqlite DEMO_MODE=true php artisan migrate --seed
DB_DATABASE=$PWD/database/data/linkhub.sqlite DEMO_MODE=true php artisan serve
```

Aufbau:

```
app/Models            Application, Area, Department, Category, Setting, User, ActivityLog
app/Support           Directory (AD/LDAP, Rollen aus Gruppen bei jedem Login), Mfa, LegalPages, ProductInfo, ErrorPage
app/Services          BackupService, LicenseService
app/Http/Controllers  Portal, Applikationen, Struktur, Einstellungen, Backup, Testsystem, Docs, Support, Anmeldung
resources/views       Blade-Oberfläche, eine Stylesheet-Datei unter public/css/app.css
lang/en.json          englische Übersetzung (deutsche Texte sind die Schlüssel)
docs/                 Handbücher (auch in der Anwendung unter „Hilfe“)
installation/         Anleitungen: Docker, Synology, Reverse Proxy, Betrieb (en/ = englisch)
```

Ohne Build-Schritt: kein Node und kein npm.

### Übersetzen

Alle Oberflächentexte sind auf Deutsch geschrieben und dienen als Schlüssel.
Die englischen Texte stehen in `lang/en.json`. Neue Texte bitte gleich in
`lang/en.json` ergänzen und Platzhalter wie `:name` übernehmen; vor jeder
Version prüfen die Betreuer, ob alles übersetzt ist. Fehlende Texte erscheinen auf Deutsch.

## Mitmachen

Siehe [CONTRIBUTING.md](CONTRIBUTING.md). Sicherheitslücken bitte nicht
öffentlich melden, siehe [SECURITY.md](SECURITY.md).

## Lizenz

[GNU Affero General Public License v3.0](LICENSE) (AGPL-3.0-or-later).

LinkHub darf frei genutzt, verändert und weitergegeben werden. Wer eine
**veränderte** Fassung als Webdienst für andere betreibt, muss deren Nutzern den
Quellcode dieser Fassung anbieten.

**Fremde Bestandteile** stehen mit ihren Lizenzen in
[THIRD-PARTY-NOTICES.md](THIRD-PARTY-NOTICES.md), darunter die Schrift
[Inter](https://github.com/rsms/inter) © The Inter Project Authors,
[SIL OFL 1.1](https://openfontlicense.org).

© 2026 Steffen Mai
