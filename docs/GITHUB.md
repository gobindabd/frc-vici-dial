# Publish and maintain this repository

## Before the first upload

Work only inside `/root/vicibox/src`; do not initialize Git in `/root/vicibox` because that directory also contains production backups and working files. Confirm `.env` is absent or ignored, then run the same safety checks used when this kit was assembled:

```bash
cd /root/vicibox/src
bash -n scripts/*.sh
php -l web/customer_lookup.php
git check-ignore .env
rg -n --hidden -g '!*.png' -g '!*.jpg' -g '!*.wav' \
  '(Bearer[[:space:]]+[A-Za-z0-9]|password[[:space:]]*=|token[[:space:]]*=|secret[[:space:]]*=)' .
```

Review every match. Template placeholders are expected; real credentials are not. Rotate the billing token, SIP secret, database password, and any credential previously shared through chat or screenshots before publication.

## Create the GitHub repository

Create an empty private repository on GitHub without a generated README, license, or `.gitignore`. On the server, substitute your real GitHub account and repository name:

```bash
cd /root/vicibox/src
git init
git branch -M main
git add .
git status --short
git diff --cached --stat
git commit -m "Add reproducible FRC VICIdial deployment kit"
git remote add origin git@github.com:YOUR_ACCOUNT/YOUR_REPOSITORY.git
git push -u origin main
```

If SSH authentication is unavailable, configure a GitHub deploy key or use the GitHub CLI. Do not put a personal access token in the remote URL, shell history, `.env`, or documentation.

## Verify the published copy

Clone into a temporary directory and inspect the committed file list:

```bash
review_dir=$(mktemp -d /tmp/frc-repo-review.XXXXXX)
git clone git@github.com:YOUR_ACCOUNT/YOUR_REPOSITORY.git "$review_dir"
find "$review_dir" -type f -not -path '*/.git/*' -print
```

Ensure the clone has no `.env`, database dump, server backup, private key, access token, or SIP password. Keep the GitHub repository private unless the branding, integration design, and carrier templates are approved for public release.

## Record future changes

Before modifying production, run `scripts/backup.sh`. Make the same change in this repository using placeholders, update `docs/CHANGELOG.md`, run `scripts/verify.sh` where appropriate, and repeat the secret scan. Then commit only the intended files:

```bash
git status --short
git diff --check
git diff
git add PATHS_YOU_REVIEWED
git diff --cached
git commit -m "Describe the VICIdial change"
git push
```

Never commit generated backups. If a secret is committed accidentally, revoke it immediately, remove it from Git history with an appropriate history-rewrite tool, force-push the cleaned history, and require every collaborator to clone again.

## Install on another server

Clone the repository to `/root/vicibox/src`, check out a reviewed tag or commit, and follow `docs/INSTALL.md`. Do not run the installer directly from an unreviewed moving branch. Tag known-good deployments so that rollback and rebuilding use an exact version:

```bash
git tag -a v1.0.0 -m "First reproducible FRC VICIdial deployment"
git push origin v1.0.0
```
