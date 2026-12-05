#!/usr/bin/env bash
set -euo pipefail

test -f /etc/frc-vicidial-crm.php
test "$(stat -c '%a' /etc/frc-vicidial-crm.php)" = '640'
for file in /opt/frc-vicidial-crm/*.php /srv/www/htdocs/crm/index.php; do php -l "$file" >/dev/null; done
mysql -N frc_vicidial_crm -e "SELECT COUNT(*) FROM crm_roles; SELECT COUNT(*) FROM crm_permissions;"
admin_user="$(mysql -N frc_vicidial_crm -e "SELECT ur.vicidial_user FROM crm_user_roles ur JOIN crm_roles r ON r.role_id=ur.role_id WHERE ur.active=1 AND r.role_key='super_admin' ORDER BY ur.assigned_at,ur.vicidial_user LIMIT 1")"
test -n "$admin_user"
test "$(mysql -N asterisk -e "SELECT access_recordings FROM vicidial_users WHERE user='$admin_user' LIMIT 1")" = '1'
getfacl -cp /var/spool/asterisk | grep -q '^user:wwwrun:--x$'
curl -fsS https://calling.frcbd.net/crm/ | grep -q 'FRC Command Center'
curl -fsSI https://calling.frcbd.net/crm/assets/app.css | grep -q '200 OK'
curl -fsS -o /dev/null -w '%{http_code}' 'https://calling.frcbd.net/crm/?api=dashboard' | grep -q '^200$\|^302$'
echo 'CRM verification passed'
