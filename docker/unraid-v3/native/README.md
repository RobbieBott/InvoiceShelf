# Bott Billing — single-container Unraid installation

This is a native Unraid DockerMan template for the **official InvoiceShelf v3 prerelease image**, not a custom image. It uses SQLite, with storage and modules on persistent appdata and no Compose, MariaDB, Redis, or other database container required.

**Alpha warning:** upstream explicitly considers v3 a test release. Use disposable data, not production customer records or live payment keys. Back up before each update. The configuration was checked against upstream's v3 Dockerfile, entrypoint and SQLite example, but has not been run on your Unraid server.

## Fresh install

Do not use this as a migration from MariaDB. If the previous Compose stack is running on port 8091, stop that stack first (do not remove its data). If you have entered records there, contact us for a migration plan; starting this container is a fresh, empty installation.

1. Open the Unraid terminal. Confirm Docker is enabled and find your Unraid **private LAN IPv4 address**.
2. For SQLite, prefer the direct path to the pool that actually stores appdata, for example `/mnt/cache/appdata/bott-billing` if your pool really is named `cache` and appdata stays on it. An exclusive appdata share is also suitable. The helper defaults to `/mnt/user/appdata/bott-billing`; do not move an active SQLite database between pools. Keep the appdata on one persistent local filesystem (not SMB/NFS).
3. Download the two files into a temporary directory. From Unraid's terminal:

```sh
mkdir -p /tmp/bott-billing-template
cd /tmp/bott-billing-template
curl -fL -O https://raw.githubusercontent.com/RobbieBott/InvoiceShelf/unraid-v3/docker/unraid-v3/native/my-Bott-Billing.xml
curl -fL -O https://raw.githubusercontent.com/RobbieBott/InvoiceShelf/unraid-v3/docker/unraid-v3/native/prepare-template.sh
```

4. Review the files, then substitute your actual server IP. Specify the actual appdata pool if you have one (the second argument is optional).

```sh
bash prepare-template.sh 192.168.1.20 /mnt/cache/appdata/bott-billing
```

The helper creates only new appdata directories, gives storage and modules to the container's UID/GID 82, and imports the XML into `/boot/config/plugins/dockerMan/templates-user/`. It refuses to overwrite an existing template or appdata. It does not run Docker Compose or start containers.

5. In the Unraid web interface, open **Docker → Add Container**. Choose **Bott-Billing** from the Template dropdown. Check the repository (`invoiceshelf/invoiceshelf:next`), host port (8091), the two appdata paths, and the URL/stateful domains. Click **Apply**.
6. Open the container's WebUI, follow its setup wizard, use SQLite if asked, and create an administrator. Check logs, then test login, PDF generation, a fake invoice, and recurring invoices. Enable Unraid Autostart if desired.

If port 8091 is taken, change Web UI Port, Application URL and Stateful Domains to match the available port before applying.

### Login returns to the login page

Verify the container is configured for the exact browser URL. For example, with private IP `192.168.1.5` and host port `8092`, set `APP_URL=http://192.168.1.5:8092`, `SANCTUM_STATEFUL_DOMAINS=192.168.1.5:8092`, `SESSION_DOMAIN=192.168.1.5` (no port), and `SESSION_SECURE_COOKIE=false` for plain HTTP LAN testing only. On an existing template without Session Domain, add a Variable named `SESSION_DOMAIN`. Apply the settings, then clear site cookies or try an incognito window at the exact URL. Do not change the database or application key. If the problem persists, inspect the container logs and effective session settings before changing anything further.

### Setup wizard permissions

The v3 wizard checks the numeric modes of three directories (775), even if the container has already started and can write to them. If the wizard shows red permission checks, run this in the Unraid terminal while Bott-Billing is running:

```sh
docker exec -u 0 Bott-Billing chmod 775 /var/www/html/storage/framework /var/www/html/storage/logs /var/www/html/bootstrap/cache
```

Refresh the setup page and recheck. This changes only directory modes, not database file or encryption-key permissions. Do not recursively chmod storage. The bootstrap cache is part of the container and may revert when recreated; this check is relevant to first-time installation.

### Container icon

The current template uses the official InvoiceShelf icon. For an already installed container, open **Docker → Bott-Billing → Edit**, toggle **Advanced View**, set **Icon URL** to `https://raw.githubusercontent.com/InvoiceShelf/InvoiceShelf/3.x/public/favicons/android-chrome-192x192.png`, and Apply. Retain the existing ports and appdata paths.

## Manual template import

Alternatively, copy `my-Bott-Billing.xml` to Unraid's `/boot/config/plugins/dockerMan/templates-user/`, then use Add Container. Replace `UNRAID_IP` in Application URL / Stateful Domains and configure the real Storage/Modules paths. Before starting, create the two fresh directories with owner 82:82 and mode 0750. Do not recursively change permissions on an existing installation.

## Updates

The `:next` track pulls the official newer-major prereleases, allowing native Unraid checking/updating and optional scheduling with a compatible update plugin such as 3U. Once v3 is stable, switch Repository to `invoiceshelf/invoiceshelf:3` after reviewing its upgrade instructions; `:next` can move to a later major. Do not use `:latest` while it is still v2. To pin a tested version, use `invoiceshelf/invoiceshelf:3.0.0-alpha.18` (or a reviewed newer release).

Keep automatic updates **off initially**: Unraid can report updates and you can apply them manually after a backup. Enable scheduled updates only when you have a verified pre-update backup routine and accept alpha risks. The image applies pending migrations at startup. Do not downgrade the image against an upgraded DB.

Back up the entire appdata directory, including the SQLite database, storage/app/.app_key (generated by InvoiceShelf and retained across recreations), OAuth keys, uploads and modules. Stop the container before copying files to ensure a consistent backup; do not back up only the main SQLite database file while writes are active. Keep dated backups in a separate protected destination and test recovery. The local DockerMan template also needs to be backed up with the flash configuration.

## Branding and payments

Install Robbie's two selectable [Signature and Modern Studio invoice designs](../invoice-designs/README.md) after completing setup. They live in persistent storage and do not require an image rebuild.

The native container is named Bott-Billing and the internal app name is BottBilling. Configure customer-facing company name, logo, PDFs, email and portal settings inside the application. This is not a replacement of all InvoiceShelf labels or source/license notices. The image is unchanged and the optional powered-by footer is configured off. No Square or Stripe extension has been installed; a compatible module can later be stored in Modules.

For LAN testing only. Do not port-forward the HTTP port to the internet. Before exposing an installation, configure a supported trusted HTTPS reverse proxy, exact APP_URL and SANCTUM_STATEFUL_DOMAINS, SESSION_SECURE_COOKIE=true and TRUSTED_PROXIES containing actual proxy addresses, then test authentication and restrict access appropriately.

References: [Official Docker images](https://github.com/InvoiceShelf/docker), [v3 SQLite example](https://github.com/InvoiceShelf/InvoiceShelf/blob/3.x/docker/production/docker-compose.sqlite.yml), [v3 startup script](https://github.com/InvoiceShelf/InvoiceShelf/blob/3.x/docker/production/entrypoint.d/00-setup.sh).
