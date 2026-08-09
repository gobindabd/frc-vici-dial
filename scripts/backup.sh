#!/usr/bin/env bash
set -euo pipefail
repo_dir="$(cd "$(dirname "$0")/.." && pwd)"
stamp="$(date +%Y%m%d-%H%M%S)"
backup_dir="$repo_dir/backups/$stamp"
mkdir -p "$backup_dir"
: "${DB_HOST:?}" "${DB_NAME:?}" "${DB_USER:?}" "${DB_PASS:?}"
MYSQL_PWD="$DB_PASS" mysqldump -h "$DB_HOST" -u "$DB_USER" "$DB_NAME" \
  vicidial_campaigns vicidial_lists vicidial_inbound_groups vicidial_inbound_dids \
  vicidial_call_menu vicidial_campaign_statuses vicidial_screen_labels phones vicidial_users \
  > "$backup_dir/vicidial.sql"
for file in /srv/www/htdocs/agc/vicidial.php /srv/www/htdocs/agc/options.php /srv/www/htdocs/frcbd/customer_lookup.php /etc/asterisk/pjsip.conf /etc/fail2ban/jail.d/asterisk.local /etc/logrotate.d/asterisk; do
  test -e "$file" && cp -a --parents "$file" "$backup_dir"
done
echo "$backup_dir"
