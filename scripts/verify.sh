#!/usr/bin/env bash
set -euo pipefail
repo_dir="$(cd "$(dirname "$0")/.." && pwd)"
test -f "$repo_dir/.env" && { set -a; source "$repo_dir/.env"; set +a; }
php -l /srv/www/htdocs/agc/vicidial.php
php -l /srv/www/htdocs/frcbd/customer_lookup.php
asterisk -rx 'sip show registry'
asterisk -rx 'moh show files'
asterisk -rx 'dialplan show HELPDESK_IVR'
fail2ban-client status asterisk
logrotate -d /etc/logrotate.d/asterisk >/dev/null
MYSQL_PWD="${DB_PASS:?}" mysql -h "${DB_HOST:-localhost}" -u "${DB_USER:?}" "${DB_NAME:-asterisk}" -e \
 "SELECT campaign_id,active,dial_method,auto_dial_level,screen_labels FROM vicidial_campaigns WHERE campaign_id IN ('INBOUND','OUTBOUND'); SELECT group_id,active,get_call_launch FROM vicidial_inbound_groups WHERE group_id IN ('CALLCENTER','MARKETING','ADMINISTRATION','TECHNICAL'); SELECT COUNT(*) support_dispositions FROM vicidial_campaign_statuses WHERE campaign_id='INBOUND' AND category='SUPPORT';"
