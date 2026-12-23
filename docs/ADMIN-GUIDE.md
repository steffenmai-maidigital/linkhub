# Administrations-Handbuch — LinkHub

> Für Administratoren. Wird bei jedem Release mitgepflegt.

## Installation (Docker)
Ausführlich: `installation/docker.md`; Beispiel für eine Container-Oberfläche auf einem NAS: `installation/synology.md`.

1. Quellcode auf den Docker-Host holen (`git clone` oder ZIP von
   GitHub) und im Projektordner den Unterordner `backups/` anlegen
   (manche Container-Oberflächen legen Bind-Mount-Ordner nicht selbst an).
2. `docker-compose.yml` ansehen: `DEMO_MODE` steht auf `"false"`, der Port ist 7280.
   Den `APP_KEY` erzeugt LinkHub beim ersten Start selbst (`/data/.app_key`).
   Der erste Administrator `admin` entsteht als eigenes Konto; sein
   Startpasswort steht im Container-Protokoll (oder vorher `ADMIN_PASSWORD`
   setzen). Ein Startpasswort aus dem Protokoll muss bei der ersten
   Anmeldung unter **Mein Konto** geändert werden. Ein Verzeichnis ist optional und wird danach in der Oberfläche
   eingerichtet (**Einstellungen → 2 · Anmeldung**).
3. Starten: `docker compose up -d` – oder in einer Container-Oberfläche
   als Projekt erstellen. Beim ersten Start werden
   Datenbank, Migrationen und (im Demo-Modus) Beispieldaten automatisch
   eingerichtet.

Es laufen zwei Container: `app` (Weboberfläche) und `scheduler`
(nächtliches Backup).

## Update
`docker compose pull && docker compose up -d`; in DSM das Image löschen und das
Projekt neu erstellen (Schritte in `installation/synology.md`). Migrationen
laufen bei jedem Start automatisch (`migrate --force`); kompilierte
Templates werden beim Start verworfen, damit Updates sofort greifen.
Ob der neue Stand läuft, zeigt die Login-Seite (Version + Build) — Datenbanken
älterer Versionen werden dadurch hochmigriert, die Daten in den Volumes
bleiben erhalten. `CHANGELOG.md` listet alle Änderungen. Notfall-Reset:
`FRESH_DB: "1"` setzen (löscht die Datenbank!), danach wieder entfernen.
Der Wechsel von 2.0.0 auf 2.1.x wird automatisch migriert (Settings und
EN-Felder); nur das Firmenlogo muss danach einmalig neu hochgeladen
werden. Ausnahme: der Wechsel von 1.0.0 erfordert den Reset (neues
Schema, siehe Changelog).

## Benutzer, Rollen & Verzeichnis
- **Eigene Konten** (Menü **Verwaltung → Benutzer**): anlegen, Rechte per Haken
  (Manager, Administrator), Passwort zurücksetzen (Startpasswort wird einmal
  angezeigt), sperren, löschen. Das eigene Konto und der letzte Administrator
  sind geschützt. Ein gesperrtes Konto verliert eine laufende Sitzung beim
  nächsten Seitenaufruf.
- **Startpasswort:** Jedes Passwort, das ein Administrator vergibt (beim
  Anlegen, über „Passwort zurücksetzen“ oder im Bearbeiten-Formular), muss die
  Person bei der nächsten Anmeldung unter **Mein Konto** ändern; bis dahin
  erreicht sie nur diese Seite und das Abmelden. Die Liste zeigt solche Konten
  mit dem Abzeichen „Startpasswort“. Das eigene Passwort ändern Administratoren
  unter **Mein Konto** (oder im Bearbeiten-Formular des eigenen Kontos, dann
  ohne Pflicht zum Ändern). Nicht für Verzeichniskonten, nicht im Demo-Modus.
- **Sitzungen:** Ein neues Passwort beendet alle anderen Sitzungen des Kontos
  beim nächsten Seitenaufruf; die Anmeldeseite sagt dann, warum. Beim eigenen
  Wechsel bleibt die laufende Sitzung.
  Mit einem Verzeichniskonto endet die Anmeldung spätestens nach 10 Stunden.
  Soll ein im Verzeichnis gesperrtes Konto sofort draußen sein, das Konto auch
  hier sperren.
- **Verzeichnis** (**Einstellungen → 2 · Anmeldung**): Active Directory,
  Samba AD, OpenLDAP oder Univention — Server, Port, LDAPS/STARTTLS,
  Suchbasis, Servicekonto (Passwort verschlüsselt gespeichert), Attribut
  (`sAMAccountName` bzw. `uid`), Filter; Knopf **„Verbindung testen“**.
  Komponente `App\Support\Directory` (PHP-Erweiterung `ldap`).
- **Zwei-Faktor** (**Einstellungen → 2**, unterer Teil): je Gruppe Pflicht,
  wählbar oder aus (Administratoren, Manager, alle übrigen), Verzeichnisgruppen
  mit Pflicht; Einrichtung unter **Mein Konto** mit QR-Code und
  Wiederherstellungscodes; Ausnahme je Benutzer und Zurücksetzen unter
  **Benutzer → Bearbeiten**.
- **Rollen aus Gruppen** (**Einstellungen → 3**): Admin-Gruppe
  (`ad_group_admins`) und Manager-Gruppe (`ad_group_managers`), als DN oder
  Name. Ein Name wird beim Speichern zum vollständigen DN; gibt es ihn in
  mehreren OUs, erscheint am Feld ein Fehler, und nichts wird gespeichert —
  dann den DN eintragen. Dasselbe gilt für die Verzeichnisgruppen mit
  Zwei-Faktor-Pflicht. Ist das Verzeichnis nicht erreichbar oder kennt den
  Namen nicht, bleibt die Eingabe, wie sie ist. Bei **jedem Login** werden
  die Gruppen gelesen (bei AD auch verschachtelt) und `is_admin` /
  `is_manager` gesetzt bzw. entzogen.
- **Administrator**: alles, inkl. Benutzer, Einstellungen, Audit-Log, Backup.
  **Manager**: Pflege von Applikationen und Struktur.
- Verzeichniskonten entstehen automatisch beim ersten Login und erscheinen
  unter **Benutzer** mit Herkunft „Verzeichnis“ (nur ansehen und sperren).
  Demo-Modus: `admin/admin` und `manager/manager` als eigene Konten.
- **Notzugang:** `docker exec linkhub php artisan linkhub:admin-password [name]`
  legt ein eigenes Admin-Konto an (Standard `admin`) oder setzt sein Passwort
  neu. Das ausgegebene Passwort ist ein Startpasswort, laufende Sitzungen des
  Kontos enden. `--disable-2fa` setzt zusätzlich die Zwei-Faktor-Anmeldung
  zurück (Handy verloren). Verzeichniskonten lehnt der Befehl ab.

## Pflege-Logik (Sichtbarkeit)
- Zuordnung an einen **Bereich**: sichtbar im Bereichs-Filter (und unter
  „Alle").
- Zuordnung an eine **Abteilung**: sichtbar im Abteilungs-Filter und im
  Bereichs-Filter des zugehörigen Bereichs (und unter „Alle").
- **Keine Zuordnung**: nur unter „Alle" — für unternehmensweite
  Anwendungen.

## Einstellungen (eine Seite, nummerierte Panels)
Links springt eine Liste zu den Abschnitten; **Einstellungen speichern**
bleibt am unteren Rand im Bild und speichert alle sechs auf einmal.

- **1 · Firma & Erscheinungsbild**: Firmenname (ersetzt „LinkHub" im
  Header), Logo-Upload mit Vorschau und Entfernen-Option
  (PNG/JPG/SVG/WebP bis 2 MB, liegt unter `public/uploads` im Volume
  `app-uploads`; die Schreibrechte setzt der Container bei jedem Start
  selbst), Header-, Akzent- und Footer-Farbe per Farbwähler,
  freier Footer-Text. Jede Farbe geht, auch Gelb: Schrift, Knöpfe und
  Links passen sich an, damit sie lesbar bleiben.
- **2 · Anmeldung**: Verzeichnis einschalten und einrichten (siehe oben).
- **3 · Rollen aus Gruppen des Verzeichnisses**: die beiden Gruppen.
- **4 · Lizenz**: Lizenznehmer und 20-Zeichen-Schlüssel; nur
  schema-konforme Schlüssel werden gespeichert, Auswertung auf der Seite
  „Hilfe“. Ein abgelaufener Support hat keine funktionalen
  Auswirkungen.
- **5 · Backup**: Aufbewahrungstage der automatischen Sicherungen
  (harte Untergrenze 4 Tage, nur nach oben anpassbar).
- **6 · Impressum und Datenschutz**: beide Seiten einzeln einschaltbar, als
  eigener Text oder Link auf die Firmen-Homepage; ohne Anmeldung erreichbar
  (`/imprint`, `/privacy`) und auf Anmeldeseite und Footer verlinkt.
  Für die Datenschutzhinweise gibt es eine Vorlage.
Darunter: „Verbindung testen“, „Backup jetzt erstellen" und — nur im Testsystem — die
Übernahme des Produktionsstands.

## Sprache
Die Oberfläche ist zweisprachig (Deutsch/Englisch, Umschalter im
Header). Übersetzungen der Oberfläche liegen in `lang/en.json`
(deutscher Text = Schlüssel). Inhalte (Bereiche, Abteilungen,
Kategorien, Applikationen) haben optionale EN-Felder in der Pflege;
leere EN-Felder fallen auf den deutschen Text zurück.

## Betrieb & Sicherheit
- **Backup**: nächtlich 01:30 Uhr in `backups/` mit Prüfsummen; „Jetzt
  zusätzliches Backup" → `backups/manual` (wird nie automatisch gelöscht).
  Jede Sicherung enthält Datenbank, Logo und den App-Schlüssel
  (`database/.app_key`); ohne ihn wären Servicekonto-Passwort und
  Zwei-Faktor nach einer Wiederherstellung auf neuer Hardware nicht lesbar.
  Den Ordner `backups` und seine Kopien dürfen deshalb nur Administratoren
  lesen; einen Download im Browser gibt es nicht.
  Wiederherstellung: Container stoppen, `database/linkhub.sqlite` und
  `database/.app_key` aus dem Backup-ZIP in das Datenvolume
  (`/data/linkhub.sqlite`, `/data/.app_key`) kopieren, ggf. `uploads/` nach
  `public/uploads` (Volume `app-uploads`) zurückspielen, Container starten.
  Befehle: `installation/betrieb.md`.
- **Testsystem**: `docker-compose.test.yml` als eigenes Projekt starten
  (Port 7281, Ordner `backups-test/` vorher anlegen). Unter
  Einstellungen → Testsystem lässt sich der letzte Produktionsstand
  einspielen; die Prüfsumme wird vorher verifiziert. Danach gelten die Konten
  der Produktion (neu anmelden), auch das Firmenlogo kommt mit. Den
  App-Schlüssel der Produktion übernimmt das Testsystem nicht und setzt
  deshalb zurück, was damit verschlüsselt ist: Zwei-Faktor aller Konten und
  das Passwort des Servicekontos. Ein Demo-Modus endet. Eine Sicherung aus
  einer neueren Version lehnt das Testsystem ab.
- **Audit-Log**: alle Pflege-Aktionen mit Benutzer, Zeit und Feldwerten,
  auch die Zuordnung zu Bereichen und Abteilungen, geänderte Einstellungen
  und vergebene Rechte (Passwörter nie, nur dass sie neu sind). „Hash-Kette
  prüfen" weist nachträgliche Manipulation nach. Einträge aus Versionen bis
  26112001, die im selben Augenblick entstanden, nennt die Prüfung eigens; das
  ist keine Manipulation.
- Anmeldeversuche sind auf 10 pro Minute und Adresse begrenzt; nach
  10 Fehlversuchen ist ein Konto 30 Minuten gesperrt. Ein neues Passwort durch
  den Administrator hebt die Sperre auf.
