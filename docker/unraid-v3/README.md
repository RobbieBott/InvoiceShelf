# Bott Billing — Unraid installation (InvoiceShelf 3)

**Recommended for a new Unraid install:** use the [native single-container SQLite template](native/README.md). The following Compose/MariaDB instructions are retained as an alternative or for existing deployments; the native template does not migrate their data.

This is a deployment-only configuration for the **official** InvoiceShelf 3.0.0-alpha.18 image. It does not build or patch the fork's core. The old 2.x `custom` branch remains available for reference.

**Alpha warning:** This version is intended by its authors for evaluation, not production. Start on a private LAN with disposable records. Back up the data and test every update before depending on the installation for real invoicing. Square and Stripe automatic payment processing are not implemented here.

## Install on Unraid

In Unraid's terminal, choose an empty persistent appdata directory (example below). This installation uses port 8091 by default. Check that Docker Compose is installed with `docker compose version`.

```sh
mkdir -p /mnt/user/appdata/bott-billing-v3
cd /mnt/user/appdata/bott-billing-v3
curl -fL -o compose.yaml https://raw.githubusercontent.com/RobbieBott/InvoiceShelf/unraid-v3/docker/unraid-v3/compose.yaml
curl -fL -o configure.sh https://raw.githubusercontent.com/RobbieBott/InvoiceShelf/unraid-v3/docker/unraid-v3/configure.sh
```

Review `configure.sh`, then run it **once**, substituting your actual Unraid private IP (or omit the address for a loopback-only installation accessed through SSH tunneling):

```sh
bash configure.sh 192.168.1.20
docker compose config --quiet
docker compose pull
docker compose up -d
docker compose ps
docker compose logs -f webapp
```

Open the URL printed by configure.sh. Follow the first-run wizard with the database server `database`, port `3306`, database/user `invoiceshelf` if prompted. The generated database password is in your local .env; do not paste it into chat. Create your administrator account. If you are prompted for a setup token, use the local container logs or official installer instructions, not an external service. Test document creation, PDF generation, login and recurring invoices with fake records.

Your database, storage, and installed modules are bind-mounted under the project directory. This preserves them when you replace the webapp container. The application key and database credentials are generated locally and kept in .env (mode 600); the script refuses to overwrite an existing install.

## Configure branding

BottBilling is the internal app identifier. Use the built-in Administration and company settings for your staff-facing display name and company logos, templates, customer portal titles, emails and document branding. The official image's configurable Powered By footer is disabled via INVOICESHELF_POWERED_BY=false; the application's built-in link to the exact upstream source remains intact.

## Updates and backups

Pin an exact known alpha instead of automatically following :next. Read each release's migrations and module changes first. Make a consistent database backup (stop writes or use MariaDB's supported backup procedure), back up storage, modules and encrypted .env separately and verify restoration to a test stack. Retain the app key. Do not downgrade by just changing the image tag; restore the matching database and files as well.

To upgrade deliberately, change INVOICESHELF_VERSION in .env to the reviewed release, then run:

```sh
docker compose config --quiet
docker compose pull webapp
docker compose up -d
docker compose ps
docker compose logs --tail=100 webapp
```

Confirm the installation and every installed module works before using it. If a module is disabled due to compatibility, update it before re-enabling it. The upstream Docker image handles startup migrations and scheduling.

## Online payments

3.x supports externally hosted payment links and QR codes (use a Square payment link for an individual invoice as an interim manual option, if appropriate). Payment links alone do **not** mark invoices paid. Keep live payment keys and real customer records out of the test installation. Investigate the new Billing module and v3 extension SDK before implementing Square/Stripe; reconcile provider webhooks using signature verification, server-authoritative transaction amounts/currency, tenant isolation, idempotency and the app's payment allocation services. Test using provider sandboxes before enabling live processing.

Before any external access, configure a trusted HTTPS reverse proxy and firewall, set APP_URL to the HTTPS hostname, SANCTUM_STATEFUL_DOMAINS to the host, SESSION_SECURE_COOKIE=true and TRUSTED_PROXIES to the actual proxy addresses. Never forward the current HTTP testing port to the public Internet. No public deployment has been configured.

## References

- Official images and Compose: https://github.com/InvoiceShelf/docker
- Release status: https://invoiceshelf.com/download
- InvoiceShelf v3 source and licensing: https://github.com/InvoiceShelf/InvoiceShelf

Status: initial deployment files prepared, not yet run on your Unraid server.
