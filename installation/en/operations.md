# Running LinkHub: updates, backups, restore, emergencies

*Deutsche Fassung: [../betrieb.md](../betrieb.md)*

Applies to Docker in general and to Synology/QNAP. On the NAS via SSH, prefix
each command with `sudo`. The examples assume the Compose project is called
`linkhub` and lives in the folder `linkhub` – the volumes are then called
`linkhub_app-data` and so on (`docker volume ls` shows the actual names).

## What is where?

| Location | Content |
|---|---|
| volume `linkhub_app-data` (`/data`) | database `linkhub.sqlite`, key `.app_key`, backups taken before every update under `backups/` |
| volume `linkhub_app-storage` | sessions, cache, logs |
| volume `linkhub_app-uploads` | company logo |
| folder `./backups` | nightly backups with database, logo and app key; `manual/` for backups created by hand |
| `docker-compose.yml` | all settings, including AD credentials |

The Compose file contains credentials. Back it up, but do not keep it in a
folder that many people can read. The same applies to the `backups` folder:
every backup contains the app key.

## Update

```bash
cd linkhub
docker compose pull
docker compose up -d
docker compose logs -f app
```

`pull` downloads the newest image, `up -d` restarts both containers with it. Your
own `docker-compose.yml` stays as it is. On a Synology you can also use Container
Manager: [synology.md](synology.md#update).

Before updating, check the [CHANGELOG](../../CHANGELOG.md) (in German) under
**Geändert** (changed) for anything you need to do, e.g. a new setting.

**When there is something new:** GitHub builds the image for every new version and
also every Monday. The Monday rebuild does not change the program; it brings the
current patches for PHP, Debian and the PHP packages. So an update is worthwhile
even without a new version number, ideally once a month. The build number under
**Help** shows when the running image was built.

### Switching from a self-built installation

Up to version 26112001 every installation built the image itself. Since then
`docker-compose.yml` downloads the ready-made image. You switch once, and it takes a
few minutes. **Data, accounts and settings are kept:** they are in the volumes
`linkhub_app-data` and so on, which are named after the project folder. So stay in the
same folder.

1. **Create a backup** as described under [Backups](#backups).
2. **Keep your own Compose file:**

   ```bash
   cd linkhub
   cp docker-compose.yml docker-compose.old.yml
   ```

3. **Get the new file.** It overwrites the current one:

   ```bash
   curl -fLo docker-compose.yml https://raw.githubusercontent.com/steffenmai-maidigital/linkhub/main/docker-compose.yml
   ```

   If you installed with `git clone`, use these commands instead. Without the first
   one `git pull` stops because the file has been changed:

   ```bash
   git checkout docker-compose.yml
   git pull
   ```

4. **Transfer your values.** `diff docker-compose.old.yml docker-compose.yml` shows
   the differences. Usually these are the port, `APP_URL`, `TRUSTED_PROXIES` and
   the `LDAP_…` lines. If the old file contains an `APP_KEY`, it must come along:
   without it the service account password and two-factor secrets can no longer be read.
   Do **not** transfer `image: linkhub:latest` and `build: .`.
5. **Start:**

   ```bash
   docker compose pull
   docker compose up -d
   ```

   Docker replaces the two containers and keeps using the existing volumes.
6. **Check:** sign in and look at the version under **Help**. If LinkHub asks for a
   new initial password and is empty, the project has a different name than before:
   [empty installation after switching](#empty-installation-after-switching).
7. **Tidy up** once everything works: `docker image rm linkhub:latest` deletes the image
   you built. `docker-compose.old.yml` may contain passwords, so delete it as well.
   Only `docker-compose.yml` and `backups` are still needed in the project folder.

**In Synology Container Manager:** stop the project, rename the old
`docker-compose.yml` in File Station, upload the new one and transfer your values.
Then **Action → Clean** and **Action → Build**. The project name stays the same.

If you want to keep building it yourself, e.g. because of your own changes:
[docker.md](docker.md#building-it-yourself).

### What happens on start

On every start the app container runs `php artisan app:upgrade`:

| Step | Effect |
|---|---|
| Version check | The version stored in the database is compared with the image version. If the database is newer (**downgrade**), the container does not start – nothing is changed. |
| Backup | Before any change a copy of the database is stored in `/data/backups/` (the 10 newest are kept). |
| Migrations | New tables and columns are created. |
| Conversions | Version-specific data changes run exactly once. |
| Record | Version, build and time are then shown under **Help** and in the audit log. |

### Notes on individual updates

| From version | What to do |
|---|---|
| after 26112001 | **Ready-made image instead of your own build:** [switch](#switching-from-a-self-built-installation) once. |
| after 26101802 | If the database ran in demo mode before, the demo accounts get new passwords; the one for the administrator is in the container log. **Delete old logs:** they may contain parts of directory passwords. Command under [Troubleshooting](#troubleshooting). |

### Versions

Version numbers follow the scheme **YYMMDDNN**: date plus a running number for that
day (`26112001` = first version on 20 Nov 2026). On ghcr.io every image is available
under its number; `latest` is always the newest version.

To decide yourself when a new version arrives, enter the number instead of `latest`
for **both** services, e.g. `ghcr.io/steffenmai-maidigital/linkhub:26112001`. The Monday
patches are only available for the newest version, under `latest` and under its number.

To list the images on your machine:

```bash
docker image ls ghcr.io/steffenmai-maidigital/linkhub
```

### Going back to an older version

Because LinkHub refuses downgrades, going back also needs the database from before
the update.

1. Stop the containers: `docker compose down`
2. Find and restore the backup taken before the update. Its name contains the old
   version and the time, e.g. `backup_v26112001_…`:

   ```bash
   docker run --rm -v linkhub_app-data:/data alpine ls -1t /data/backups
   docker run --rm -v linkhub_app-data:/data alpine sh -c \
     'cp /data/backups/FILE.sqlite /data/linkhub.sqlite && rm -f /data/linkhub.sqlite-wal /data/linkhub.sqlite-shm'
   ```

3. In `docker-compose.yml` enter the old number instead of `latest` for **both**
   services, e.g. `image: ghcr.io/steffenmai-maidigital/linkhub:26112001`.
4. `docker compose up -d`. If the old image is not on your machine, Docker downloads
   it from ghcr.io.

Anything entered since the update is gone afterwards. Older versions no longer get
patches; going back is only a temporary solution.

## Backups

- **Automatic:** every night at 1:30 the `linkhub-scheduler` container
  stores a ZIP with the database and uploads, plus a SHA-256 checksum, in
  `./backups`. The administrator sets how long they are kept under **Settings → Backup** (at least 4 days).
- **Right now, in the browser:** as administrator under **Settings →
  Create backup now**. These backups are stored in `./backups/manual` and are
  never deleted automatically.
- **Keep a copy elsewhere:** regularly copy the `backups` folder and
  `docker-compose.yml` to a second device, on Synology e.g. with
  **Hyper Backup**.

Every backup contains the **app key** next to the database and logo
(`database/.app_key`, a copy of `/data/.app_key`). Without it the service
account password and the two-factor secrets cannot be read after a restore on
new hardware. Whoever has a backup can decrypt them. Therefore:

- Only administrators may read the `backups` folder and all its copies.
  LinkHub creates the ZIP files without read access for others (`0640`); use
  `sudo` to check or copy them on the host.
- Backups only exist on the server; there is no download in the browser.
- If `APP_KEY` is set in `docker-compose.yml`, there is no `/data/.app_key`.
  The backup then contains no key, and `docker-compose.yml` belongs in the
  backup as well.

To check a backup:

```bash
cd backups && sudo sha256sum -c FILE.zip.sha256
```

## Restore

At the end LinkHub runs with the state of the backup: data, logo and the key
that keeps the service account password and two-factor readable.

Replace `FILE.zip` with the name of the backup (for manual backups:
`manual/FILE.zip`).

```bash
cd linkhub
docker compose stop

sudo docker run --rm -v linkhub_app-data:/data -v linkhub_app-uploads:/uploads \
  -v "$PWD/backups:/backups:ro" alpine sh -c "
  set -e; mkdir /tmp/r && cd /tmp/r && unzip -q /backups/FILE.zip
  rm -f /data/linkhub.sqlite /data/linkhub.sqlite-wal /data/linkhub.sqlite-shm
  cp database/linkhub.sqlite /data/linkhub.sqlite
  if [ -f database/.app_key ]; then cp database/.app_key /data/.app_key && chmod 600 /data/.app_key; fi
  if [ -d uploads ]; then cp -r uploads/. /uploads/; fi
  echo restored"

docker compose start
```

LinkHub fixes the file permissions itself on start. Older backups contain no
key yet; then the existing one stays in use. If such a backup comes from
another server, the service account password and two-factor secrets cannot be
read without that server's `/data/.app_key`.

**Moving to another server:** set up LinkHub there as described in the
installation guide (same `docker-compose.yml`), start it once and then run the
restore as above. It takes the app key along. Afterwards check `APP_URL` and –
if used – the addresses in the settings.

## Test system

`docker-compose.test.yml` starts a completely separate second instance on
port **7281** – with its own volumes, its own `backups-test` folder and its
own containers. Production is not touched.

In the production folder:

```bash
curl -fLO https://raw.githubusercontent.com/steffenmai-maidigital/linkhub/main/docker-compose.test.yml
mkdir -p backups-test
docker compose -p linkhub-test -f docker-compose.test.yml up -d
```

You update it like production, with `pull` before `up -d`. If you enter a fixed
version number in production and leave `latest` in the test system, every new
version is tried out here first.

Synology: create `docker-compose.test.yml` as a separate project
`linkhub-test` in the same folder.

The test system shows a red **TESTSYSTEM** banner at the top. The production
backup folder is mounted read-only there: under **Settings → Test system** the
administrator restores the latest production state with one click; the
checksum is verified first. The database and the company logo are taken over,
the app key is not. Afterwards the test system differs like this:

| What | After the restore |
|---|---|
| Sign-in | All sessions end. The production accounts apply; a demo mode from the Compose file is switched off and stays off after a restart. |
| Two-factor | Reset for all accounts, because the secrets are encrypted with the production key. The password is enough; if two-factor is mandatory, it is set up again. |
| Service account | The password is removed. Directory accounts can only sign in again once it has been entered anew under **Settings → Sign-in**. |

If production has no own administrator account, emergency access creates one in
the test system:

```bash
docker exec linkhub-test php artisan linkhub:admin-password
```

If the backup comes from a newer version than the test system, nothing is
replaced: update the test system first. The only way back to the demo data is
`FRESH_DB: "1"` (deletes the database of the test system).

## Emergencies

### No administrator can get in

An own admin account always works, even if the directory is down:

```bash
docker exec linkhub php artisan linkhub:admin-password
```

The command creates the account `admin` or resets its password (another name:
`linkhub:admin-password name`). The password it prints is an initial password:
it must be changed under **My account** at sign-in, and running sessions of the
account end. If the phone with the authenticator app is gone, `--disable-2fa`
also resets the two-factor sign-in:

```bash
docker exec linkhub php artisan linkhub:admin-password admin --disable-2fa
```

The command refuses directory accounts; their password is managed by the
directory.

If administrators from the directory cannot get in: the administrators group
is set under **Settings → 3**, otherwise in `AD_GROUP_ADMINS`. A group name
becomes the full DN when saving; if the name exists in several OUs, LinkHub asks
for the DN. Check that the account is a member of exactly that group (with
Active Directory nested groups count too). Directory messages are in the log
(`docker compose logs -f app`).

### A user name is locked

After 10 wrong passwords a user name is locked for 30 minutes. To lift it
immediately:

```bash
docker exec linkhub php artisan cache:clear
```

For own accounts a new password under **Users** also lifts the lock.

### Page without styling or "too many redirects"

See [reverse-proxy.md](reverse-proxy.md#common-mistakes).

### Troubleshooting

- Container log: `docker compose logs -f app` (Synology: **Project → Log**)
- Laravel log: `docker exec linkhub sh -c 'tail -n 100 storage/logs/laravel-*.log'`
  (one file per day, kept for 30 days)
- For a detailed error in the browser set `APP_DEBUG: "true"` briefly, restart
  and make **sure** to set it back to `"false"`.
- Delete old logs:

  ```bash
  docker exec linkhub sh -c 'rm -f storage/logs/laravel*.log'
  ```

  This is advisable once after updating from 26101802 or older. Until then the
  beginning of a directory password could end up in the log if the directory was not
  reachable during a sign-in. Delete copies of the volume `linkhub_app-storage` as well.

### Empty installation after switching

Your data is not gone; LinkHub is just using different volumes. The project name
comes from the folder name, which used to be a different one, e.g. `linkhub-main`.
To see the old name:

```bash
docker volume ls | grep app-data
```

Start again with the part before `_app-data` as the project name:

```bash
docker compose down
docker compose -p linkhub-main up -d
```

To make this permanent, add the line `name: linkhub-main` before `services:` in
`docker-compose.yml`. After that `docker compose up -d` is enough again.

### Resetting everything

`FRESH_DB: "1"` in `docker-compose.yml` deletes the database on the next
start. Set it back to `"0"` right away – otherwise it happens on every start.

## Recurring tasks

| When | What |
|---|---|
| monthly | look into the `backups` folder (is there a new backup every night?) and under **Help** |
| before every update | **Create backup now**, read `CHANGELOG.md`, try the update in the test system first |
| quarterly | check the links in the portal: are there applications that no longer exist? |

## Useful commands

Each prefixed with `docker exec linkhub`:

| Command | Purpose |
|---|---|
| `php artisan app:upgrade` | run the version check and migrations by hand |
| `php artisan schedule:list` | show scheduled tasks and their next run |
| `php artisan cache:clear` | clear the cache (also lifts login locks) |
| `php artisan linkhub:admin-password [name] [--disable-2fa]` | emergency access: own admin account with an initial password, optionally without two-factor |
