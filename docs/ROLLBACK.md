# Rollback

1. Stop accepting new calls and log agents out.
2. Save a new incident-state backup before restoring anything.
3. Restore `/srv/www/htdocs/agc/vicidial.php` and `/srv/www/htdocs/frcbd/customer_lookup.php` from the pre-install backup.
4. Restore logos/audio only if branding/audio is the failing component.
5. Restore affected DB tables from `vicidial.sql`; avoid restoring unrelated tables. Never restore `vicidial_live_agents` as configuration.
6. Restore Asterisk/Fail2ban/logrotate files with original ownership and mode.
7. Run `apachectl -t`, `php -l`, `asterisk -rx 'dialplan reload'`, `asterisk -rx 'moh reload'`, and `fail2ban-client reload`.
8. Re-run the validation checklist and place one controlled inbound test call before reopening service.
