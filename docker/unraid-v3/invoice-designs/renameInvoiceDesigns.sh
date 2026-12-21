#!/bin/bash
# Rename the earlier custom design files in place; never remove stock templates.
# No database writes. Refuse if existing invoice/default references need migration.
set -euo pipefail
container="${1:-Bott-Billing}"
if [[ "$(docker inspect --format '{{.State.Running}}' "$container" 2>/dev/null || true)" != true ]]; then
    echo "Start your InvoiceShelf container first: $container" >&2
    exit 1
fi

docker exec -i -u 82:82 -w /var/www/html "$container" sh -s <<'IN_CONTAINER'
set -eu
dir=/var/www/html/storage/app/templates/pdf/invoice
db=/var/www/html/storage/app/database.sqlite
[ -d "$dir" ] && [ -f "$db" ] || {
    echo "Expected persistent invoice-template directory or SQLite database is missing; no changes made." >&2
    exit 1
}

# Count exact legacy references; no customer details or other invoice values are read.
refs="$(sqlite3 -readonly -batch -noheader "$db" <<'SQL'
SELECT
 (SELECT COUNT(*) FROM invoices WHERE template_name IN ('bott-signature','bott-modern-studio')) +
 (SELECT COUNT(*) FROM recurring_invoices WHERE template_name IN ('bott-signature','bott-modern-studio')) +
 (SELECT COUNT(*) FROM user_settings WHERE "key" = 'default_invoice_template' AND value IN ('bott-signature','bott-modern-studio'));
SQL
)"
if [ "$refs" != 0 ]; then
    echo "Found $refs saved template reference(s). No files changed. Ask for the reference migration before renaming." >&2
    exit 2
fi

cd "$dir"
check_pair() {
    old="$1"; new="$2"
    if [ -L "$old" ] || [ -L "$new" ]; then
        echo "Unexpected symlink: $old or $new. No changes made." >&2
        exit 1
    fi
    if [ ! -f "$old" ] && [ ! -f "$new" ]; then
        echo "Missing both $old and $new. No changes made." >&2
        exit 1
    fi
    if { [ -e "$old" ] && [ ! -f "$old" ]; } || { [ -e "$new" ] && [ ! -f "$new" ]; }; then
        echo "Unexpected non-file template entry. No changes made." >&2
        exit 1
    fi
}
check_pair bott-signature.blade.php Signature.blade.php
check_pair bott-signature.png Signature.png
check_pair bott-modern-studio.blade.php 'Modern Studio.blade.php'
check_pair bott-modern-studio.png 'Modern Studio.png'

# Back up the four previous files outside the picker before moving them.
backup_root=/var/www/html/storage/app/template-backups
mkdir -p "$backup_root"
backup="$(mktemp -d "$backup_root/rename.XXXXXX")"
for old in bott-signature.blade.php bott-signature.png bott-modern-studio.blade.php bott-modern-studio.png; do
    if [ -f "$old" ]; then cp -p "$old" "$backup/$old"; fi
done
rename_pair() {
    old="$1"; new="$2"
    if [ ! -f "$old" ]; then
        echo "Already installed: $new"
    elif [ -f "$new" ]; then
        # Keep the newer named file untouched; move the old one out of the picker.
        mv "$old" "$backup/$old"
        echo "Kept $new; archived $old"
    else
        mv -n "$old" "$new"
        [ ! -e "$old" ] || { echo "Could not rename $old" >&2; exit 1; }
        echo "Renamed: $new"
    fi
}
rename_pair bott-signature.png Signature.png
rename_pair bott-modern-studio.png 'Modern Studio.png'
rename_pair bott-signature.blade.php Signature.blade.php
rename_pair bott-modern-studio.blade.php 'Modern Studio.blade.php'
echo "Previous files backed up at $backup"
IN_CONTAINER

docker exec -u 82:82 -w /var/www/html "$container" php artisan view:clear
docker exec -i -u 82:82 -w /var/www/html "$container" php <<'PHP'
<?php
require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$names = array_column(\App\Platform\Pdf\Rendering\PdfTemplateUtils::getFormattedTemplates('invoice', ''), 'name');
foreach (['Signature', 'Modern Studio'] as $name) {
    $view = \App\Platform\Pdf\Rendering\PdfTemplateUtils::resolveView('invoice', $name);
    if (!in_array($name, $names, true) || $view !== "pdf_templates::invoice.{$name}" || !view()->exists($view)) {
        fwrite(STDERR, "Template not resolved: {$name}\n");
        exit(1);
    }
    echo "Invoice picker: {$name}\n";
}
foreach (['bott-signature', 'bott-modern-studio'] as $name) {
    if (in_array($name,$names,true)) {
        fwrite(STDERR,"Legacy template still exists: {$name}\n");
        exit(1);
    }
}
PHP
echo "Refresh InvoiceShelf. Signature and Modern Studio now replace the previous custom names."
