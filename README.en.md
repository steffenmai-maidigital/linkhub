<img src="public/img/linkhub.svg" alt="" width="72" height="72">

# LinkHub – Community Edition

[Deutsch](README.md) · **English**

[![Latest version](https://img.shields.io/github/v/release/steffenmai-maidigital/linkhub?label=version&color=2b6cb0)](https://github.com/steffenmai-maidigital/linkhub/releases/latest)
[![Licence: AGPL-3.0-or-later](https://img.shields.io/badge/licence-AGPL--3.0--or--later-2b6cb0)](LICENSE)
[![Docker: amd64, arm64](https://img.shields.io/badge/Docker-amd64%20%C2%B7%20arm64-2b6cb0)](https://github.com/steffenmai-maidigital/linkhub/pkgs/container/linkhub)

**One maintained start page for all web applications in a company.**

- **For staff:** one page with every application, a short description and a link to its manual. Search and filter by
  area and department, no sign-in needed.
- **For editors:** managers edit entries in the browser. Every change is recorded in an audit log with a SHA-256 hash
  chain.
- **For IT:** one Docker image with SQLite, nightly backups and an optional separate test system. Sign in with local
  accounts, and with Active Directory or LDAP if you like. The interface is in English and German.

![The LinkHub portal: applications as tiles, grouped by category, with search and filters above](docs/images/linkhub-portal-en.webp)

More pictures: [www.mai-digital.de/linkhub.html](https://www.mai-digital.de/linkhub.html)

## Try it in two minutes

You need Docker. The command downloads the ready-made image (just over 200 MB) and starts it with twelve sample
applications:

```bash
docker run --rm --name linkhub-demo -p 127.0.0.1:7280:80 -e DEMO_MODE=true ghcr.io/steffenmai-maidigital/linkhub:latest
```

Then open <http://localhost:7280>. To edit, sign in at the top right as `manager` / `manager` or `admin` / `admin`.
`Ctrl + C` stops the demo and deletes its data.

To run it permanently, see [Quick start](#quick-start). All guides: [Guides](#guides).

## Good to know

- Anyone who can reach the portal sees all entries. Areas and departments are filters, not access control; do not
  list confidential addresses.
- LinkHub does not sign anyone in to the linked applications (no single sign-on).
- There is no hosted service; LinkHub runs in your own network.
- Fixes are provided for the latest version. GitHub can notify you by e-mail: **Watch → Custom → Releases**.

## Why?

Bookmark lists on the intranet go stale and new colleagues don't know where to
find which application. LinkHub turns them into a maintained portal:

- **Portal without login**, read-only — it only shows maintained links and
  descriptions, no personal data.
- **Maintained with an own account or a Windows account**: administrators create
  accounts in the interface; a directory (Active Directory, Samba AD, OpenLDAP,
  Univention) can be connected as well — roles then come from the groups on every
  login.
- **Traceable**: every change in the audit log with a SHA-256 hash chain.
- **Backed up**: nightly backup with checksums, plus a test system that can
  take over the production state with one click.

## Features

| Area | What it does |
|---|---|
| Portal | tiles with a coloured monogram and short description, one click opens the application, the book symbol its manual; search at the very top, Enter opens the first hit; light and dark; printable as a notice |
| Filters | areas as tabs, below them the departments of the area; "All" shows the whole catalogue |
| Visibility | applications belong to areas and/or departments; without assignment only under "All" |
| Categories | sections on the start page (e.g. "Communication"); without category under "More" |
| Maintenance | applications via form; areas, departments and categories with inline editing |
| Languages | UI German/English with a switcher; optional English names and descriptions for all content |
| Branding | company name (replaces "LinkHub" in the header), logo, header, accent and footer colour, footer text; text and links stay readable on any chosen colour, light and dark |
| Imprint and privacy | can be switched on individually, as your own text or a link to the company website; reachable without login, with a template for the privacy notice |
| Audit | every create, change and delete plus logins and logouts (spatie/activitylog) with hash chain and verify button |
| Backup | nightly at 01:30, retention configurable (at least 4 days); "Back up now" with checksum file, never deleted automatically; every backup holds the database, logo and app key and stays on the server (no download in the browser) |
| Test system | second, separate instance (port 7281) with TESTSYSTEM banner and restore of the latest production state |
| Help | version, licence, manuals and changelog right in the app (footer → **Help**) |
| Sign-in | own accounts (menu **Users**) always, initial passwords must be changed at the first sign-in, a password change ends the other sessions; directory optional with “Test connection”; groups as DN or name (a name becomes the DN when saving), nested AD groups; emergency access via `php artisan linkhub:admin-password` (with `--disable-2fa` also without the second factor) |
| Two-factor | TOTP with authenticator app; per group mandatory, optional or off, directory groups with mandatory, exception per user; recovery codes; reset by administrators |
| Operations | Docker, SQLite (WAL), safe updates with downgrade protection, demo mode without a directory |
| Security | security headers (CSP, HSTS), password-guessing brake per address and per user name, proxy headers only trusted from internal networks |

## Roles

| Role | May |
|---|---|
| **Visitor** | view, search and filter the portal — without login |
| **User without maintenance rights** | signed in: additionally help and own account (password, two-factor) |
| **Manager** | maintain applications, areas, departments and categories |
| **Administrator** | additionally users, settings, audit log, backup and test system |

Managers and administrators are either **own accounts** (menu **Users**,
permissions ticked) or **directory accounts**: then one group each determines
the role (**Settings → 3 · Roles from groups**, initial values from
`AD_GROUP_MANAGERS` and `AD_GROUP_ADMINS`). The sync runs on every login; with
Active Directory nested groups are resolved as well. Directory accounts are
created automatically on first login.

## Guides

- [Installing with Docker](installation/en/docker.md) — Linux server, mini PC, Docker Desktop, reverse proxy
- [Installing on Synology (Container Manager)](installation/en/synology.md)
- [Operations](installation/en/operations.md) — updates, backups, restore, test system
- Manuals (German): [users](docs/USER-GUIDE.md) · [administrators](docs/ADMIN-GUIDE.md) · [architecture](docs/ARCHITECTURE.md) · [security](docs/SECURITY.md)

## Quick start

You need Docker with Compose. One file is enough; the program is in the ready-made
image:

```bash
mkdir -p linkhub/backups && cd linkhub
curl -fLO https://raw.githubusercontent.com/steffenmai-maidigital/linkhub/main/docker-compose.yml
docker compose up -d --wait
docker compose logs app | grep -A1 "Erstes Admin"
```

LinkHub is then available at <http://localhost:7280>. The last line shows the randomly
generated initial password for `admin` (the container log is in German); it must be
changed at the first sign-in. To choose your own, enter it as `ADMIN_PASSWORD` in
`docker-compose.yml` before the first start. Port and address are set there too.

**Update:** `docker compose pull && docker compose up -d`. GitHub rebuilds the image every
Monday with current patches, so updating is worthwhile even without a new version number.
More in the guide [Operations](installation/en/operations.md).

**Built it yourself so far?** Up to version 26112001 that was the usual way. Your data is
kept when you
[switch to the ready-made image](installation/en/operations.md#switching-from-a-self-built-installation).

**Just trying it out:** this command starts a demo on your own machine. Its data is lost
when you stop it with **Ctrl+C**.

```bash
docker run --rm -p 127.0.0.1:7280:80 -e DEMO_MODE=true ghcr.io/steffenmai-maidigital/linkhub:latest
```

The portal is open without signing in. To edit, sign in at the top right as `admin` /
`admin` or `manager` / `manager`. With Compose it works the same way: `DEMO_MODE: "true"`
in `docker-compose.yml`.

### Production

1. `DEMO_MODE` stays `"false"` (the default). No `.env` is needed. On
   the first start LinkHub creates the administrator `admin` as an own
   account; the initial password is printed in the container log
   (`docker compose logs app`) or set beforehand as `ADMIN_PASSWORD`.
   An initial password from the log must be changed under **My account** at
   the first sign-in; until then only that page is available.
   If the database ran in demo mode before, `admin/admin` and
   `manager/manager` stop working: `admin` gets a new initial password (log
   or `ADMIN_PASSWORD`), `manager` is locked.
2. Sign in as `admin` → **My account**: set your own password. Create further
   accounts under **Users** (they change their initial password at the first
   sign-in too) — or enter the directory under **Settings → 2 · Sign-in**, save
   and “Test connection”; roles then come from the groups under
   **Settings → 3**.
3. **Settings**: company and appearance, backup, imprint and privacy.
4. Create the **structure** (areas, departments, categories), then the
   **applications**.

Nobody gets locked out: `docker exec linkhub php artisan linkhub:admin-password`
creates an own admin account or resets its password at any time (an initial
password that is changed at sign-in). If the phone with the authenticator app
is gone, `--disable-2fa` also resets that account's two-factor sign-in.

LinkHub generates the `APP_KEY` itself on the first start and stores it in
`/data/.app_key`. Step by step: [installation/en/docker.md](installation/en/docker.md).

Behind a reverse proxy set `APP_URL` to the public address (see
[installation/en/reverse-proxy.md](installation/en/reverse-proxy.md)).

### Settings (environment variables)

| Variable | Default | Meaning |
|---|---|---|
| `DEMO_MODE` | false | `true` = demo accounts and sample data, no directory; for trying it out only |
| `ADMIN_USERNAME` / `ADMIN_PASSWORD` | admin / *(empty = random, printed in the log)* | first administrator as own account, only on the very first start |
| `TEST_MODE` | false | marks the instance as "TESTSYSTEM" |
| `APP_NAME` | LinkHub | application name (the company name from the settings replaces it in the header) |
| `APP_URL` | http://localhost:7280 | public address |
| `APP_KEY` | *(empty = generated on first start, stored in `/data/.app_key`)* | only set it if a specific key is required |
| `TRUSTED_PROXIES` | internal networks | reverse proxies whose `X-Forwarded-*` headers are trusted; `*` = all (not recommended) |
| `APP_TIMEZONE` | Europe/Berlin | time zone for times and nightly tasks; the same for both services |
| `SOURCE_URL` | *(empty)* | link to the source code in the footer; point it to your own repo if you change the code (AGPL) |
| `GITHUB_URL`, `PROJECT_URL` | GitHub project, www.mai-digital.de | links under **Help** and in the footer |
| `APP_DEBUG` | false | shows error details in the browser — only briefly for troubleshooting |
| `DB_DATABASE` | /data/linkhub.sqlite | database file in the `app-data` volume |
| `BACKUP_PATH` | /backups | backup target (`./backups` in Compose) |
| `LDAP_HOST`, `LDAP_PORT`, `LDAP_SSL`, `LDAP_TLS` | — | optional initial values for the directory (otherwise everything under **Settings → Sign-in**); a set host enables directory sign-in |
| `LDAP_BASE_DN`, `LDAP_USERNAME`, `LDAP_PASSWORD` | — | search base and service account (initial values) |
| `LDAP_ENABLED`, `LDAP_USER_ATTRIBUTE`, `LDAP_USER_FILTER`, `LDAP_BIND_TEMPLATE`, `LDAP_VERIFY_CERT`, `LDAP_TIMEOUT` | — | further initial values, see `.env.example` |
| `AD_GROUP_ADMINS`, `AD_GROUP_MANAGERS` | LinkHub-Admins, LinkHub-Manager | initial role groups (afterwards in the settings) |
| `FRESH_DB` | 0 | `1` deletes the database at start. Set it back to `0` right away |

### Data and backups

- `app-data` (volume): database `linkhub.sqlite`, key `.app_key` and the
  backups taken before every update under `/data/backups/` (the 10 newest are kept)
- `app-storage` (volume): sessions, logs, cache
- `app-uploads` (volume): company logo
- `./backups` (folder, create it first): nightly backups as ZIP with checksum,
  manual backups under `./backups/manual`

Every backup contains the app key (`database/.app_key`) next to the database.
Without it the service account password and the two-factor secrets could not
be read after a restore on new hardware. Whoever has a backup can therefore
decrypt them: only administrators may read the `backups` folder and its
copies. LinkHub creates the ZIP files without read access for others (`0640`).
There is no download in the browser.

Restore and moving: see [installation/en/operations.md](installation/en/operations.md).

### Test system

`docker-compose.test.yml` starts a completely separate second instance on
port 7281 (own volumes, own `backups-test` folder) with an unmistakable TESTSYSTEM banner. The production backup folder is
mounted read-only there; under **Settings → Test system** the latest
production state can be restored with one click. Afterwards the production
accounts apply without two-factor, and demo mode ends (details:
[installation/en/operations.md](installation/en/operations.md#test-system)).

### Editions and licence

| Edition | What |
|---|---|
| **Community Edition** | the open-source version. Complete, without restrictions and without expiry. |
| **Supported Edition** | the same software with a maintained support licence (Standard or Enterprise). |

The licence is **purely informational and has no functional effect**. Admins
enter it under **Settings → Licence** (licensee and a 20-character key); it is
shown under **Help**.

| Position | Meaning | Example |
|---|---|---|
| 1 | `1` = Standard, `2` = Enterprise | `1` |
| 2–9 | customer number (8 letters/digits) | `MUSTER01` |
| 10–15 | end of support as `YYMMDD` | `270731` |
| 16–20 | licence count (5 digits, `99999` = unlimited) | `00500` |

## Versions and Docker images

Version numbers follow the scheme **YYMMDDNN**: date plus a running number for that
day. `26101701` is the first version on 17 October 2026. Older states
used MAJOR.MINOR.PATCH numbers (up to 2.1.3, see [CHANGELOG](CHANGELOG.md), in German).

The image is available for Intel/AMD and ARM:

| Name | Content |
|---|---|
| `ghcr.io/steffenmai-maidigital/linkhub:latest` | the newest version |
| `ghcr.io/steffenmai-maidigital/linkhub:<version>` | a specific version, e.g. `:26112001` |

GitHub rebuilds the newest version every Monday so that it contains the current patches
for PHP, Debian and the PHP packages. The rebuild does not change the program. How to pin
a version or go back is explained under
[Operations](installation/en/operations.md#versions), how to check an image in
[SECURITY.md](SECURITY.md#checking-the-image). What changes in each version is listed in
the [CHANGELOG](CHANGELOG.md) (in German).

## Development

```bash
docker build --pull -t linkhub:dev .
docker run --rm -p 7280:80 -e DEMO_MODE=true -e APP_DEBUG=true linkhub:dev
```

Without Docker:

```bash
composer install
cp .env.example .env
php artisan key:generate
touch database/data/linkhub.sqlite
DB_DATABASE=$PWD/database/data/linkhub.sqlite DEMO_MODE=true php artisan migrate --seed
DB_DATABASE=$PWD/database/data/linkhub.sqlite DEMO_MODE=true php artisan serve
```

Layout:

```
app/Models            Application, Area, Department, Category, Setting, User, ActivityLog
app/Support           Directory (AD/LDAP, roles from groups on every login), Mfa, LegalPages, ProductInfo, ErrorPage
app/Services          BackupService, LicenseService
app/Http/Controllers  portal, applications, structure, settings, backup, test system, docs, support, login
resources/views       Blade UI, a single stylesheet in public/css/app.css
lang/en.json          English translation (German strings are the keys)
docs/                 manuals (also shown in the app under "Help")
installation/         guides: Docker, Synology, reverse proxy, operations (en/ = English)
```

No build step: no Node and no npm.

### Translating

All UI strings are written in German and serve as keys. The English strings
live in `lang/en.json`. Please add new strings to
`lang/en.json` right away and keep placeholders such as `:name`; before each
version the maintainers check that everything is translated.
Missing strings fall back to German.

## Contributing

See [CONTRIBUTING.md](CONTRIBUTING.md). Please do not report security issues
publicly, see [SECURITY.md](SECURITY.md).

## Licence

[GNU Affero General Public License v3.0](LICENSE) (AGPL-3.0-or-later).

You may use, modify and share LinkHub freely. If you run a **modified**
version as a web service for others, you must offer its users the source code
of that version.

**Third-party components** and their licences are listed in
[THIRD-PARTY-NOTICES.md](THIRD-PARTY-NOTICES.md), among them the typeface
[Inter](https://github.com/rsms/inter) © The Inter Project Authors,
[SIL OFL 1.1](https://openfontlicense.org).

© 2026 Steffen Mai
