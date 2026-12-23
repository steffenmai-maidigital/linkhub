# Installing LinkHub on Synology (Container Manager) and QNAP

*Deutsche Fassung: [../synology.md](../synology.md)*

> **Names:** On **Synology** the Docker interface is called **Container
> Manager** (DSM 7.2 and newer; the "Docker" package on older DSM versions).
> On **QNAP** the counterpart is **Container Station**. Both are covered here,
> QNAP further down.

## Requirements

- Synology NAS with **DSM 7.2** or newer
- the **Container Manager** package from the Package Center
- at least 2 GB of RAM in the NAS
- Intel/AMD models (e.g. the Plus series) and ARM models are supported
- access from the NAS to `ghcr.io` for the image (just over 200 MB) and its
  updates; LinkHub does not need the internet at runtime
- for sign-in via a directory (optional): network access from the NAS to the
  domain controller

## 1. Create the folder and the Compose file

1. In **File Station**, create a folder `linkhub` inside the shared folder
   `docker`, and an empty folder **`backups`** inside it. The Synology does not
   create `backups` by itself; without it the project will not start.
2. Open [docker-compose.yml on GitHub](https://github.com/steffenmai-maidigital/linkhub/blob/main/docker-compose.yml)
   and download it with **Download raw file**.
3. Upload the file to `docker/linkhub` in File Station.

You need no other files; the program is in the ready-made image.

## 2. Adjust the settings

For a trial set `DEMO_MODE: "true"`; LinkHub then starts in demo mode (it ships
with `"false"`). For
production open `docker-compose.yml` with the DSM **Text Editor** package, or
edit it later in Container Manager under **Project → YAML configuration**:

- `DEMO_MODE: "false"` (the default; set it back after a trial)
- `APP_URL: "https://links.firma.de"` (or for now `http://<NAS-IP>:7280`)
- the `LDAP_*` and `AD_GROUP_*` lines: remove the `#` at the start of the line
  and enter your own values. What goes where is explained in
  [docker.md](docker.md#31-adjust-the-compose-file).
- port `"7280:80"`: choose a free port on the left if 7280 is in use

## 3. Create the project

1. Open **Container Manager** → **Project** → **Create**.
2. **Project name:** `linkhub`
3. **Path:** select the folder `docker/linkhub`.
4. **Source:** "Use existing docker-compose.yml" (it is detected).
5. Skip the **Web portal** step – HTTPS follows in step 5.
6. **Done**. The first start downloads the image and takes a few
   minutes. **Project `linkhub` → Log** shows the progress.

It is ready when both containers **`linkhub`** and **`linkhub-scheduler`** are
running (green). Then open `http://<NAS-IP>:7280` in the browser.

## 4. First steps

In demo mode log in at the top right as `admin` / `admin`. In production log
in as `admin` with the initial password from **Project `linkhub` → Log** and
change it under **My account**; nothing else is available before that. Then
fill in **Settings** and maintain **Structure** and **Applications**. The detailed order is
in [docker.md](docker.md#33-set-it-up-in-the-web-interface).

## 5. HTTPS via the DSM reverse proxy

1. **Certificate:** Control Panel → **Security → Certificate** → **Add** →
   "Get a certificate from Let's Encrypt" for `links.firma.de`. The name must
   point to the NAS via DNS and port 80 must be reachable. In a purely internal
   network a certificate from your own certificate authority works too.
2. **Reverse proxy:** Control Panel → **Login Portal → Advanced → Reverse
   Proxy** → **Create**:
   - Source: protocol **HTTPS**, hostname `links.firma.de`, port **443**
   - Destination: protocol **HTTP**, hostname `localhost`, port **7280**
   - tab **Custom Header** → **Create → WebSocket**
3. Under Control Panel → Security → Certificate → **Settings**, assign the
   certificate to the new entry.
4. In `docker-compose.yml` set `APP_URL: "https://links.firma.de"` and recreate
   the project (**Action → Clean**, then **Action → Build**).
5. Open LinkHub at `https://links.firma.de`.

More, including Nginx Proxy Manager:
[reverse-proxy.md](reverse-proxy.md).

## 6. Firewall and port forwarding

- From outside, at most **443** (HTTPS) and, for Let's Encrypt, **80** need to
  be reachable. Do not forward port **7280** in your router.
- In the DSM firewall open port 7280 to the local network at most.

**Test system:** create `docker-compose.test.yml` as a **separate project** (e.g. `linkhub-test`) in the same folder and create the folder `backups-test` first. More in [operations.md](operations.md#test-system).

## Update

DSM usually does not announce new images from `ghcr.io` by itself. There are two ways to
update; both keep the data in the volumes and the `backups` folder.

**Via SSH, two commands:**

```bash
cd /volume1/docker/linkhub
sudo docker compose pull
sudo docker compose up -d
```

**In Container Manager:**

1. **Project** → `linkhub` → **Action → Stop**, then **Action → Clean**. This only
   deletes the two containers.
2. **Image** → select `ghcr.io/steffenmai-maidigital/linkhub` → **Delete**.
3. **Project** → `linkhub` → **Action → Build**. Container Manager downloads the new
   image and starts both containers.

On start LinkHub checks the version, backs up the database and applies changes
automatically. Details: [operations.md](operations.md#update).

**Built it yourself so far?** Up to version 26112001 the NAS built the image
itself. How to switch:
[operations.md](operations.md#switching-from-a-self-built-installation).

## Alternative: via SSH

Enable SSH (Control Panel → **Terminal & SNMP**), then:

```bash
ssh admin@<NAS-IP>
cd /volume1/docker/linkhub
sudo docker compose up -d
sudo docker compose logs -f app
```

---

## QNAP Container Station

1. In **File Station** create e.g. the folder `/Container/linkhub` and a folder
   `backups` inside it.
2. Download `docker-compose.yml` as in step 1 and adjust it as in step 2. Enter the
   backup folder with its full path for both services:
   `/share/Container/linkhub/backups:/backups` instead of `./backups:/backups`.
3. Open **Container Station** → **Applications** → **Create** → application name
   `linkhub` → paste the content of `docker-compose.yml`. If that does not work in the
   interface, SSH is the reliable way:

   ```bash
   ssh admin@<NAS-IP>
   cd /share/Container/linkhub
   docker compose up -d
   ```
4. Open `http://<NAS-IP>:7280` and continue with step 4.
5. **HTTPS:** in QTS or QuTS hero create a rule under **Control Panel →
   Network & File Services → Reverse Proxy** from `https://links.firma.de:443`
   to `http://localhost:7280` and assign a certificate.

## Common problems

| Problem | Solution |
|---|---|
| Project cannot be created: "bind source path does not exist" | The `backups` folder is missing in the project folder (step 1). |
| The image cannot be downloaded | Check the log. Usually the internet dropped briefly, or a firewall blocks `ghcr.io`: then **Build** again. |
| Container does not start, log says "Downgrade abgelehnt" | See [operations.md](operations.md#going-back-to-an-older-version). |
| "Server Error" in the browser | Set `APP_DEBUG: "true"`, recreate the project, read the error, then set it back to `"false"`. |
| Page without styling or "too many redirects" | [reverse-proxy.md](reverse-proxy.md#common-mistakes) |
| Sign-in via the directory fails | **Settings → Sign-in → Test connection**; the exact message is under **Help → Latest errors**. |
| Old view after an update | Reload the page with **Ctrl+F5** or **Shift+Reload**. |
