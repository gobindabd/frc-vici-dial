# Maintainer/Codex handoff

Target: ViciBox 12.0.2, VICIdial 2.14, Asterisk, Apache/mod_php, MariaDB database `asterisk`.

Read `docs/INSTALL.md` before changing a server. Always back up affected DB tables and files. Never run `ADMIN_update_server_ip.pl --version`; that script has no version mode and can mutate server addresses. Prefer VICIdial DB/admin-supported configuration and reload only the needed subsystem.

Custom behavior:

1. DID enters `HELPDESK_IVR`.
2. Digits 0/1/2/3 route to CALLCENTER/MARKETING/ADMINISTRATION/TECHNICAL; timeout and invalid route to CALLCENTER.
3. Agents use campaign `INBOUND`, dial method `INBOUND_MAN`, auto dial level `1.0`, choose inbound groups at login, and may manually dial outbound through campaign override `ALLOW_ALL` using list 1000.
4. `/frcbd/customer_lookup.php` validates live agent/session/lead/phone before calling billing with a server-side token.
5. The patch embeds a responsive, draggable, minimizable card; it suppresses duplicate WEBFORM popups and autofills/saves customer name, ID, package, status, and balance.
6. Field mapping: CallerName → first/last, CallerID → vendor_lead_code, PackageName → address1, PackageStatus → address2, balance → city. INBOUND screen labels rename these fields.
7. IVR and MOH use the same `bn-BD-NabanitaNeural` voice.
8. Manual outbound calls use prefix 9 and generated pattern `_90XXXXXXXXXX`; the route strips the prefix and sends the national number through `SIP/BTCL096`. The database carrier entry is authoritative—never hand-edit generated `extensions-vicidial.conf`.
9. INBOUND and OUTBOUND must use `omit_phone_code=Y` because agents enter complete 11-digit national numbers. Diagnose no-console attempts through `vicidial_dial_log.extension` before changing Asterisk.
10. Internal chat requires global `allow_chats=1`, campaign `allow_chats=Y`, and `AGENTS.agent_allowed_chat_groups=' --ALL-GROUPS-- '`. It is internal staff chat, not customer web chat.
11. The AGENTS group owns visibility policy: `agent_status_view_time=Y` and `agent_call_log_view=Y`; leave per-user call-log overrides disabled unless explicitly requested.
12. All standard agent phones are chan_sip WebRTC: `protocol=SIP`, `is_webphone=Y`, template `frm_webphone`. Never convert them to PJSIP. Sync certificates into `/etc/asterisk/keys` after ACME renewal.
13. System Webphone URL must use the local FRC-branded VICIphone at `https://PUBLIC_FQDN/viciphone/viciphone.php`; preserve upstream license/commit metadata when updating it.
14. The owner CRM is deployed separately at `/crm`: never alter core VICIdial tables for it. Use the `frc_crm_read` read-only VICIdial account, `frc_crm_app` for the separate CRM database, `/opt/frc-vicidial-crm` for private code, and `/etc/frc-vicidial-crm.php` for secrets.
15. Native pause-code mapping is BRK05/BRK10/BRK20/BRK30/BRK60/BRK90 → BREAK, LUNCH → LUNCH, MEET → MEETING. Both campaigns use `agent_pause_codes_active=FORCE`; timed breaks enforce 300/600/1200/1800/3600/5400-second limits.
16. Recording is mandatory: INBOUND, OUTBOUND, CALLCENTER, MARKETING, ADMINISTRATION and TECHNICAL use `ALLFORCE`. Do not downgrade recording without explicit approval; monitor storage and `recording_log`.
17. CRM recording playback requires both `recordings.play` and VICIdial `access_recordings=1`. `crm/scripts/deploy.sh` grants the native flag only to the selected CRM Super Admin; the endpoint resolves files beneath allowlisted local roots.
18. The CRM deploy applies `user:wwwrun:--x` ACL to `/var/spool/asterisk` so Apache can traverse to `monitorDONE`; do not replace it with broad spool permissions.

After changes run `scripts/verify.sh`. Scan for secrets before every commit.

The owner requires every requested change to be reflected in `README.md` and the relevant source/templates, validated, committed, and pushed to `origin/main`. Back up before modifying production. Do not finish a change with an uncommitted working tree or an unpushed commit unless GitHub access is blocked; if blocked, report the exact local commit and reason.

For one-off campaign/list or user/phone creation, start from `sql/templates/` and follow `docs/SQL_RECIPES.md`. Preserve placeholders in Git; rendered SQL with live credentials belongs outside the repository.
