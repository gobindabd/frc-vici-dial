# FRC VICIdial Admin CRM: environment audit and architecture

Status: implemented and deployed at `https://calling.frcbd.net/crm/`. This document remains the architecture and data-safety reference.

## 1. Existing technology stack

The production host is ViciBox 12.0.2 on openSUSE Leap 15.6. It runs Apache 2.4.58 with HTTPS, `mod_php`, rewrite, headers, expires and compression; PHP 8.2.26 with PDO MySQL, mysqli, cURL, JSON, mbstring, GD, ZIP and OPcache; MariaDB 10.11.9; Asterisk 18.26.1-vici; and VICIdial schema revision 4009. The server and PHP timezone are both Asia/Dhaka.

There is no existing application framework or Composer deployment in this repository. The CRM should therefore be a separate PHP 8.2 application at `/srv/www/htdocs/crm`, using PDO, server-rendered views plus small JSON endpoints. Bootstrap 5, Chart.js and any icons should be pinned and served locally. A Node process, Redis, WebSocket daemon and changes to VICIdial core are not required for the first release.

Current scale is small (28 VICIdial users, 101 agent-log rows, 47 total call-log rows and one active agent during inspection), but the design must remain index-led and paginated for future millions of rows. The root filesystem has ample space, but call recordings need separate retention/capacity monitoring.

## 2. VICIdial data-source map

| Feature | Primary tables | Important columns/use |
|---|---|---|
| Authentication/authorization | `vicidial_users`, `vicidial_user_groups`, `system_settings` | `active`, `user_level`, `view_reports`, `access_recordings`, `export_reports`, privacy flags, allowed/viewable groups, password mode |
| Live agents | `vicidial_live_agents`, `vicidial_users`, `phones` | status, pause code, state-change/call timestamps, campaign, extension, channel, conference, calls today |
| Live calls/queue | `vicidial_auto_calls`, `vicidial_live_agents`, `vicidial_conferences` | IN/OUT direction, stage/status, caller ID, channel, queue position, agent conference |
| Login/logout | `vicidial_user_log` | indexed event date/user, LOGIN/LOGOUT, campaign, extension, session |
| Agent time/performance | `vicidial_agent_log` and archive | indexed event time/user; pause, wait, talk, disposition and dead seconds; status/sub-status |
| Outbound history | `vicidial_log` and archive | indexed call date, lead ID, user, campaign, outcome, duration, number |
| Inbound history | `vicidial_closer_log` and archive | indexed call date/user/campaign/number/unique ID; queue seconds, outcome and duration |
| DID routing/history | `vicidial_did_log`, `vicidial_inbound_dids` | DID/extension, route, channel and caller metadata |
| Recording search | `recording_log`, archive and `vicidial_list` | indexed ID/user/lead/vicidial ID/filename; customer mobile, location and duration |
| Campaign monitor | `vicidial_campaigns`, `vicidial_hopper`, call logs, live tables | dial level, method, recording policy, live agents/calls, hopper and daily outcomes |
| Carrier quality | `vicidial_server_carriers`, `vicidial_carrier_log` and archive, `vicidial_carrier_hour_counts` | configured carrier, dial/answer time, dial status, SIP cause/reason, hourly counts |
| System health | `servers`, `server_updater` | heartbeat, Asterisk/server activity, channels, CPU idle, disk and uptime |

Historical queries must union the live and matching `_archive` table only for the selected date range. No endpoint may scan an entire log table. Use half-open date predicates (`>= start AND < end`), indexed agent/date predicates, stable keyset pagination where practical, and a hard maximum range for interactive reports.

### Current production observations

- `pass_hash_enabled=0`; current VICIdial passwords are legacy plaintext values of 5–9 characters. The CRM must never copy or log them. Enabling VICIdial password hashing is recommended as a separate, planned VICIdial security change.
- The selected active owner administrator receives `access_recordings=1` when assigned the CRM Super Admin role. Playback still requires the CRM `recordings.play` permission and is streamed through the protected application endpoint.
- The 25 AGENTS users are level 1 and must never be able to enter the CRM.
- `vicidial_user_log` contains LOGIN/LOGOUT events. Fine-grained READY/PAUSE/CALL/DISPO time comes from `vicidial_agent_log`, not a nonexistent `vicidial_agent_time_log` table.
- Only `BTCL096` is active. Carrier logging is enabled, but current carrier-log channels are `Local/...`, so carrier identity cannot safely be inferred from the channel alone.
- Recording was initially empty during inspection. INBOUND, OUTBOUND and all four inbound groups now use `ALLFORCE`; completed connected agent calls should populate `recording_log` and the recording directories.
- Existing useful indexes cover the normal date/user/live lookups. No core index change is proposed now. Slow-query evidence must precede any future index proposal.

## 3. Proposed application architecture

Use a front controller and explicit layers:

```text
crm/
├── public/
│   ├── index.php
│   ├── assets/{css,js,img,vendor}/
│   └── .htaccess
├── src/
│   ├── Auth/              # VICIdial auth adapter, session, CSRF, RBAC
│   ├── Controller/        # HTML page controllers
│   ├── Api/               # versioned JSON endpoints
│   ├── Repository/        # prepared read-only VICIdial queries
│   ├── Service/           # metrics, timelines, vendors, recordings, exports
│   ├── Security/          # validation, masking, rate limiting, audit
│   ├── Support/           # database, clock, pagination, response helpers
│   └── View/              # layouts and escaped templates
├── config/
│   ├── permissions.php
│   └── routes.php
├── database/
│   ├── schema.sql
│   └── rollback.sql
├── bin/                   # CLI-only summary/alert/health collectors
├── tests/{Unit,Integration}/
└── README.md
```

Production secrets live in `/etc/frc-vicidial-crm.php` with `root:www` ownership and mode `0640`, never in the repository or document root. Use two database identities: a read-only account limited to selected `asterisk` tables, and a separate read/write account limited to the CRM database. The application should not use VICIdial's broad `cron` database credentials.

The UI is a responsive sidebar/topbar layout with reusable KPI cards, accessible status badges, server-side tables, Chart.js visualizations, light/dark theme and a full-screen wallboard. Charts consume the same versioned JSON metrics endpoints as tables; presentation logic must not contain SQL.

## 4. CRM-owned database

The deployed application uses a separate `frc_vicidial_crm` database. Production DDL is maintained in `crm/database/schema.sql`; the original reviewed proposal remains in `docs/CRM_DATABASE_PROPOSAL.sql`. It does not alter VICIdial tables.

Required tables:

- `crm_roles`, `crm_permissions`, `crm_role_permissions`, `crm_user_roles`: CRM authorization keyed to an existing VICIdial username; no passwords.
- `crm_settings`: typed application settings and thresholds.
- `crm_alert_rules`, `crm_alert_events`: configurable thresholds and alert lifecycle.
- `crm_vendor_mappings`: explicit, auditable rules mapping channel/caller code/server/carrier metadata to a vendor.
- `crm_vendor_rates`: optional prefix/rate/increment/effective-date billing rules.
- `crm_audit_log`: append-only security and sensitive-action events.
- `crm_login_attempts`: login throttling without modifying VICIdial counters.
- `crm_system_samples`: safe CLI-collected server metrics.
- `crm_agent_daily_summary`, `crm_vendor_hourly_summary`: optional generated summaries for long-range reports.

Impact: a small separate database with no VICIdial table or call-flow impact. Rollback: revoke CRM accounts and drop only `frc_vicidial_crm`; `crm/database/rollback.sql` contains the exact statement. The schema was reviewed and deployed after explicit owner approval.

## 5. Authentication and permissions

The login form posts only over HTTPS. The authentication adapter queries one active `vicidial_users` row with a prepared statement and applies VICIdial's current password mode:

1. In current legacy mode, compare the submitted password to the existing `pass` using constant-time comparison. Never return, cache, copy, audit or log either value.
2. When VICIdial hashing is enabled later, validate `pass_hash` through a compatible reviewed adapter; do not silently fall back to plaintext.
3. Require `active='Y'`, `api_only_user='0'`, `user_level>=7`, `view_reports='1'`, and an allowed CRM role. Level-1 agents are rejected.
4. Apply VICIdial privacy fields (`admin_hide_phone_data`, `admin_hide_lead_data`), viewable groups/campaigns, `access_recordings`, and `export_reports` on every relevant request. The explicitly assigned owner CRM `super_admin` role may view full phone numbers; other roles continue to follow `admin_hide_phone_data`.

Suggested roles are Super Admin, Admin, Supervisor and Read-only Management. The role mapping restricts existing VICIdial privileges; it never elevates beyond them. Bootstrap the existing level-9 admin as Super Admin only when the schema is approved.

On success, regenerate the PHP session ID and store only username, role, permission snapshot, issue time and last activity. Cookies are `Secure`, `HttpOnly`, `SameSite=Strict`; absolute and idle timeouts are enforced. CSRF tokens protect every state-changing route. Login is throttled by IP plus username, errors are generic, and all login outcomes are audited without credentials.

## 6. Real-time monitoring strategy

Use authenticated AJAX polling, which fits Apache/mod_php and the current VICIdial model:

- Live KPI/agents/calls: every 3–5 seconds, selecting only required columns from compact live/MEMORY tables.
- Campaign/server summaries: every 10–15 seconds.
- Historical dashboard aggregates: server cache for 30–60 seconds; invalidate by time bucket, not every browser.
- Pause/resume polling when the tab is hidden; use `ETag`/revision timestamps so unchanged payloads are small.
- One endpoint returns one coherent snapshot timestamp in Asia/Dhaka. Durations are calculated from server time, never browser time.

Do not hold PHP processes open with WebSockets or server-sent events in the first release. A dedicated push service is justified only if polling load becomes measurable.

Live status mapping uses `vicidial_live_agents.status`, `pause_code`, `comments`, `last_state_change`, call timestamps and heartbeat age. `READY`, `INCALL`, `PAUSED`, `DISPO` and disconnected states must be derived explicitly. BRK05, BRK10, BRK20, BRK30, BRK60 and BRK90 map to BREAK, LUNCH maps to LUNCH, and MEET maps to MEETING. Stale `last_update_time` becomes DEAD/disconnected after a configurable threshold.

## 7. Recording access strategy

Search recording metadata by indexed date/user/lead/call identifiers with pagination. The browser receives an opaque signed recording ID, never `location` or a filesystem path.

`GET /crm/api/v1/recordings/{token}/stream` must:

1. Require an authenticated session and `recordings.play` plus VICIdial `access_recordings=1`.
2. Verify the signed, expiring token and load that exact recording row by primary key.
3. Resolve and `realpath()` the file beneath an allowlisted recording root; reject symlinks outside it, traversal, unsupported extensions and missing files.
4. Support validated HTTP byte ranges for HTML5 seek/pause while setting `Content-Disposition: inline`, `nosniff`, private/no-store caching and a fixed audio MIME allowlist.
5. Require a separate `recordings.download` permission for attachment responses.
6. Audit play/download by username and recording ID, never by filesystem path.

Remote recording URLs, if introduced, must be HTTPS and host-allowlisted; do not implement a generic URL proxy. Current recordings are resolved only from allowlisted local recording roots and streamed through authenticated PHP.

On ViciBox, `/var/spool/asterisk` is not traversable by Apache by default. Deployment applies an execute-only ACL for `wwwrun` on that parent. It does not grant directory listing or write permission; recording files remain protected behind the authenticated stream route.

## 8. Vendor identification and usage

Treat `vicidial_server_carriers.carrier_id` as configuration and `vicidial_carrier_log` as quality evidence. Current carrier logs do not contain `carrier_id`, and their Local channels are insufficient for automatic identity. Use layered, explicit attribution:

1. Exact carrier ID/channel technology rule when a real trunk channel contains it.
2. Server + dialplan/caller-code pattern configured in `crm_vendor_mappings`.
3. DID's `did_carrier_description` for inbound attribution when configured.
4. Otherwise label the call `UNMAPPED`; never silently assign a vendor.

Join calls through stable `uniqueid`, `caller_code` or lead/call time only where verified. Calculate calls, answers, failures, minutes, ASR and ACD from carrier-log outcomes. Peak concurrency requires an interval sweep over call start/end data; cache hourly results. Rates use longest-prefix match plus effective dates and ceiling billing increments. Costs remain estimates and must show the matched rate/version.

The first implementation should ship with an explicit BTCL096 mapping proposal and a diagnostic page listing unmapped calls. Validate it against Asterisk dial events before using it for billing.

## 9. Security and performance baseline

- PDO prepared statements only; no dynamic identifiers except strict allowlists.
- Escape HTML by default, JSON-encode safely, add CSP, frame restrictions, Referrer-Policy, Permissions-Policy and `nosniff` headers.
- Validate all enums, identifiers, dates, sort keys, limits and page cursors server-side.
- Default reports to today, cap interactive ranges and row counts, and make large exports asynchronous.
- CSV exports prevent spreadsheet-formula injection. XLSX can use a pinned PhpSpreadsheet dependency later; PDF is a later optional module.
- Store audit logs append-only from the app; redact phone numbers according to VICIdial privacy controls.
- Web code never executes shell commands or connects to Asterisk Manager. A root-owned CLI collector may write allowlisted metrics to `crm_system_samples`; the web user only reads them.
- Use existing indexes first. Review `EXPLAIN` and slow-query evidence before proposing any core index; never add one automatically.

## 10. Delivery phases and status

1. **Foundation — deployed:** separate DDL, least-privilege DB identities, application structure, local assets, external configuration, security headers, authentication, RBAC, sessions, CSRF, throttling and audit.
2. **Live monitoring — deployed:** owner KPIs, Live Agents, Live Calls, Campaign Monitor and five-second polling with privacy masking.
3. **Agent reporting — deployed:** individual agent view, timeline, date ranges, break/lunch mapping, performance and disposition time.
4. **Calls and recordings — deployed:** unified inbound/outbound history, indexed search, recording search and permission-controlled range streaming. Actual content depends on VICIdial recording policy and data.
5. **Vendor analytics — deployed baseline:** BTCL usage, attempts, answers, failures, minutes, ASR and ACD. Multi-vendor mapping and cost require actual additional vendors/rates.
6. **Operations — deployed baseline:** database-sourced server health and attention rules for stale agents, over-limit breaks and long calls; web code executes no shell commands.
7. **Exports and hardening — deployed baseline:** protected CSV, integration/security checks, backups and deployment runbook. XLSX/PDF and scheduled delivery remain optional extensions.

### Post-deployment decisions

Decide whether to enable VICIdial password hashing as its own controlled project. Decide whether LUNCH and MEET need enforced limits. Decide which management roles receive recording playback access and define recording retention before storage grows. Add verified mapping/rates before introducing another vendor or treating calculated costs as billable totals.
