# Complete installation guide

## 1. Preconditions

Use a clean ViciBox 12.0.2 server with working DNS, HTTPS, MariaDB, Apache, Asterisk, and VICIdial cron jobs. Confirm the server IP in `/etc/astguiclient.conf`, `servers`, `phones`, and Asterisk before proceeding. Do not rerun `install.pl` blindly on a working server. Never invoke `ADMIN_update_server_ip.pl --version`.

Install required tools: `patch`, `sox`, `curl`, `php-curl`, `fail2ban`, and `logrotate`. Python 3.11 is needed only to regenerate speech.

## 2. Clone and secrets

Clone this repository to `/root/vicibox/src`. Copy `.env.example` to `.env`, set mode `0600`, and enter the new server IP/FQDN, DB connection, billing API URL/token, and SIP provider details. Rotate all credentials before reuse. Do not commit `.env`.

## 3. Baseline checks and backup

Run `asterisk -rx 'sip show registry'`, `asterisk -rx 'core show channels'`, `systemctl status mariadb apache2 asterisk fail2ban`, and confirm the `asterisk` database. Source `.env`, then run `scripts/backup.sh`. Copy the resulting backup off-server.

## 4. Database objects

Execute SQL in numeric order. The installer renders placeholders automatically.

1. `10_campaigns_groups_lists.sql`: creates INBOUND/OUTBOUND with their live dial method, prefix, forced recording, manual-dial and screen-label settings; creates lists 1000/1001; reassigns default lists 998/999; and creates the four colored queues with forced recording, their customer lookup URL and queue behavior. Automatic WEBFORM launch is `NONE` because the lookup is embedded.
2. `20_agents_phones.sql`: creates 25 phones/users and fresh numeric credentials. Save the final credential table securely. Review collisions and change any weak value.
3. `30_support_dispositions.sql`: adds 47 selectable SUPPORT outcomes. Global built-ins such as SALE, NI, CALLBK, A, B, DNC, DC, DEC, N/NA, DROP, and NEW are not duplicated.
4. `40_screen_labels.sql`: maps Customer ID, Package, Package Status, and Current Balance for INBOUND.
5. `50_ivr_did_carrier.template.sql`: creates the menu, six menu options, DID, and SIP carrier. Verify in Admin: 0 CALLCENTER, 1 MARKETING, 2 ADMINISTRATION, 3 TECHNICAL, timeout CALLCENTER, invalid CALLCENTER.
6. `60_internal_agent_chat.sql`: enables system/campaign internal chat and permits the AGENTS user group to chat across logged-in user groups.
7. `70_agent_visibility.sql`: enables agent-sidebar status duration and each agent's own call-log view for the AGENTS group.
8. `75_agent_pause_codes.sql`: enables mandatory pause-reason selection and adds BRK05, BRK10, BRK20, BRK30, BRK60, BRK90, LUNCH and MEET to both campaigns.
9. `80_sip_webrtc_webphones.template.sql`: creates `frm_webphone` and converts standard phones to embedded chan_sip WebRTC phones. Run the certificate sync first.

The installer deploys the FRC-branded VICIphone 3.0 under `/srv/www/htdocs/viciphone` and sets System Settings → Webphone URL to the local HTTPS endpoint. This avoids dependence on the hosted VICIphone logo and keeps the phone frontend version reproducible.

## Owner CRM

Run `crm/scripts/deploy.sh` after the core VICIdial setup. It creates the separate CRM schema and least-privilege database identities, installs private code outside the webroot, installs the `/crm` public entrypoint, generates `/etc/frc-vicidial-crm.php`, and bootstraps the highest eligible VICIdial administrator as Super Admin with native recording access. The script creates a timestamped backup before updates. Then run `crm/scripts/verify.sh` and test login and recording playback through HTTPS.

Verify that all active agents have `agent_choose_ingroups=1`. Agents select needed queues at login. INBOUND must remain `INBOUND_MAN`, auto dial level `1.0`, inbound enabled, with `manual_dial_override=ALLOW_ALL`, manual dial list 1000, dial prefix 9, and `omit_phone_code=Y`. This lets an INBOUND agent place a manual outbound call without disabling inbound queue delivery. OUTBOUND stays MANUAL level `0`, inbound disabled, with override `ALLOW_ALL`, manual dial list 1001, and the same prefix/phone-code behavior.

## 5. SIP carrier and NAT

Create carrier `BTCL096` in VICIdial Admin using `config/asterisk/sip-carrier.template.conf` after substituting credentials. Set context `trunkinbound`, qualify enabled, ulaw/alaw, direct media disabled, and registration only if required by the provider. Install the carrier dialplan from `config/asterisk/outbound-dialplan.template.conf`. It deliberately permits only prefix 9 plus an 11-digit national number beginning with 0. Set `servers.rebuild_conf_files=Y`, let `ADMIN_keepalive_ALL.pl` regenerate the file, reload the dialplan, and confirm the pattern appears under `vicidial-auto-external`. Confirm `sip show registry` says Registered and `sip show peer BTCL096` is reachable.

Replace placeholder PJSIP external media/signaling addresses with the real public IP, retain correct local networks, reload PJSIP only during a maintenance window, and verify no literal `SERVER_EXTERNAL_IP` remains.

## 6. IVR and audio

Install `frc-main-menu.wav` to `/var/lib/asterisk/sounds/` and `frc_broadband_hold.wav` to `/var/lib/asterisk/default/`, owned by `asterisk:asterisk`, mode `0644`. The default MOH class must point at `/var/lib/asterisk/default`. Reload dialplan and MOH. Test every digit, invalid input, and timeout. Both recordings use the same female voice. Source copy is under `assets/text`; regenerate with `scripts/generate_audio.sh`.

## 7. Branding

Back up every destination logo, then install `assets/logo/frc-vicidial-logo.png` as `vicidial_admin_web_logo.png` under the active `agc`, `vicidial`, `VERM`, and chat image directories. Preserve the master and original images. Gracefully reload Apache and hard-refresh browsers.

## 8. Billing integration

Create `/etc/vicidial-frcbd.php` from the example with root:www ownership and `0640`; the token must never be inside the webroot. Install `web/customer_lookup.php` to `/srv/www/htdocs/frcbd/`. It normalizes Bangladeshi numbers, validates current user/session/lead/phone against `vicidial_live_agents`, uses TLS verification and timeouts, escapes output, and keeps the token server-side.

Apply `patches/vicidial-agent-panel.patch` only to the matching stock VICIdial revision. If dry-run fails, manually port the marked FRC block. The card is responsive, draggable, minimizable, auto-collapses at disposition, does not scroll, and autofills the lead once. Caller names accept spaces or underscores. Values persist through VICIdial's normal updateLEAD request.

## 9. Fail2ban and logs

Install the supplied jail and replace the trusted IP. Ensure `/var/log/asterisk/messages` and `security` exist and Asterisk logger writes them. Install log rotation, test with `logrotate -d`, reload Fail2ban, verify the Asterisk jail, and confirm both TCP/UDP actions. Never whitelist broad public networks.

## 10. Final tests

Run `scripts/verify.sh`. Then test: phone registration; two simultaneous agent logins and two-way **CHAT INTERNAL** messaging; group selection; PAUSED then READY while a call waits; DID/DTMF/timeout; queue-to-agent bridge; no duplicate popup; lookup known/unknown/error; field autofill and DB persistence; minimize/drag/disposition; MOH; recording; disposition list; outbound manual dialing to an approved test number; correct outbound caller ID; Asterisk reload warnings; Fail2ban ban/unban; log rotation.

## 11. Rollback

Use the timestamped backup created before installation. Restore files with ownership/modes, restore only affected DB tables, reload Asterisk/Apache/Fail2ban, and retest. Do not restore `vicidial_live_agents` while agents are logged in. See `docs/OPERATIONS.md`.
