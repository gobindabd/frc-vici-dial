#!/usr/bin/env bash
set -euo pipefail
repo_dir="$(cd "$(dirname "$0")/.." && pwd)"
venv="$repo_dir/.venv-tts"
python3.11 -m venv "$venv"
"$venv/bin/pip" install 'edge-tts==7.2.8'
"$venv/bin/edge-tts" --voice bn-BD-NabanitaNeural --rate=-5% --pitch=-2Hz --file "$repo_dir/assets/text/frc_main_ivr_bn.txt" --write-media /tmp/frc-main-menu.mp3
sox /tmp/frc-main-menu.mp3 -r 8000 -c 1 -e signed-integer -b 16 "$repo_dir/assets/audio/frc-main-menu.wav" highpass 120 lowpass 3400 gain -n -2
echo 'The committed MOH includes a mixed background bed. Re-record/mix with licensed or original music only.'
