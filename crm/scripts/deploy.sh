#!/usr/bin/env bash
set -euo pipefail

repo_dir="$(cd "$(dirname "$0")/../.." && pwd)"
test "$(id -u)" -eq 0 || { echo 'Run as root'; exit 1; }
command -v mysql >/dev/null
command -v php >/dev/null
command -v setfacl >/dev/null

backup_dir="/root/vicibox/backups/crm-$(date +%Y%m%d-%H%M%S)"
mkdir -p "$backup_dir"
if mysql -N -e "SELECT SCHEMA_NAME FROM information_schema.SCHEMATA WHERE SCHEMA_NAME='frc_vicidial_crm'" | grep -q .; then
  mysqldump frc_vicidial_crm > "$backup_dir/frc_vicidial_crm.sql"
else
  touch "$backup_dir/CRM_DATABASE_NOT_PRESENT"
fi
test -d /srv/www/htdocs/crm && cp -a /srv/www/htdocs/crm "$backup_dir/web.previous"
test -d /opt/frc-vicidial-crm && cp -a /opt/frc-vicidial-crm "$backup_dir/app.previous"
test -f /etc/frc-vicidial-crm.php && cp -a /etc/frc-vicidial-crm.php "$backup_dir/config.previous.php"

if ! mysql -N -e "SELECT TABLE_NAME FROM information_schema.TABLES WHERE TABLE_SCHEMA='frc_vicidial_crm' AND TABLE_NAME='crm_roles'" | grep -q .; then
  mysql < "$repo_dir/crm/database/schema.sql"
fi

read_password="$(openssl rand -hex 24)"
app_password="$(openssl rand -hex 24)"
if test -f /etc/frc-vicidial-crm.php; then
  read_password="$(php -r '$c=require "/etc/frc-vicidial-crm.php"; echo $c["vicidial_password"];')"
  app_password="$(php -r '$c=require "/etc/frc-vicidial-crm.php"; echo $c["crm_password"];')"
fi

mysql -e "CREATE USER IF NOT EXISTS 'frc_crm_read'@'localhost' IDENTIFIED BY '$read_password'; ALTER USER 'frc_crm_read'@'localhost' IDENTIFIED BY '$read_password';"
for table in system_settings vicidial_users vicidial_user_groups vicidial_list phones vicidial_live_agents vicidial_agent_log vicidial_agent_log_archive vicidial_log vicidial_log_archive vicidial_closer_log vicidial_closer_log_archive recording_log recording_log_archive vicidial_auto_calls vicidial_conferences vicidial_campaigns vicidial_hopper vicidial_inbound_groups vicidial_inbound_dids vicidial_did_log vicidial_server_carriers vicidial_carrier_log vicidial_carrier_log_archive vicidial_carrier_hour_counts servers server_updater; do
  mysql -e "GRANT SELECT ON asterisk.$table TO 'frc_crm_read'@'localhost';"
done
mysql -e "CREATE USER IF NOT EXISTS 'frc_crm_app'@'localhost' IDENTIFIED BY '$app_password'; ALTER USER 'frc_crm_app'@'localhost' IDENTIFIED BY '$app_password'; GRANT SELECT,INSERT,UPDATE,DELETE ON frc_vicidial_crm.* TO 'frc_crm_app'@'localhost'; FLUSH PRIVILEGES;"

admin_user="$(mysql -N asterisk -e "SELECT user FROM vicidial_users WHERE active='Y' AND api_only_user='0' AND user_level>=7 AND view_reports='1' ORDER BY user_level DESC,user_id LIMIT 1")"
test -n "$admin_user" || { echo 'No eligible VICIdial administrator found'; exit 1; }
# The CRM Super Admin must also hold VICIdial's native recording permission.
# The stream endpoint requires both layers; this grants only the selected owner.
mysql asterisk -e "UPDATE vicidial_users SET access_recordings='1' WHERE user='$admin_user' LIMIT 1;"
mysql frc_vicidial_crm -e "INSERT INTO crm_user_roles (vicidial_user,role_id,active,assigned_by)
  SELECT '$admin_user',role_id,1,'SYSTEM' FROM crm_roles WHERE role_key='super_admin'
  ON DUPLICATE KEY UPDATE role_id=VALUES(role_id),active=1;"

install -d -o root -g www -m 0750 /opt/frc-vicidial-crm
install -o root -g www -m 0640 "$repo_dir"/crm/src/*.php /opt/frc-vicidial-crm/
install -d -o root -g www -m 0755 /srv/www/htdocs/crm/assets
install -o root -g www -m 0644 "$repo_dir/crm/public/index.php" /srv/www/htdocs/crm/index.php
install -o root -g www -m 0644 "$repo_dir"/crm/public/assets/* /srv/www/htdocs/crm/assets/

# Apache streams authenticated local recordings through PHP. Grant its service
# account traverse-only access to the protected Asterisk spool parent; files
# remain read-only and the parent directory cannot be listed by wwwrun.
setfacl -m u:wwwrun:--x /var/spool/asterisk

umask 0077
sed -e "s/'READ_CHANGE_ME'/'$read_password'/" \
    -e "s/'APP_CHANGE_ME'/'$app_password'/" \
    "$repo_dir/crm/config/crm.php.example" > /etc/frc-vicidial-crm.php
chown root:www /etc/frc-vicidial-crm.php
chmod 0640 /etc/frc-vicidial-crm.php

php -l /opt/frc-vicidial-crm/bootstrap.php
for file in /opt/frc-vicidial-crm/*.php /srv/www/htdocs/crm/index.php; do php -l "$file" >/dev/null; done
apachectl -t
echo "CRM deployed. Backup: $backup_dir"
