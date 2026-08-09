#!/usr/bin/env bash
set -euo pipefail
repo_dir="$(cd "$(dirname "$0")/.." && pwd)"
test "$(id -u)" -eq 0 || { echo 'Run as root'; exit 1; }
test -f "$repo_dir/.env" || { echo 'Copy .env.example to .env and fill it first'; exit 1; }
set -a
# shellcheck disable=SC1091
source "$repo_dir/.env"
set +a
for var in SERVER_IP PUBLIC_FQDN DB_HOST DB_NAME DB_USER DB_PASS BILLING_API_URL BILLING_API_TOKEN SIP_PROVIDER_IP SIP_DID SIP_USERNAME SIP_PASSWORD; do
  test -n "${!var:-}" && test "${!var}" != CHANGE_ME || { echo "Missing $var"; exit 1; }
done

export DB_HOST DB_NAME DB_USER DB_PASS
"$repo_dir/scripts/backup.sh"
"$repo_dir/scripts/sync_webrtc_cert.sh"

render_sql="$(mktemp -d /tmp/frc-vicidial.XXXXXX)"
trap 'rm -rf "$render_sql"' EXIT
for sql in 10_campaigns_groups_lists.sql 20_agents_phones.sql 30_support_dispositions.sql 40_screen_labels.sql 50_ivr_did_carrier.template.sql 60_internal_agent_chat.sql 70_agent_visibility.sql 75_agent_pause_codes.sql 80_sip_webrtc_webphones.template.sql; do
  sed -e "s/__SERVER_IP__/$SERVER_IP/g" -e "s/__PUBLIC_FQDN__/$PUBLIC_FQDN/g" -e "s/__SIP_DID__/$SIP_DID/g" \
      -e "s/__SIP_USERNAME__/$SIP_USERNAME/g" -e "s/__SIP_PASSWORD__/$SIP_PASSWORD/g" -e "s/__SIP_PROVIDER_IP__/$SIP_PROVIDER_IP/g" \
      "$repo_dir/sql/$sql" > "$render_sql/$sql"
  MYSQL_PWD="$DB_PASS" mysql -h "$DB_HOST" -u "$DB_USER" "$DB_NAME" < "$render_sql/$sql"
done

# Carrier/dialplan SQL sets rebuild_conf_files=Y. Run the same supported job used by cron
# so the outbound route exists before the final Asterisk reload and verification.
/usr/share/astguiclient/ADMIN_keepalive_ALL.pl || true

install -d -o root -g www -m 0750 /etc
sed -e "s#https://billing.example.com/api/vicidial/lookup#$BILLING_API_URL#" -e "s#'CHANGE_ME'#'$BILLING_API_TOKEN'#" \
  "$repo_dir/config/php/vicidial-frcbd.php.example" > /etc/vicidial-frcbd.php
chown root:www /etc/vicidial-frcbd.php
chmod 0640 /etc/vicidial-frcbd.php
install -d -o root -g www -m 0750 /srv/www/htdocs/frcbd
install -o root -g www -m 0640 "$repo_dir/web/customer_lookup.php" /srv/www/htdocs/frcbd/customer_lookup.php
install -o root -g www -m 0644 "$repo_dir/config/agc/options.php" /srv/www/htdocs/agc/options.php
install -d -o root -g www -m 0755 /srv/www/htdocs/viciphone
cp -a "$repo_dir/web/viciphone/." /srv/www/htdocs/viciphone/
chown -R root:www /srv/www/htdocs/viciphone
find /srv/www/htdocs/viciphone -type d -exec chmod 0755 {} +
find /srv/www/htdocs/viciphone -type f -exec chmod 0644 {} +

(cd / && patch --dry-run -N -p0 < "$repo_dir/patches/vicidial-agent-panel.patch" >/dev/null) && \
  (cd / && patch -N -p0 < "$repo_dir/patches/vicidial-agent-panel.patch") || echo 'Agent patch already applied or stock file differs; review manually.'

for path in /srv/www/htdocs/agc/images /srv/www/htdocs/vicidial/images /srv/www/htdocs/VERM/images /srv/www/htdocs/chat_customer/images; do
  test -d "$path" && install -m 0644 "$repo_dir/assets/logo/frc-vicidial-logo.png" "$path/vicidial_admin_web_logo.png"
done
install -d -o asterisk -g asterisk -m 0755 /var/lib/asterisk/default
install -o asterisk -g asterisk -m 0644 "$repo_dir/assets/audio/frc_broadband_hold.wav" /var/lib/asterisk/default/frc_broadband_hold.wav
install -o asterisk -g asterisk -m 0644 "$repo_dir/assets/audio/frc-main-menu.wav" /var/lib/asterisk/sounds/frc-main-menu.wav

sed "s/__FAIL2BAN_IGNORE_IP__/${FAIL2BAN_IGNORE_IP:-127.0.0.1}/g" "$repo_dir/config/fail2ban/asterisk.local" > /etc/fail2ban/jail.d/asterisk.local
chmod 0644 /etc/fail2ban/jail.d/asterisk.local
install -m 0644 "$repo_dir/config/logrotate/asterisk" /etc/logrotate.d/asterisk
php -l /srv/www/htdocs/agc/vicidial.php
php -l /srv/www/htdocs/agc/options.php
php -l /srv/www/htdocs/frcbd/customer_lookup.php
php -l /srv/www/htdocs/viciphone/viciphone.php
asterisk -rx 'dialplan reload'
asterisk -rx 'sip reload'
asterisk -rx 'moh reload'
fail2ban-client reload
apachectl -k graceful
"$repo_dir/crm/scripts/deploy.sh"
"$repo_dir/scripts/verify.sh"
