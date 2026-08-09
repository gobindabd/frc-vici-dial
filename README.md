# FRC VICIdial deployment kit

Reproducible configuration for the customized ViciBox 12.0.2 / VICIdial installation. It includes the BTCL-style SIP trunk template, inbound DID and Bangla IVR, inbound/outbound campaigns, four business queues, 25 phones and agents, support dispositions, FRC branding, matching female IVR/MOH audio, Fail2ban/log rotation, and the secure billing lookup embedded in the agent panel.

Start with [docs/INSTALL.md](docs/INSTALL.md). Never commit `.env` or production credentials.

## Layout

- `assets/`: logos, production-ready WAV files, and Bangla source copy
- `config/`: hardened configuration templates
- `sql/`: idempotent database configuration in execution order
- `web/`: secure server-side billing proxy
- `patches/`: agent-panel patch against stock VICIdial
- `scripts/`: backup, install, verification, and audio-generation helpers
- `docs/`: detailed installation, GitHub publication, operations, change history, and rollback notes
- `AGENTS.md`: handoff context for future maintainers or Codex sessions

## Security

The repository intentionally excludes all live passwords and tokens. The production billing token, SIP password, DB password, and generated agent credentials must be supplied locally. Rotate any credential previously shared in chat before publishing this repository.

For the first GitHub upload, follow [docs/GITHUB.md](docs/GITHUB.md). For a new server, follow [docs/INSTALL.md](docs/INSTALL.md).
