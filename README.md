# FRC VICIdial deployment kit

Reproducible configuration for the customized ViciBox 12.0.2 / VICIdial installation. It includes the BTCL-style SIP trunk template, inbound DID and Bangla IVR, inbound/outbound campaigns, four business queues, 25 phones and agents, support dispositions, FRC branding, matching female IVR/MOH audio, Fail2ban/log rotation, and the secure billing lookup embedded in the agent panel.

Manual outbound calls use campaign access prefix `9`. The restricted carrier route accepts `9` followed by an 11-digit Bangladeshi national number beginning with `0`, strips only the prefix, sets the approved SIP DID as caller ID, and dials through `BTCL096`. For example, an agent enters `01720039748`; Asterisk receives `901720039748` and sends `01720039748` to the carrier.

Both campaigns set `omit_phone_code=Y`. This is required because agents enter the complete national number: otherwise VICIdial prepends the lead's separate phone code and constructs an invalid extension such as `9101720039748`, which never reaches the Asterisk route.

VICIdial internal chat is enabled globally and on both campaigns. Members of the `AGENTS` user group can discover and chat with logged-in users across all user groups through the **CHAT INTERNAL** panel. This enables staff chat only; no public/customer web-chat endpoint is configured.

The `AGENTS` group also has **Agent Status View Time** and **Agent Call Log View** set to `Y`. All current and future standard agents inherit both permissions; individual call-log overrides remain `DISABLED` so the group policy stays authoritative.

INBOUND and OUTBOUND use mandatory native VICIdial pause reasons: 5-minute (`BRK05`), 10-minute (`BRK10`), 20-minute (`BRK20`), 30-minute (`BRK30`), 60-minute (`BRK60`) and 90-minute (`BRK90`) breaks, plus lunch (`LUNCH`) and meeting (`MEET`). The timed breaks enforce automatic limits.

Every inbound and outbound agent call is recorded with VICIdial `ALLFORCE`. The same forced policy is applied to all four inbound groups so queue overrides cannot disable campaign recording.

All 25 standard phones are embedded SIP WebRTC phones. They deliberately use `chan_sip` protocol `SIP`—not PJSIP—with configuration template `frm_webphone`, WSS on TCP 8089, DTLS-SRTP/ICE, RTP 10000–20000, and Opus/ulaw/alaw. See [docs/WEBRTC.md](docs/WEBRTC.md) for certificate renewal, browser permissions, testing, and troubleshooting.
The agent screen waits five seconds for the embedded phone to register and then calls the agent conference automatically; normal logins do not require **Call Agent Again**.
The Webphone URL uses the repository's locally hosted VICIphone 3.0 with the FRC Broadband header logo.

Start with [docs/INSTALL.md](docs/INSTALL.md). Never commit `.env` or production credentials.

The separate owner/admin monitoring and reporting CRM is deployed at `https://calling.frcbd.net/crm/`. It provides a chart-rich executive dashboard, live agents/calls, campaign monitor, agent reporting/timelines, call history, protected recordings, vendor analytics, system health, attention center, exports, settings and audit trail. See [crm/README.md](crm/README.md), [docs/CRM_ARCHITECTURE.md](docs/CRM_ARCHITECTURE.md), and the original schema proposal in [docs/CRM_DATABASE_PROPOSAL.sql](docs/CRM_DATABASE_PROPOSAL.sql).

## Layout

- `assets/`: logos, production-ready WAV files, and Bangla source copy
- `config/`: hardened configuration templates
- `sql/`: complete idempotent deployment SQL for both campaigns, four inbound groups, lists, agents, phones, dispositions, labels, IVR, chat, visibility, breaks and WebRTC, plus reusable creation templates
- `web/`: secure server-side billing proxy
- `patches/`: agent-panel patch against stock VICIdial
- `scripts/`: backup, install, verification, and audio-generation helpers
- `docs/`: detailed installation, GitHub publication, operations, change history, and rollback notes
- `AGENTS.md`: handoff context for future maintainers or Codex sessions

## Security

The repository intentionally excludes all live passwords and tokens. The production billing token, SIP password, DB password, and generated agent credentials must be supplied locally. Rotate any credential previously shared in chat before publishing this repository.

For the first GitHub upload, follow [docs/GITHUB.md](docs/GITHUB.md). For a new server, follow [docs/INSTALL.md](docs/INSTALL.md).

To create an additional campaign/list or agent/phone by hand, copy a file from `sql/templates/` and follow [docs/SQL_RECIPES.md](docs/SQL_RECIPES.md). Never edit and execute a template without replacing every placeholder, and never commit rendered SQL containing real passwords.

## Required change workflow

For every requested server, database, dialplan, agent-panel, branding, audio, or security change:

1. Back up the affected production files or database tables.
2. Apply and verify the live change.
3. Update the reproducible templates, SQL, assets, or scripts in this repository.
4. Update this README and the relevant detailed documentation or change history.
5. Run syntax, patch, and credential-safety checks appropriate to the change.
6. Commit the reviewed files and push `main` to GitHub.

Do not leave a production-only change undocumented or absent from source control. Never commit live credentials, `.env`, database dumps, or server backups.
