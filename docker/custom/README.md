# Bott Billing — custom deployment

This branch begins at InvoiceShelf **2.4.9** on the stable 2.x line. It is a licensed AGPL-3.0 fork owned by RobbieBott. Upstream release branches are retained for security updates; custom work belongs on `custom`.

**Project name:** Bott Billing (working name). **Primary deployment target:** Unraid. DigitalOcean remains a supported alternative.

**Branding decision:** Treat the application name, logo, colors and customer-facing company branding as separate configurable presentation settings. Renaming Bott Billing must not change the database, container volume names, session identifiers, public invoice tokens, or payment records. Keep the GitHub fork/repository name unchanged for easy upstream tracking.

**Status:** Initial deployment configuration. Branding, online checkout, payment-gateway integrations and production deployment have not yet been implemented or validated.

## Local / staging install

Requirements: Docker Engine, Docker Compose v2 and Git. These steps build the application from the fork itself.

```sh
git clone --branch custom https://github.com/RobbieBott/InvoiceShelf.git
cd InvoiceShelf/docker/custom
cp .env.example .env
chmod 600 .env
```

Generate two different database passwords with `openssl rand -hex 32` and an application key with `printf 'base64:%s\n' "$(openssl rand -base64 32)"`. Set the corresponding values in the local `.env`. Do not put credentials in GitHub or send them in chat.

```sh
docker compose --env-file .env -f compose.yaml config --quiet
docker compose --env-file .env -f compose.yaml up -d --build
docker compose --env-file .env -f compose.yaml ps
docker compose --env-file .env -f compose.yaml logs -f webapp
```

Open http://localhost:8090 on the host (or use SSH port forwarding from your Mac). Finish the setup wizard with the database host `database`, database `invoiceshelf`, user `invoiceshelf` and your generated database password if it asks. Create your own administrator credentials. Verify invoices, PDF generation, email and recurring schedules with test records.

## Unraid or DigitalOcean

Use the same Compose file for both. Unraid: clone the fork into a persistent appdata project directory and use Compose Manager or a terminal with Compose installed. DigitalOcean: use a persistent Linux directory and Docker Compose. The default bind is loopback; for a LAN reverse proxy, choose a specific private host address and restrict the port with firewall rules. Do not expose MariaDB to the network.

Before making this reachable by customers:

- Set `APP_URL` to the HTTPS domain and `SANCTUM_STATEFUL_DOMAINS` to its host (include the port where relevant).
- Set `SESSION_SECURE_COOKIE=true` and configure `TRUSTED_PROXIES` for your actual proxy addresses, not a blanket all-hosts trust. Use a reverse proxy with valid TLS; no public plaintext or direct backend exposure.
- Back up both the database and application storage volumes, along with the original application key and local .env, to encrypted off-host storage. Verify a restore using a separate test stack before storing real customer data.
- Configure SMTP, check the scheduler and complete application security and access-control tests. Payment gateways must remain disabled until tested with each provider's sandbox.
- Provide a prominent corresponding-source link and the applicable license and notices when users interact with the modified application over the network. The public GitHub fork is the starting point for corresponding source; ensure the link points to the exact deployed revision.

## Updates

Do not use upstream's automatic application updater to overwrite this fork. Review upstream 2.x security patches on a staging branch, make a backup, test migrations, merge the patches selectively, then rebuild the custom image. Keep the same app key and persistent volumes. Never run `docker compose down -v` on the real application.

## Planned customization

1. Use Bott Billing as the initial staff-facing product name; make it configurable, and expose instance branding consistently across staff login, navigation and browser icons. Present each company's own name, logo and colors on its customer portal, emails, and document output. Confirm logo and colors later. Retain licensing/attribution notices; remove only replaceable upstream promotional branding.
2. Add company-scoped payment-gateway configuration and credentials encrypted at rest. Gateways start disabled and support test/live modes with scoped permissions.
3. Add Stripe Checkout and Square hosted checkout, using server-derived currency and outstanding amount. Never save or proxy raw card details; do not treat a checkout redirect as evidence of payment.
4. Verify provider webhook signatures against raw request bodies and reconcile authoritative provider transaction state. Deduplicate provider events and transactions, lock the invoice/payment attempt in a transaction, validate tenant, amount and currency, and record a single receipt through existing payment bookkeeping. Handle stale/duplicate events, competing payments, under/overpayments, refunds and failures.
5. Add test coverage for tenant isolation, signatures, event replay, amount tampering, concurrent checkout, refunds, partial payments, existing invoice balances, and receipt delivery. Run provider sandbox and restore tests before enabling real payments.
6. Package a reproducible, versioned Docker image built from the custom branch and publish the exact matching source. Preserve the upstream AGPL license. Keep upstream release registration/publishing workflows separate from any custom releases.

Deployment config is a first-pass implementation based on the existing production Dockerfile. Runtime testing and server configuration are still required.
