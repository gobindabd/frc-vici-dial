# FRC Command Center

The separate owner/admin CRM is deployed at `https://calling.frcbd.net/crm/`.
It authenticates eligible existing VICIdial administrators and never stores a
second password. Application data lives in `frc_vicidial_crm`; VICIdial access
uses a dedicated read-only MariaDB identity.

## Included

- Polished responsive owner dashboard with live KPI cards, circular quality/readiness charts and hourly inbound/outbound traffic bars.
- Live Agents, Live Calls and Campaign Monitor with five-second polling.
- Agent performance, individual timeline and date-range reports.
- Unified inbound/outbound call history, filters and protected CSV export.
- Recording search with permission checks and secure byte-range streaming.
- Recording rows show the customer mobile number from the matching VICIdial lead,
  with the same owner visibility and masking rules used elsewhere in the CRM.
- VICIdial URL locations are never fetched remotely: the CRM extracts only a
  validated filename and resolves it beneath the configured local recording roots.
- Deployment grants Apache `wwwrun` execute-only ACL access to the Asterisk spool
  parent so PHP can reach recordings without directory-listing or write access.
- The deployed CRM Super Admin receives VICIdial's native `access_recordings=1`
  permission so protected in-browser playback works; other roles remain denied
  unless both their CRM and VICIdial permissions explicitly allow playback.
- BTCL carrier usage/ASR/ACD overview and explicit attribution warning.
- Read-only server/Asterisk health sourced from VICIdial heartbeat tables.
- Owner attention center for stale agents, over-limit breaks and long calls.
- CRM settings, role-based permissions, secure sessions, CSRF, login throttling,
  privacy masking, CSP headers and audit logging.
- CRM Super Admins can view complete customer phone numbers; other roles continue
  to follow VICIdial's `admin_hide_phone_data` privacy setting.

## Deployment

Run `crm/scripts/deploy.sh` as root. It backs up any existing CRM, creates the
separate schema when absent, creates/updates least-privilege database accounts,
assigns the highest eligible active VICIdial administrator as initial Super
Admin, installs private PHP code under `/opt/frc-vicidial-crm`, public files
under `/srv/www/htdocs/crm`, and secrets under `/etc/frc-vicidial-crm.php`.

Run `crm/scripts/verify.sh` after deployment. Do not commit the generated
configuration or database passwords.
