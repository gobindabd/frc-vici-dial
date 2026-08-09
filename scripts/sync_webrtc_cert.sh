#!/usr/bin/env bash
set -euo pipefail
repo_dir="$(cd "$(dirname "$0")/.." && pwd)"
test "$(id -u)" -eq 0 || { echo 'Run as root'; exit 1; }
test -f "$repo_dir/.env" || { echo 'Missing .env'; exit 1; }
set -a
# shellcheck disable=SC1091
source "$repo_dir/.env"
set +a
: "${PUBLIC_FQDN:?Missing PUBLIC_FQDN}"
cert_source="${TLS_CERT_FILE:-/root/.acme.sh/$PUBLIC_FQDN/fullchain.cer}"
key_source="${TLS_KEY_FILE:-/root/.acme.sh/$PUBLIC_FQDN/$PUBLIC_FQDN.key}"
test -r "$cert_source" || { echo "Certificate not readable: $cert_source"; exit 1; }
test -r "$key_source" || { echo "Private key not readable: $key_source"; exit 1; }
install -d -o root -g asterisk -m 0750 /etc/asterisk/keys
install -o root -g asterisk -m 0644 "$cert_source" "/etc/asterisk/keys/$PUBLIC_FQDN.crt"
install -o root -g asterisk -m 0640 "$key_source" "/etc/asterisk/keys/$PUBLIC_FQDN.key"
openssl x509 -in "/etc/asterisk/keys/$PUBLIC_FQDN.crt" -noout -checkend 604800
echo "WebRTC certificate synchronized for $PUBLIC_FQDN"
