#!/bin/bash
# Prepare a fresh native Unraid DockerMan template; never deploy or replace containers.
set -euo pipefail

usage() {
    echo "Usage: bash prepare-template.sh UNRAID_LAN_IP [/mnt/POOL/appdata/bott-billing]" >&2
    echo "Example: bash prepare-template.sh 192.168.1.20 /mnt/cache/appdata/bott-billing" >&2
    exit 1
}

[[ $# -ge 1 && $# -le 2 ]] || usage
[[ $EUID -eq 0 && -d /boot/config/plugins/dockerMan ]] || {
    echo "Run this in the Unraid root terminal, with Docker enabled." >&2
    exit 1
}

ip="$1"
[[ "$ip" =~ ^([0-9]{1,3}\.){3}[0-9]{1,3}$ ]] || usage
IFS=. read -r a b c d <<< "$ip"
for octet in "$a" "$b" "$c" "$d"; do
    (( 10#$octet <= 255 )) || usage
done
# Restrict the helper to private LAN IPv4. Public HTTPS can be configured later.
if ! (( 10#$a == 10 || (10#$a == 172 && 10#$b >= 16 && 10#$b <= 31) || (10#$a == 192 && 10#$b == 168) )); then
    echo "Use your server's private LAN IPv4 address, not its public address." >&2
    exit 1
fi

appdata="${2:-/mnt/user/appdata/bott-billing}"
[[ "$appdata" =~ ^/mnt/[A-Za-z0-9_-]+/appdata/bott-billing$ ]] || usage
[[ -d "$(dirname "$appdata")" ]] || {
    echo "Appdata parent does not exist. Select the actual Unraid appdata share or pool path." >&2
    exit 1
}
if [[ -e "$appdata" || -L "$appdata" ]]; then
    echo "Refusing to touch existing appdata at $appdata. Use the existing container/template or ask for migration help." >&2
    exit 1
fi

script_dir="$(cd -- "$(dirname -- "${BASH_SOURCE[0]}")" && pwd)"
source_xml="$script_dir/my-Bott-Billing.xml"
template_dir=/boot/config/plugins/dockerMan/templates-user
target="$template_dir/my-Bott-Billing.xml"

[[ -f "$source_xml" ]] || { echo "Download my-Bott-Billing.xml alongside this script." >&2; exit 1; }
[[ ! -e "$target" && ! -L "$target" ]] || { echo "A template already exists: $target. No changes made." >&2; exit 1; }
docker info >/dev/null 2>&1 || { echo "Start Docker in Unraid first." >&2; exit 1; }
if docker container inspect Bott-Billing >/dev/null 2>&1; then
    echo "Container Bott-Billing already exists. No changes made." >&2
    exit 1
fi

tmp="$(mktemp)"
trap 'rm -f "$tmp"' EXIT
sed -e "s|UNRAID_IP|$ip|g" -e "s|/mnt/user/appdata/bott-billing|$appdata|g" "$source_xml" > "$tmp"
if grep -q 'UNRAID_IP' "$tmp"; then
    echo "Unresolved address placeholder." >&2
    exit 1
fi

# The official alpine v3 image runs as www-data (UID/GID 82).
# Create only new directories; do not recursively chown existing data.
mkdir -m 0755 "$appdata"
install -d -m 0750 -o 82 -g 82 "$appdata/storage" "$appdata/modules"
# The first-run wizard requires these specific directory modes (775).
install -d -m 0775 -o 82 -g 82 "$appdata/storage/framework" "$appdata/storage/logs"
mkdir -p "$template_dir"
( set -o noclobber; cat "$tmp" > "$target" )
echo "Prepared native template: $target"
echo "Go to Docker > Add Container > Template > Bott-Billing, review, then Apply."
echo "Open http://$ip:8091 after the container starts."
echo "No container has been started. Stored data will be in $appdata."
