# Reusable SQL recipes

The numbered SQL files reproduce the complete FRC installation. The files under `sql/templates/` are safe starting points for adding one campaign/list or one agent/phone later.

## Safety procedure

1. Choose IDs that do not already exist.
2. Back up only the affected tables with `mysqldump`.
3. Copy the template outside the Git repository.
4. Replace every placeholder and confirm none remain with `rg '__[A-Z0-9_]+__' rendered.sql`.
5. Keep rendered files containing passwords mode `0600` and never commit them.
6. Run the SQL, inspect its final `SELECT` output, and verify through VICIdial Admin.
7. Update the canonical repository SQL/README/change history if this is a permanent deployment change.

Example backup:

```bash
backup_dir="/root/vicibox/backups/sql-change-$(date +%Y%m%d-%H%M%S)"
mkdir -p "$backup_dir"
chmod 0700 "$backup_dir"
MYSQL_PWD='YOUR_DB_PASSWORD' mysqldump --single-transaction \
  -h localhost -u cron asterisk vicidial_campaigns vicidial_lists \
  > "$backup_dir/campaigns-lists.sql"
chmod 0600 "$backup_dir/campaigns-lists.sql"
```

## Create a campaign and list

Copy `sql/templates/create_campaign_and_list.sql`. Replace:

- `__CAMPAIGN_ID__`: unique, uppercase, at most 8 characters
- `__CAMPAIGN_NAME__`: descriptive name, at most 40 characters; escape any single quote as two quotes
- `__LIST_ID__`: unused numeric list ID
- `__LIST_NAME__`: descriptive list name
- `__DIAL_METHOD__`: `INBOUND_MAN` for inbound/blended or `MANUAL` for manual outbound
- `__AUTO_DIAL_LEVEL__`: `1.000` for the FRC inbound/blended pattern or `0` for manual outbound
- `__ALLOW_INBOUND__`: `Y` or `N`
- `__CLOSER_CAMPAIGNS__`: space-delimited inbound group IDs, including surrounding spaces, or an empty string

The template enables campaign-scoped manual dialing and stores newly entered manual leads in its list. A campaign does not create a queue: add or assign inbound groups separately when inbound delivery is required.

## Create an agent and SIP phone

Copy `sql/templates/create_user_and_phone.sql`. Replace:

- `__EXTENSION__`: unused phone extension/login
- `__SERVER_IP__`: VICIdial server IP as stored in `servers`
- `__PHONE_PASSWORD__`: phone-login password used on the VICIdial login page
- `__REGISTRATION_SECRET__`: strong WebRTC SIP registration secret; distinct from the phone-login password
- `__AGENT_USER__`: unique VICIdial agent login; it may match the extension
- `__AGENT_PASSWORD__`: new VICIdial password
- `__FULL_NAME__`: agent/phone description; escape single quotes
- `__USER_GROUP__`: normally `AGENTS`

The upsert deliberately does not overwrite passwords or registration secrets on an existing phone/user. It creates a chan_sip WebRTC phone using `frm_webphone`; create that template first with `80_sip_webrtc_webphones.template.sql`. Change existing credentials explicitly in VICIdial Admin after confirming the target. The user retains `agentcall_manual=0`; campaigns such as INBOUND grant manual dialing through `manual_dial_override=ALLOW_ALL`.

After creating a phone, run the supported VICIdial configuration build process used by the server, check for duplicate extensions, reload the affected channel driver/dialplan, and confirm registration before agent login.
