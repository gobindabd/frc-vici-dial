# Operations and troubleshooting

- A queued call will not reach an agent unless the live status is READY or CLOSER, the campaign is INBOUND, and `closer_campaigns` contains the selected group.
- New logins start PAUSED by design; the agent must become active. INBOUND_MAN requires auto dial level 1.0.
- Internal chat requires all three controls: `system_settings.allow_chats=1`, the logged-in campaign `allow_chats=Y`, and the user's group `agent_allowed_chat_groups` containing the target group or `--ALL-GROUPS--`. Agents must log out/in after permission changes, and only other logged-in users appear.
- Status duration and call-log visibility are inherited from the `AGENTS` user group (`agent_status_view_time=Y`, `agent_call_log_view=Y`). Keep individual `agent_call_log_view_override=DISABLED` unless a deliberate exception is required.
- INBOUND and OUTBOUND require a pause reason: BRK05/BRK10/BRK20/BRK30/BRK60/BRK90 are limited to 300/600/1200/1800/3600/5400 seconds, while LUNCH and MEET currently have no automatic limit. With `agent_pause_codes_active=FORCE`, the selection appears when an agent pauses. Agents must log out/in after this policy changes.
- Agent phones are SIP WebRTC (`protocol=SIP`, `is_webphone=Y`, template `frm_webphone`). An offline browser is UNREACHABLE by design. After login it must register over WSS and become reachable; never troubleshoot these as PJSIP endpoints.
- `/srv/www/htdocs/agc/options.php` sets `webphone_call_seconds=5`, so VICIdial waits briefly for WebRTC registration and calls the agent conference automatically. **Call Agent Again** is only a recovery action.
- INBOUND agents can place manual outbound calls because the campaign uses `manual_dial_override=ALLOW_ALL`. They should pause before dialing if they must not receive a queued inbound call. The generated manual lead is stored in list 1000.
- If manual dialing immediately returns DC without a carrier INVITE, confirm `vicidial_server_carriers.dialplan_entry` is populated, set the server `rebuild_conf_files` flag to `Y`, run/wait for `ADMIN_keepalive_ALL.pl`, reload the dialplan, and verify `_90XXXXXXXXXX` exists in `vicidial-auto-external`. Do not hand-edit generated `extensions-vicidial.conf`.
- If there is no Asterisk dialplan hit, inspect `vicidial_dial_log.extension`. It must be `9` plus the complete 11-digit national number. A value such as `9101720039748` means VICIdial also prepended `phone_code=1`; set the campaign `omit_phone_code=Y`, clear only verified orphaned `vicidial_auto_calls`, and have the agent finish/log out and back in before retrying.
- A separate customer popup means an inbound group's `get_call_launch` reverted to WEBFORM; set it to NONE.
- If the inline card is stale, finish the call, log out/in, and hard-refresh. Gracefully reload Apache after PHP changes.
- `STATUS` blank with a registered phone usually indicates old browser code or a PAUSED session, not trunk failure.
- Duplicate extension warnings mean duplicate phone/dialplan entries. Resolve the database source rather than repeatedly editing generated config.
- Back up before upgrades; upstream `install.pl` can overwrite `agc/vicidial.php`. Reapply/port the patch after validating against the new revision.
- The owner CRM lives separately: private PHP in `/opt/frc-vicidial-crm`, public entrypoint/assets in `/srv/www/htdocs/crm`, secrets in `/etc/frc-vicidial-crm.php`, and application data in `frc_vicidial_crm`. Deploy with `crm/scripts/deploy.sh`; verify with `crm/scripts/verify.sh`. Do not grant its read account write access to `asterisk`.
- CRM recording playback additionally requires the VICIdial user's `access_recordings=1`. The current application must continue to deny playback when VICIdial denies it.
- Rotate the billing token and SIP password periodically. Review Git history and secret-scanner results before publishing.
