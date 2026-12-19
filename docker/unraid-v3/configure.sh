#!/usr/bin/env bash
# Initialize a fresh Unraid test installation. No server changes or network
# exposure are performed by this script beyond creating local directories/files.
set -euo pipefail
cd -- "$(dirname -- "${BASH_SOURCE[0]}")"
umask 077

if [ "$(id -u)" -ne 0 ]; then
  printf '%s\n' 'Run this once as root from the Unraid terminal.' >&2
  exit 1
fi
if [ -e .env ] || [ -L .env ]; then
  printf '%s\n' 'Existing .env found. Refusing to replace the installation key or credentials.' >&2
  exit 1
fi
host="${1:-127.0.0.1}"
port="${2:-8091}"
if ! [[ "$host" =~ ^([0-9]{1,3}[.]){3}[0-9]{1,3}$ && "$port" =~ ^[0-9]{1,5}$ ]]; then
  printf '%s\n' 'Usage: bash configure.sh [private-LAN-IPv4] [port] (defaults 127.0.0.1:8091)' >&2
  exit 1
fi
IFS=. read -r a b c d <<< "$host"
for octet in "$a" "$b" "$c" "$d"; do
  if (( 10#$octet > 255 )); then printf '%s\n' 'Invalid IPv4 address.' >&2; exit 1; fi
done
if ! (( (10#$a == 10) || (10#$a == 172 && 10#$b >= 16 && 10#$b <= 31) || (10#$a == 192 && 10#$b == 168) || (10#$a == 127) )); then
  printf '%s\n' 'Use a private LAN or loopback IPv4 address for initial testing.' >&2
  exit 1
fi
if (( 10#$port < 1024 || 10#$port > 65535 )); then
  printf '%s\n' 'Choose an available port from 1024 to 65535.' >&2
  exit 1
fi
for dir in database storage modules; do
  if [ -e "$dir" ] || [ -L "$dir" ]; then
    printf 'Existing %s directory found; refusing to initialize over existing data.\n' "$dir" >&2
    exit 1
  fi
done
command -v openssl >/dev/null
command -v docker >/dev/null
docker compose version >/dev/null

db_password="$(openssl rand -hex 32)"
db_root_password="$(openssl rand -hex 32)"
app_key="base64:$(openssl rand -base64 32)"
mkdir -m 700 database storage modules
# Upstream Alpine image uses www-data uid/gid 82; MariaDB initializes its own directory.
chown 82:82 storage modules
# Exclusive creation: don't overwrite an existing .env even during a concurrent invocation.
( set -C
cat > .env <<EOF
INVOICESHELF_VERSION=3.0.0-alpha.18
DB_PASSWORD=$db_password
DB_ROOT_PASSWORD=$db_root_password
APP_KEY=$app_key
BIND_IP=$host
WEB_PORT=$port
APP_URL=http://$host:$port
SANCTUM_STATEFUL_DOMAINS=$host:$port
SESSION_SECURE_COOKIE=false
TRUSTED_PROXIES=127.0.0.1
EOF
)
chmod 600 .env
printf 'Initialized Bott Billing at http://%s:%s\n' "$host" "$port"
printf '%s\n' 'Credentials are stored privately in .env. Validate and start with:'
printf '%s\n' '  docker compose config --quiet' '  docker compose pull' '  docker compose up -d'
