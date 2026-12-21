# Signature and Modern Studio — custom invoice designs (InvoiceShelf v3)

These are the two separately selectable designs Robbie chose from the visual concepts: **Signature** (navy header and amount-due card) and **Modern Studio** (navy sidebar). No fork rebuild, paid feature, new service, or database migration is needed. They use the official InvoiceShelf PDF context (your current company logo and addresses, customer/billing/shipping details, invoice fields, built-in taxes, discounts, item custom fields, payment/credit balances, notes and optional payment link/QR). The designs do not implement a payment processor.

## Install on the existing Unraid container

Open the Unraid terminal. Review [install-invoice-designs.sh](install-invoice-designs.sh), then download and run it:

```bash
curl -fL -o /tmp/installInvoiceDesigns.sh https://raw.githubusercontent.com/RobbieBott/InvoiceShelf/unraid-v3/docker/unraid-v3/invoice-designs/install-invoice-designs.sh
bash /tmp/installInvoiceDesigns.sh
```

The template names are case-sensitive and contain no prefixes, dashes or underscores; `Modern Studio` has a literal space. The installer percent-encodes that space for downloads and verifies that the exact name resolves to a custom Blade view.

### Rename the previously installed designs

If you installed the earlier prefixed designs, review [renameInvoiceDesigns.sh](renameInvoiceDesigns.sh), then run:

```bash
curl -fL -o /tmp/renameInvoiceDesigns.sh https://raw.githubusercontent.com/RobbieBott/InvoiceShelf/unraid-v3/docker/unraid-v3/invoice-designs/renameInvoiceDesigns.sh
bash /tmp/renameInvoiceDesigns.sh
```

The script checks existing invoices, recurring invoices, and user default template settings for the old names. If any reference remains, it stops without modifying files; request a reference migration first. Otherwise it backs up the old files outside the picker, renames the files to Signature and Modern Studio, preserves any already-installed clean-name versions, clears compiled views, and validates the exact template names. No database records are changed. Close other InvoiceShelf sessions during the rename.

The default container name is `Bott-Billing`. Supply a different name if needed, e.g. `bash /tmp/installInvoiceDesigns.sh MyInvoiceShelf`.

The installer downloads the two Blade designs and matching PNG picker previews; uses the non-root application UID (82:82); compiles/parses both with the installed Blade engine; checks the required view/helper names; refuses to overwrite existing files; installs in `/var/www/html/storage/app/templates/pdf/invoice/`; clears compiled view cache; verifies both names appear in InvoiceShelf's picker list. It never creates or changes invoices, customer records, or settings.

## Use a design

In InvoiceShelf create/edit an invoice and open its template picker. Choose **Signature** or **Modern Studio**. The PNG previews are sample mockups, not actual generated invoices. Upload your actual logo in the application's company settings and fill company/address fields so the PDF contains your current real information. The logo is shown against a small white tile for reliable contrast even for the navy transparent logo; if absent, the company name is shown instead. Preview the invoice PDF before sending. Existing stock templates remain available. The selection is per invoice.

## Rendering and update checks

Designed against the InvoiceShelf 3.0.0-alpha.18 Blade context and current 3.x API. The templates are based on simple table/block CSS rather than browser flex/grid; use the built-in dompdf renderer. The Modern Studio sidebar repeats on continuations; if the invoice has extra item tax, discount or custom-field columns the template uses a wider header layout rather than squeezing financial fields. Both use the upstream table and shared PDF partials, so monetary formatting, line items/discount/tax/credit/payment balances remain upstream logic. Payment instructions and a QR code appear only when InvoiceShelf provides them.

Before sending a real invoice, confirm both designs render correctly for: normal invoice, paid/partially paid amount due, tax/discount/custom fields, credit note, and a long or multi-page invoice. The templates and picker assets have been checked against the upstream source; they have not yet been run on this server or validated in its actual dompdf engine. The install-time PHP checks validate compilation and enumeration, not visual output.

All files reside in persistent storage (typically `/mnt/user/appdata/bott-billing/storage/app/templates/pdf/invoice/`), so official image updates do not replace them. Back up that directory as part of appdata. Review the templates after major version changes; they reference upstream PDF partials. To upgrade the designs, preserve your existing copies first; the installer intentionally refuses to overwrite them.

License: Custom layout source is included in this AGPL-3.0-licensed InvoiceShelf fork. Existing InvoiceShelf PDF helper/partial references are preserved. No proprietary InvoiceShelf source or images have been altered.
