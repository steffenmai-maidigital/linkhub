# Installing LinkHub with Docker

*Deutsche Fassung: [../docker.md](../docker.md)*

This guide applies to any machine with Docker: a Linux server, a mini PC or –
for trying it out – Docker Desktop on Mac and Windows. There is a separate
guide for Synology and QNAP: [synology.md](synology.md).

LinkHub runs in two containers built from the same image:

| Container | Purpose |
|---|---|
| `linkhub` | web interface on port **7280** |
| `linkhub-scheduler` | scheduled tasks: nightly backup |

## Requirements

- Docker 24 or newer with Docker Compose (`docker compose version` shows the version)
- at least 1 GB of free RAM and 2 GB of disk space
- internet access to `ghcr.io` for the image (just over 200 MB) and its updates.
  LinkHub does not need the internet at runtime.
- for sign-in via a directory (optional): access to a domain controller (LDAP,
  preferably LDAPS)

## 1. Get the Compose file

```bash
mkdir -p linkhub/backups
cd linkhub
curl -fLO https://raw.githubusercontent.com/steffenmai-maidigital/linkhub/main/docker-compose.yml
```

You need no other files; the program is in the ready-made image. Without `curl`,
open the [file on GitHub](https://github.com/steffenmai-maidigital/linkhub/blob/main/docker-compose.yml)
and save it to the folder with **Download raw file**.

- The nightly backups end up in `backups`.
- The folder name becomes the project name, and the volumes with your data are
  named after it. So do not rename the folder later.

## 2. Start it for a trial

LinkHub ships in normal operation (`DEMO_MODE: "false"`). To try it out, set
`DEMO_MODE: "true"` in `docker-compose.yml`; LinkHub then runs in **demo
mode**: without Active Directory, with
sample data and fixed demo accounts. The portal itself can be used without logging in; logging in is only needed for maintenance.

```bash
docker compose up -d
docker compose logs -f app
```

The first start downloads the image and takes one to two minutes. It is ready when the
log shows `resuming normal operations` (leave the log with **Ctrl+C**). Then
open <http://localhost:7280> or `http://<server-ip>:7280` in the browser.

Demo accounts (log in at the top right):

| Account | Password | Role |
|---|---|---|
| `admin` | `admin` | administrator – settings, audit log, backup |
| `manager` | `manager` | manager – maintains applications and structure |

## 3. Set it up for production

### 3.1 Adjust the Compose file

All settings are in `docker-compose.yml` under the `app` service. No `.env`
file is needed; the `scheduler` takes over the values automatically.

| Setting | What to enter |
|---|---|
| `DEMO_MODE` | `"false"` |
| `APP_URL` | the address LinkHub will be reached at, e.g. `https://links.firma.de` – without a trailing slash |
| `LDAP_HOST` | name of the domain controller, e.g. `dc01.example.local` |
| `LDAP_PORT` and `LDAP_SSL` | `636` and `"true"` for LDAPS (recommended) – or `389` with `LDAP_TLS: "true"` |
| `LDAP_BASE_DN` | search base, e.g. `DC=example,DC=local` |
| `LDAP_USERNAME`, `LDAP_PASSWORD` | a service account that can only **read** the directory |
| `AD_GROUP_ADMINS` | **name** of the administrators group, e.g. `LinkHub-Admins` (not a DN) |
| `AD_GROUP_MANAGERS` | **name** of the managers group, e.g. `LinkHub-Manager` |
| Port `"7280:80"` | put another port on the left if 7280 is already in use |

The full list of settings is in the
[README](../../README.en.md#settings-environment-variables).

Nobody needs to create `APP_KEY` by hand any more: LinkHub generates it on the
first start and stores it in the data volume as `/data/.app_key`.

### 3.2 Restart

```bash
docker compose up -d
```

If you tested in demo mode before and want to start with an empty database,
set `FRESH_DB: "1"` for **one** start and change it straight back to
`FRESH_DB: "0"` – otherwise the database is wiped on every start.

If the demo data stays, `admin/admin` and `manager/manager` no longer work in
normal operation: on the first start without demo mode `admin` gets a new
initial password (in the container log, `docker compose logs app`; or the
value of `ADMIN_PASSWORD`), `manager` gets a new password and is locked. An
administrator can unlock it under **Users**.

### 3.3 Set it up in the web interface

1. Log in at the top right as `admin` with the initial password from the
   container log (or `ADMIN_PASSWORD`) and set your own password under
   **My account**. An initial password from the log must be changed; until
   then only **My account** is available. Further own accounts are created
   under **Users**; they change their initial password at the first sign-in
   too. With a
   directory, accounts are created automatically on first login; roles come
   from the groups on every login (nested groups with Active Directory).
2. Open **Settings**: company name, logo and colours, sign-in (directory,
   two-factor), roles from groups, backup retention, imprint and privacy.
3. **Structure:** create areas, departments and categories.
4. **Applications:** enter the applications with link, short description and
   optional manual link and assign them to areas or departments. Without an
   assignment an application only appears under "All".
5. Check filters and search in the portal (without logging in).

## 4. Set up HTTPS

Inside the container LinkHub only speaks HTTP. In production put a reverse proxy
with a certificate in front of it – for example nginx, Nginx Proxy Manager,
Caddy or the Synology reverse proxy. How to do this and what matters is in
[reverse-proxy.md](reverse-proxy.md).

Do not open port 7280 to the outside in your router or firewall; only the
reverse proxy should be reachable.

## 5. Checklist before going live

- [ ] `DEMO_MODE: "false"` and `APP_DEBUG: "false"`
- [ ] login with a real AD account works and the roles are correct
- [ ] LinkHub is only reachable over HTTPS, `APP_URL` starts with `https://`
- [ ] `TRUSTED_PROXIES` contains the reverse proxy's address (default: internal networks)
- [ ] after the first night there is a backup in the `backups` folder
- [ ] the `backups` folder and `docker-compose.yml` are also backed up elsewhere (e.g. to a second device)
- [ ] only administrators can read the `backups` folder and its copies (the backups contain the app key)
- [ ] imprint and privacy notice are set under **Settings**, if required

## Trying it without Compose

For a quick look one command is enough. The demo is only reachable from your own
machine; all data is lost when you stop it with **Ctrl+C**.

```bash
docker run --rm -p 127.0.0.1:7280:80 -e DEMO_MODE=true ghcr.io/steffenmai-maidigital/linkhub:latest
```

## Building it yourself

Only needed if you change the program yourself.

```bash
git clone https://github.com/steffenmai-maidigital/linkhub.git
cd linkhub
mkdir -p backups
docker compose -f docker-compose.yml -f docker-compose.build.yml up -d --build
```

The build downloads PHP, Laravel and other packages from the internet; the first
one takes 5 to 20 minutes depending on the machine. The image is then called
`linkhub:local`.

- **Offer the source code:** if you run a modified version for others, you must
  offer them its source code (AGPL). Set `SOURCE_URL` in `docker-compose.yml` to
  your own repo.
- **Update:** commit your changes, run `git pull`, then run the same command with
  `--build` again. Every new version also fetches the PHP packages afresh.
- **Patches between two versions:** the weekly rebuild only covers the ready-made
  image. For your own build, build once a month without the cache:

  ```bash
  docker compose -f docker-compose.yml -f docker-compose.build.yml build --no-cache
  docker compose -f docker-compose.yml -f docker-compose.build.yml up -d
  ```

## Common problems

| Problem | Solution |
|---|---|
| The image cannot be downloaded | Check that the machine can reach `ghcr.io` (firewall, proxy), then run `docker compose pull` again. |
| The container does not start, the log says "Downgrade abgelehnt" | The database comes from a newer version than the image. See [operations.md](operations.md#going-back-to-an-older-version). |
| "Server Error" in the browser | Set `APP_DEBUG: "true"` briefly, run `docker compose up -d`, read the error and make sure to set it back to `"false"`. |
| Page without styling (text only) | `APP_URL` does not match the address in the browser, see [reverse-proxy.md](reverse-proxy.md). |
| Sign-in via the directory fails | Click "Test connection" under **Settings → Sign-in**; the exact message is under **Help → Latest errors**. Common causes: wrong base DN, service account locked, the domain controller's certificate is not trusted. |
| "Too many failed attempts for this user name" | After 10 wrong passwords the name is locked for 30 minutes. Wait – or clear the cache: `docker exec linkhub php artisan cache:clear`. |
