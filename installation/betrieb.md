# LinkHub betreiben: Update, Sicherung, Wiederherstellung, Notfälle

*English version: [en/operations.md](en/operations.md)*

Gilt für Docker allgemein und für Synology/QNAP. Per SSH auf dem NAS jeweils
`sudo` voranstellen. Die Beispiele gehen davon aus, dass das Compose-Projekt
`linkhub` heißt und im Ordner `linkhub` liegt – dann heißen die Volumes
`linkhub_app-data` usw. (`docker volume ls` zeigt die tatsächlichen Namen).

## Was liegt wo?

| Ort | Inhalt |
|---|---|
| Volume `linkhub_app-data` (`/data`) | Datenbank `linkhub.sqlite`, Schlüssel `.app_key`, Sicherungen vor jedem Update unter `backups/` |
| Volume `linkhub_app-storage` | Sitzungen, Zwischenspeicher, Protokolle |
| Volume `linkhub_app-uploads` | Firmenlogo |
| Ordner `./backups` | nächtliche Sicherungen mit Datenbank, Logo und App-Schlüssel; `manual/` für Sicherungen, die von Hand angelegt wurden |
| `docker-compose.yml` | alle Einstellungen, auch Zugangsdaten für AD |

Die Compose-Datei enthält Zugangsdaten. Sie gehört in die Sicherung, aber
nicht in einen Ordner, den viele lesen können. Dasselbe gilt für den Ordner
`backups`: Jede Sicherung enthält den App-Schlüssel.

## Update

```bash
cd linkhub
docker compose pull
docker compose up -d
docker compose logs -f app
```

`pull` lädt das neueste Image, `up -d` startet beide Container damit neu. Die
eigene `docker-compose.yml` bleibt dabei unverändert. Auf der Synology geht es
auch im Container Manager: [synology.md](synology.md#update).

Vorher im [CHANGELOG](../CHANGELOG.md) nachsehen, ob unter **Geändert** etwas zu
tun ist, z. B. eine neue Einstellung.

**Wann es etwas Neues gibt:** GitHub baut das Image bei jeder neuen Version und
zusätzlich jeden Montag. Der Neubau am Montag ändert am Programm nichts, er bringt
die aktuellen Patches für PHP, Debian und die PHP-Pakete. Ein Update lohnt sich
deshalb auch ohne neue Versionsnummer, am besten einmal im Monat. Von wann das
laufende Image ist, zeigt die Build-Nummer unter **Hilfe**.

### Umstieg von einer selbst gebauten Installation

Bis Version 26112001 hat jede Installation das Image selbst gebaut. Seitdem lädt
die `docker-compose.yml` das fertige Image. Der Umstieg ist einmal nötig und
dauert wenige Minuten. **Daten, Konten und Einstellungen bleiben erhalten:** Sie
liegen in den Volumes `linkhub_app-data` usw., und deren Namen hängen am Namen des
Projektordners. Deshalb im selben Ordner bleiben.

1. **Sicherung anlegen**, wie unter [Sicherung](#sicherung) beschrieben.
2. **Eigene Compose-Datei aufheben:**

   ```bash
   cd linkhub
   cp docker-compose.yml docker-compose.alt.yml
   ```

3. **Neue Datei holen.** Sie überschreibt die bisherige:

   ```bash
   curl -fLo docker-compose.yml https://raw.githubusercontent.com/steffenmai-maidigital/linkhub/main/docker-compose.yml
   ```

   Wer mit `git clone` installiert hat, nimmt stattdessen diese Befehle. Ohne den
   ersten bricht `git pull` ab, weil die Datei geändert ist:

   ```bash
   git checkout docker-compose.yml
   git pull
   ```

4. **Eigene Werte übertragen.** Die Unterschiede zeigt
   `diff docker-compose.alt.yml docker-compose.yml`. Meist sind es Port, `APP_URL`,
   `TRUSTED_PROXIES` und die `LDAP_…`-Zeilen. Steht in der alten Datei ein
   `APP_KEY`, muss er mit: Ohne ihn sind Servicekonto-Passwort und Zwei-Faktor-Geheimnisse
   nicht mehr lesbar. **Nicht** übertragen: `image: linkhub:latest` und `build: .`.
5. **Starten:**

   ```bash
   docker compose pull
   docker compose up -d
   ```

   Docker ersetzt die beiden Container und benutzt die vorhandenen Volumes weiter.
6. **Prüfen:** anmelden und unter **Hilfe** die Version ansehen. Verlangt LinkHub
   ein neues Startpasswort und ist leer, heißt das Projekt anders als vorher:
   [leere Installation nach dem Umstieg](#leere-installation-nach-dem-umstieg).
7. **Aufräumen**, wenn alles läuft: `docker image rm linkhub:latest` löscht das selbst
   gebaute Image. `docker-compose.alt.yml` kann Passwörter enthalten, also ebenfalls
   löschen. Vom Projektordner werden nur noch `docker-compose.yml` und `backups`
   gebraucht.

**Im Container Manager der Synology:** Projekt stoppen, die alte
`docker-compose.yml` in der File Station umbenennen, die neue hochladen und die
Werte übertragen. Dann **Aktion → Bereinigen** und **Aktion → Erstellen**. Der
Projektname bleibt derselbe.

Wer beim eigenen Bau bleiben möchte, z. B. wegen eigener Änderungen:
[docker.md](docker.md#selbst-bauen).

### Was beim Start passiert

Der App-Container führt bei jedem Start `php artisan app:upgrade` aus:

| Schritt | Wirkung |
|---|---|
| Versionsabgleich | Die Version in der Datenbank wird mit der Version des Images verglichen. Ist die Datenbank neuer (**Downgrade**), startet der Container nicht – es wird nichts verändert. |
| Sicherung | Vor jeder Änderung landet eine Kopie der Datenbank in `/data/backups/` (die 10 neuesten bleiben). |
| Migrationen | Neue Tabellen und Spalten werden angelegt. |
| Umbauten | Versionsabhängige Datenumbauten laufen genau einmal. |
| Vermerk | Version, Build und Zeitpunkt stehen danach unter **Hilfe** und im Protokoll. |

### Hinweise zu einzelnen Updates

| Ab Version | Was zu tun ist |
|---|---|
| nach 26112001 | **Fertiges Image statt eigenem Bau:** einmal [umsteigen](#umstieg-von-einer-selbst-gebauten-installation). |
| nach 26101802 | Lief die Datenbank vorher im Demo-Modus, bekommen die Demo-Konten neue Passwörter; das für den Administrator steht im Container-Protokoll. **Alte Protokolle löschen:** Sie können Teile von Passwörtern aus dem Verzeichnis enthalten. Befehl unter [Fehlersuche](#fehlersuche). |

### Versionen

Versionsnummern folgen dem Schema **JJMMTTNN**: Datum plus laufende Nummer des
Tages (`26112001` = erste Version am 20.11.2026). Auf ghcr.io gibt es jedes Image
unter seiner Nummer; `latest` ist immer die neueste Version.

Wer selbst bestimmen will, wann eine neue Version kommt, trägt bei **beiden**
Diensten die Nummer statt `latest` ein, z. B. `ghcr.io/steffenmai-maidigital/linkhub:26112001`.
Die Patches vom Montag gibt es nur für die neueste Version, unter `latest` und
unter ihrer Nummer.

Welche Images auf dem Rechner liegen, zeigt:

```bash
docker image ls ghcr.io/steffenmai-maidigital/linkhub
```

### Zurück zu einer älteren Version

Weil LinkHub kein Downgrade zulässt, braucht der Rückweg auch die Datenbank von
vor dem Update.

1. Container stoppen: `docker compose down`
2. Die Sicherung von vor dem Update suchen und zurückspielen. Ihr Name nennt die
   alte Version und den Zeitpunkt, z. B. `backup_v26112001_…`:

   ```bash
   docker run --rm -v linkhub_app-data:/data alpine ls -1t /data/backups
   docker run --rm -v linkhub_app-data:/data alpine sh -c \
     'cp /data/backups/DATEI.sqlite /data/linkhub.sqlite && rm -f /data/linkhub.sqlite-wal /data/linkhub.sqlite-shm'
   ```

3. In der `docker-compose.yml` bei **beiden** Diensten statt `latest` die alte
   Nummer eintragen, z. B. `image: ghcr.io/steffenmai-maidigital/linkhub:26112001`.
4. `docker compose up -d`. Fehlt das alte Image auf dem Rechner, lädt Docker es
   von ghcr.io.

Was seit dem Update eingegeben wurde, fehlt danach. Ältere Versionen bekommen
keine Patches mehr; der Rückweg ist nur eine Zwischenlösung.

## Sicherung

- **Automatisch:** jede Nacht um 1:30 Uhr legt der Container
  `linkhub-scheduler` ein ZIP mit Datenbank und Uploads samt SHA-256-Prüfsumme
  in `./backups` ab. Wie lange sie aufbewahrt werden, stellt der Administrator unter **Einstellungen → Backup** ein (mindestens 4 Tage).
- **Sofort, im Browser:** als Administrator unter **Einstellungen → Backup jetzt erstellen**.
  Diese Sicherungen liegen in `./backups/manual` und werden nie automatisch
  gelöscht.
- **Zusätzlich auslagern:** den Ordner `backups` und die `docker-compose.yml`
  regelmäßig auf ein zweites Gerät kopieren, auf der Synology z. B. mit
  **Hyper Backup**.

Jede Sicherung enthält neben Datenbank und Logo den **App-Schlüssel**
(`database/.app_key`, eine Kopie von `/data/.app_key`). Ohne ihn sind das
Passwort des Servicekontos und die Zwei-Faktor-Geheimnisse nach einer
Wiederherstellung auf neuer Hardware nicht lesbar. Wer eine Sicherung hat,
kann diese Angaben entschlüsseln. Deshalb:

- Den Ordner `backups` und alle Kopien dürfen nur Administratoren lesen.
  LinkHub legt die ZIP-Dateien ohne Leserecht für andere an (`0640`); zum
  Prüfen oder Kopieren auf dem Host `sudo` verwenden.
- Sicherungen gibt es nur auf dem Server, nicht zum Herunterladen im Browser.
- Steht `APP_KEY` in der `docker-compose.yml`, gibt es `/data/.app_key` nicht.
  Dann enthält die Sicherung keinen Schlüssel, und die `docker-compose.yml`
  gehört mit in die Sicherung.

Eine Sicherung prüfen:

```bash
cd backups && sudo sha256sum -c DATEI.zip.sha256
```

## Wiederherstellung

Am Ende läuft LinkHub mit dem Stand der Sicherung: Daten, Logo und der
Schlüssel, mit dem Servicekonto-Passwort und Zwei-Faktor lesbar bleiben.

`DATEI.zip` durch den Namen der Sicherung ersetzen (bei Sicherungen von Hand:
`manual/DATEI.zip`).

```bash
cd linkhub
docker compose stop

sudo docker run --rm -v linkhub_app-data:/data -v linkhub_app-uploads:/uploads \
  -v "$PWD/backups:/backups:ro" alpine sh -c "
  set -e; mkdir /tmp/r && cd /tmp/r && unzip -q /backups/DATEI.zip
  rm -f /data/linkhub.sqlite /data/linkhub.sqlite-wal /data/linkhub.sqlite-shm
  cp database/linkhub.sqlite /data/linkhub.sqlite
  if [ -f database/.app_key ]; then cp database/.app_key /data/.app_key && chmod 600 /data/.app_key; fi
  if [ -d uploads ]; then cp -r uploads/. /uploads/; fi
  echo wiederhergestellt"

docker compose start
```

Die Dateirechte setzt LinkHub beim Start selbst. Ältere Sicherungen enthalten
noch keinen Schlüssel; dann gilt der vorhandene weiter. Stammt eine solche
Sicherung von einem anderen Server, sind Servicekonto-Passwort und
Zwei-Faktor-Geheimnisse ohne dessen `/data/.app_key` nicht lesbar.

**Umzug auf einen anderen Server:** Dort LinkHub wie in der
Installationsanleitung einrichten (gleiche `docker-compose.yml`), einmal
starten und dann die Wiederherstellung wie oben ausführen. Sie übernimmt den
App-Schlüssel mit. Danach `APP_URL` und – falls genutzt – die Adressen in den
Einstellungen prüfen.

## Testsystem

`docker-compose.test.yml` startet eine vollständig getrennte zweite Instanz
auf Port **7281** – mit eigenen Volumes, eigenem Ordner `backups-test` und
eigenen Containern. Die Produktion wird dabei nicht berührt.

Im Ordner der Produktion:

```bash
curl -fLO https://raw.githubusercontent.com/steffenmai-maidigital/linkhub/main/docker-compose.test.yml
mkdir -p backups-test
docker compose -p linkhub-test -f docker-compose.test.yml up -d
```

Aktualisiert wird es wie die Produktion, mit `pull` vor `up -d`. Wer in der
Produktion eine feste Versionsnummer einträgt und im Testsystem `latest` lässt,
probiert jede neue Version zuerst hier aus.

Synology: `docker-compose.test.yml` als eigenes Projekt `linkhub-test` im
selben Ordner anlegen.

Das Testsystem zeigt oben ein rotes Banner **TESTSYSTEM**. Der Sicherungsordner
der Produktion ist dort nur lesend eingebunden: Unter **Einstellungen →
Testsystem** spielt der Administrator den letzten Produktionsstand per Klick
ein; die Prüfsumme wird vorher geprüft. Übernommen werden Datenbank und
Firmenlogo, nicht der App-Schlüssel. Danach ist im Testsystem anders:

| Was | Nach dem Einspielen |
|---|---|
| Anmeldung | Alle Sitzungen enden. Es gelten die Konten der Produktion; ein Demo-Modus aus der Compose-Datei ist abgeschaltet und bleibt es auch nach einem Neustart. |
| Zwei-Faktor | Für alle Konten zurückgesetzt, weil die Geheimnisse mit dem Schlüssel der Produktion verschlüsselt sind. Es genügt das Passwort; ist Zwei-Faktor Pflicht, wird er neu eingerichtet. |
| Servicekonto | Das Passwort ist entfernt. Verzeichniskonten kommen erst wieder hinein, wenn es unter **Einstellungen → Anmeldung** neu eingetragen ist. |

Hat die Produktion kein eigenes Administrator-Konto, legt der Notzugang im
Testsystem eines an:

```bash
docker exec linkhub-test php artisan linkhub:admin-password
```

Stammt die Sicherung aus einer neueren Version als das Testsystem, wird nichts
ersetzt: erst das Testsystem aktualisieren. Zurück zu den Demo-Daten führt nur
`FRESH_DB: "1"` (löscht die Datenbank des Testsystems).

## Notfälle

### Kein Administrator kommt hinein

Ein eigenes Admin-Konto geht immer, auch wenn das Verzeichnis ausfällt:

```bash
docker exec linkhub php artisan linkhub:admin-password
```

Der Befehl legt das Konto `admin` an oder setzt sein Passwort neu (anderer
Name: `linkhub:admin-password name`). Das ausgegebene Passwort ist ein
Startpasswort: Es muss bei der Anmeldung unter **Mein Konto** geändert werden,
laufende Sitzungen des Kontos enden. Ist das Handy mit der Authenticator-App
weg, setzt `--disable-2fa` zusätzlich die Zwei-Faktor-Anmeldung zurück:

```bash
docker exec linkhub php artisan linkhub:admin-password admin --disable-2fa
```

Verzeichniskonten lehnt der Befehl ab; ihr Passwort verwaltet das Verzeichnis.

Kommen Administratoren aus dem Verzeichnis nicht hinein: Die
Administratoren-Gruppe steht unter **Einstellungen → 3**, ersatzweise in
`AD_GROUP_ADMINS`. Ein Gruppenname wird beim Speichern zum vollständigen DN;
gibt es den Namen in mehreren OUs, verlangt LinkHub den DN. Prüfen, ob das
Konto Mitglied genau dieser Gruppe ist (bei Active Directory zählen auch
verschachtelte Gruppen). Meldungen zum Verzeichnis stehen im Protokoll
(`docker compose logs -f app`).

### Ein Benutzername ist gesperrt

Nach 10 falschen Passwörtern ist ein Benutzername 30 Minuten gesperrt. Sofort
aufheben:

```bash
docker exec linkhub php artisan cache:clear
```

Bei eigenen Konten hebt auch ein neues Passwort unter **Benutzer** die Sperre auf.

### Seite ohne Gestaltung oder „Zu viele Weiterleitungen“

Siehe [reverse-proxy.md](reverse-proxy.md#häufige-fehler).

### Fehlersuche

- Container-Protokoll: `docker compose logs -f app` (Synology: **Projekt → Protokoll**)
- Laravel-Protokoll: `docker exec linkhub sh -c 'tail -n 100 storage/logs/laravel-*.log'`
  (eine Datei je Tag, 30 Tage lang)
- Für eine genaue Fehlermeldung im Browser kurz `APP_DEBUG: "true"` setzen,
  neu starten und danach **unbedingt** wieder `"false"` setzen.
- Alte Protokolle löschen:

  ```bash
  docker exec linkhub sh -c 'rm -f storage/logs/laravel*.log'
  ```

  Das ist einmal nach dem Update von 26101802 oder älter ratsam. Bis dahin konnte
  der Anfang eines Verzeichnis-Passworts im Protokoll stehen, wenn das Verzeichnis
  bei der Anmeldung nicht erreichbar war. Kopien des Volumes
  `linkhub_app-storage` ebenfalls löschen.

### Leere Installation nach dem Umstieg

Die Daten sind nicht weg, LinkHub benutzt nur andere Volumes. Der Projektname
kommt vom Ordnernamen; er war vorher ein anderer, z. B. `linkhub-main`. Den alten
Namen zeigt:

```bash
docker volume ls | grep app-data
```

Mit dem Teil vor `_app-data` als Projektnamen neu starten:

```bash
docker compose down
docker compose -p linkhub-main up -d
```

Damit das so bleibt, in der `docker-compose.yml` vor `services:` die Zeile
`name: linkhub-main` ergänzen. Danach genügt wieder `docker compose up -d`.

### Alles zurücksetzen

`FRESH_DB: "1"` in der `docker-compose.yml` löscht beim nächsten Start die
Datenbank. Danach sofort wieder auf `"0"` stellen – sonst passiert es bei
jedem Start erneut.

## Wiederkehrende Aufgaben

| Wann | Was |
|---|---|
| monatlich | Blick in den Ordner `backups` (liegt jede Nacht eine neue Sicherung?) und unter **Hilfe** |
| vor jedem Update | **Backup jetzt erstellen**, `CHANGELOG.md` lesen, Update erst im Testsystem probieren |
| vierteljährlich | Links im Portal prüfen: gibt es Anwendungen, die nicht mehr existieren? |

## Nützliche Befehle

Jeweils mit `docker exec linkhub` davor:

| Befehl | Zweck |
|---|---|
| `php artisan app:upgrade` | Versionsabgleich und Migrationen von Hand ausführen |
| `php artisan schedule:list` | geplante Aufgaben und nächste Ausführung anzeigen |
| `php artisan cache:clear` | Zwischenspeicher leeren (hebt auch Anmeldesperren auf) |
| `php artisan linkhub:admin-password [name] [--disable-2fa]` | Notzugang: eigenes Admin-Konto mit Startpasswort, optional ohne Zwei-Faktor |
