#!/usr/bin/env bash
set -euo pipefail

test -f /etc/frc-vicidial-crm.php
test "$(stat -c '%a' /etc/frc-vicidial-crm.php)" = '640'
for file in /opt/frc-vicidial-crm/*.php /srv/www/htdocs/crm/index.php; do php -l "$file" >/dev/null; done
mysql -N frc_vicidial_crm -e "SELECT COUNT(*) FROM crm_roles; SELECT COUNT(*) FROM crm_permissions;"
curl -fsS https://calling.frcbd.net/crm/ | grep -q 'FRC Command Center'
curl -fsSI https://calling.frcbd.net/crm/assets/app.css | grep -q '200 OK'
curl -fsS -o /dev/null -w '%{http_code}' 'https://calling.frcbd.net/crm/?api=dashboard' | grep -q '^200$\|^302$'
echo 'CRM verification passed'
