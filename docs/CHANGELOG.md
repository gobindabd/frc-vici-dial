# Implemented customization history

- Audited ViciBox/VICIdial services and repaired Asterisk Fail2ban logging.
- Added Asterisk `messages`/`security` rotation.
- Created 25 SIP phones and least-privilege agents.
- Created INBOUND and OUTBOUND campaigns; lists 998/999 were reassigned and lists 1000/1001 created.
- Created CALLCENTER, MARKETING, ADMINISTRATION, and TECHNICAL queues.
- Created registered SIP carrier, DID, Bangla call menu, timeout/invalid fallback, and corrected PJSIP external IP placeholders.
- Removed obsolete test phones that generated duplicate extension 102 warnings.
- Installed FRC logos across agent/admin/chat surfaces.
- Installed matching female Bangla IVR and regional MOH.
- Added secure billing lookup, inline draggable/minimizable agent card, duplicate-popup suppression, and lead autofill/persistence.
- Added 47 ISP support dispositions and preserved VICIdial global status semantics (`NEW`, `N`, `CALLBK`, etc.).
- Standardized inbound readiness: INBOUND_MAN level 1.0, group choice enabled for all normal agents.
- Enabled campaign-scoped manual outbound calls for INBOUND agents, using list 1000 without changing user-level permissions.
- Added reusable, documented SQL templates for creating campaigns/lists and VICIdial agents/SIP phones safely.
- Added the missing BTCL outbound carrier dialplan for restricted 11-digit national calls and ensured VICIdial regenerates its dialplan after carrier changes.
- Corrected manual dialing to omit the separate lead phone code, preventing malformed 13-digit extensions from stopping before Asterisk.
- Enabled VICIdial internal chat globally and for both campaigns, allowing all standard agents to chat across logged-in user groups.
- Enabled Agent Status View Time and Agent Call Log View for all 25 standard agents through the AGENTS user-group policy.
- Created chan_sip WebRTC template `frm_webphone` and converted all 25 standard phones to embedded SIP webphones with WSS/DTLS/ICE; PJSIP is explicitly not used for agents.
# 2026-08-10

- Enabled VICIdial's supported five-second WebRTC login delay so the agent conference call starts automatically after browser-phone registration.
- Self-hosted VICIphone 3.0 and replaced its stock VICIphone header with the FRC Broadband logo.
- Audited the VICIdial reporting/authentication schema and documented the separate admin CRM architecture and review-only CRM database proposal; no production schema was changed.
- Added mandatory BRK10, BRK20, LUNCH and MEET pause reasons to both native VICIdial campaigns for accurate break reporting.
- Added BRK30 as a mandatory selectable 30-minute break reason with a 1,800-second limit.
- Added BRK05 and BRK60 as mandatory selectable 5-minute and 60-minute break reasons.
- Added BRK90 as a mandatory selectable 90-minute break reason with a 5,400-second limit.
- Built and deployed the separate FRC Command Center owner CRM with secure VICIdial-admin authentication, responsive executive UI, live monitoring, agent/call/campaign/vendor reports, recording controls, attention center, settings, exports and audit logging.
- Enhanced the owner dashboard with responsive circular charts for connection quality, call direction and agent readiness plus improved inbound/outbound hourly bars.
- Completed the reproducible campaign and inbound-group SQL with the live dial prefix, recording policy, queue colors, fronter display and recording-override values instead of relying on database defaults.
- Allowed explicitly assigned CRM Super Admins to view complete customer phone numbers in live calls and call history while retaining VICIdial phone masking for every other role.
- Enabled mandatory `ALLFORCE` recording for INBOUND, OUTBOUND and all four inbound groups, and made forced recording the reusable campaign-template default.
- Enabled native VICIdial recording access for the CRM Super Admin during deployment, added verification for the permission, and fixed protected local MP3 resolution for VICIdial `-all.mp3` URL locations.
- Added customer mobile numbers to CRM recording rows through the indexed lead relationship, preserving Super Admin visibility and masking for other roles.
