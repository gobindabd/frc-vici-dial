#!/usr/bin/env bash
set -euo pipefail
repo_dir="$(cd "$(dirname "$0")/.." && pwd)"
test -f "$repo_dir/.env" && { set -a; source "$repo_dir/.env"; set +a; }
php -l /srv/www/htdocs/agc/vicidial.php
php -l /srv/www/htdocs/agc/options.php
grep -Eq "webphone_call_seconds[[:space:]]*=[[:space:]]*'5'" /srv/www/htdocs/agc/options.php
php -l /srv/www/htdocs/frcbd/customer_lookup.php
php -l /srv/www/htdocs/viciphone/viciphone.php
test "$(identify -format '%wx%h' /srv/www/htdocs/viciphone/images/wp_logo.png)" = '232x42'
curl -fsS "https://${PUBLIC_FQDN:?}/viciphone/viciphone.php" -H "Referer: https://${PUBLIC_FQDN}/agc/vicidial.php" | grep -q 'id="logo_img"'
asterisk -rx 'sip show registry'
asterisk -rx 'sip show peer 100'
asterisk -rx 'moh show files'
asterisk -rx 'dialplan show HELPDESK_IVR'
asterisk -rx 'dialplan show vicidial-auto-external' | grep -q '_90XXXXXXXXXX'
asterisk -rx 'dialplan show 100@vicidial-auto-phones' | grep -q 'Dial(SIP/100'
fail2ban-client status asterisk
logrotate -d /etc/logrotate.d/asterisk >/dev/null
"$repo_dir/crm/scripts/verify.sh"
MYSQL_PWD="${DB_PASS:?}" mysql -h "${DB_HOST:-localhost}" -u "${DB_USER:?}" "${DB_NAME:-asterisk}" -e \
 "SELECT allow_chats AS system_chat,default_webphone,webphone_url FROM system_settings; SELECT protocol,is_webphone,template_id,COUNT(*) webphones FROM phones WHERE active='Y' AND user_group='AGENTS' GROUP BY protocol,is_webphone,template_id; SELECT campaign_id,active,dial_method,auto_dial_level,dial_prefix,omit_phone_code,manual_dial_override,manual_dial_list_id,allow_chats,agent_pause_codes_active,screen_labels FROM vicidial_campaigns WHERE campaign_id IN ('INBOUND','OUTBOUND'); SELECT campaign_id,pause_code,pause_code_name,time_limit FROM vicidial_pause_codes WHERE campaign_id IN ('INBOUND','OUTBOUND') ORDER BY campaign_id,pause_code; SELECT user_group,agent_status_viewable_groups,agent_status_view_time,agent_call_log_view,agent_allowed_chat_groups FROM vicidial_user_groups WHERE user_group='AGENTS'; SELECT carrier_id,active,LENGTH(dialplan_entry) dialplan_bytes FROM vicidial_server_carriers WHERE carrier_id='BTCL096'; SELECT group_id,active,get_call_launch FROM vicidial_inbound_groups WHERE group_id IN ('CALLCENTER','MARKETING','ADMINISTRATION','TECHNICAL'); SELECT COUNT(*) support_dispositions FROM vicidial_campaign_statuses WHERE campaign_id='INBOUND' AND category='SUPPORT';"
