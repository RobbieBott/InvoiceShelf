#!/bin/bash
# Install both selectable InvoiceShelf v3 layouts; no image rebuild or DB writes.
set -euo pipefail

container="${1:-Bott-Billing}"
base=https://raw.githubusercontent.com/RobbieBott/InvoiceShelf/unraid-v3/docker/unraid-v3/invoice-designs
destination=/var/www/html/storage/app/templates/pdf/invoice
files=(bott-signature.png bott-modern-studio.png bott-signature.blade.php bott-modern-studio.blade.php)
local_dir="$(mktemp -d)"
stage=""
dexec() { docker exec -u 82:82 -w /var/www/html "$container" "$@"; }
cleanup() {
    rm -rf "$local_dir"
    if [[ "$stage" == "$destination/.bott-install."* ]]; then
        dexec sh -c 'rm -rf -- "$1"' sh "$stage" >/dev/null 2>&1 || true
    fi
}
trap cleanup EXIT

if [[ "$(docker inspect --format '{{.State.Running}}' "$container" 2>/dev/null || true)" != "true" ]]; then
    echo "Start the InvoiceShelf v3 container first: $container" >&2
    exit 1
fi

# Refuse to overwrite an existing custom design or preview.
dexec sh -c 'mkdir -p "$1"; for f in "$2" "$3" "$4" "$5"; do
    if [ -e "$1/$f" ] || [ -L "$1/$f" ]; then
        echo "Already exists: $1/$f. Keep your existing templates; no changes made." >&2
        exit 1
    fi
done' sh "$destination" "${files[@]}"

# Fetch everything before touching the live template area.
for f in "${files[@]}"; do
    curl --fail --silent --show-error --location "$base/$f" -o "$local_dir/$f"
    [[ -s "$local_dir/$f" ]] || { echo "Empty download: $f" >&2; exit 1; }
done
for f in bott-signature.png bott-modern-studio.png; do
    [[ "$(od -An -tx1 -N8 "$local_dir/$f" | tr -d ' \n')" == 89504e470d0a1a0a ]] || {
        echo "Invalid PNG preview: $f" >&2; exit 1;
    }
done

stage="$(dexec mktemp -d "$destination/.bott-install.XXXXXX")"
[[ "$stage" == "$destination/.bott-install."* ]] || { echo "Invalid staging path." >&2; exit 1; }
for f in "${files[@]}"; do
    docker exec -i -u 82:82 -w /var/www/html "$container" sh -c 'umask 022; cat > "$1"' sh "$stage/$f" < "$local_dir/$f"
done

# Compile both Blade templates using the installed Laravel version and parse PHP
# without executing them or creating any test invoice in the user's database.
docker exec -i -u 82:82 -w /var/www/html -e BOTT_STAGE="$stage" "$container" php <<'PHP'
<?php
require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$views = [
    'app.pdf.partials.fonts',
    'app.pdf.partials.credit-note-banner',
    'app.pdf.partials.document-custom-fields',
    'app.pdf.partials.payment-link',
    'app.pdf.invoice.partials.table',
];
foreach ($views as $view) {
    if (!view()->exists($view)) {
        fwrite(STDERR, "Required InvoiceShelf v3 view missing: {$view}\n");
        exit(1);
    }
}
if (!class_exists(\App\Platform\Pdf\Rendering\ImageUtils::class)
    || !class_exists(\App\Platform\Pdf\Rendering\PdfTemplateUtils::class)
    || !function_exists('format_money_pdf')) {
    fwrite(STDERR, "InvoiceShelf v3 PDF helpers not available.\n");
    exit(1);
}
foreach (['bott-signature', 'bott-modern-studio'] as $name) {
    $file = getenv('BOTT_STAGE').'/'.$name.'.blade.php';
    $markup = file_get_contents($file);
    if ($markup === false) {
        throw new RuntimeException("Cannot read {$name}");
    }
    $compiled = app('blade.compiler')->compileString($markup);
    token_get_all($compiled, TOKEN_PARSE);
    echo "Blade syntax OK: {$name}\n";
}
PHP

# Move previews before Blade files, so the picker never shows a missing preview.
# Recheck targets, and use no-clobber moves.
dexec sh -c 'set -eu; dest="$1"; stage="$2"; shift 2
for f in "$@"; do
    [ ! -e "$dest/$f" ] && [ ! -L "$dest/$f" ] || { echo "Target appeared: $dest/$f" >&2; exit 1; }
done
for f in "$@"; do
    mv -n "$stage/$f" "$dest/$f"
    [ ! -e "$stage/$f" ] || { echo "Could not install $f" >&2; exit 1; }
done' sh "$destination" "$stage" "${files[@]}"

dexec php artisan view:clear

# Verify both names appear in InvoiceShelf’s template enumeration.
docker exec -i -u 82:82 -w /var/www/html "$container" php <<'PHP'
<?php
require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$names = array_column(\App\Platform\Pdf\Rendering\PdfTemplateUtils::getFormattedTemplates('invoice', ''), 'name');
foreach (['bott-signature', 'bott-modern-studio'] as $name) {
    if (!in_array($name, $names, true)) {
        fwrite(STDERR, "Installed but not enumerated: {$name}\n");
        exit(1);
    }
    echo "Invoice picker: {$name}\n";
}
PHP
echo "Installed both designs in persistent appdata. Refresh InvoiceShelf and choose a template on an invoice."
echo "Preview an invoice PDF before sending. No invoices, settings, or payment records were changed."
