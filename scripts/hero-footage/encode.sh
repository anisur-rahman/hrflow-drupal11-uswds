#!/usr/bin/env bash
# Renders and encodes the generated hero loop. Requires Docker and the theme's
# npm dependencies (for Playwright). Output goes to the theme's videos/ and images/.
set -euo pipefail
cd "$(dirname "$0")/../.."
work="$(mktemp -d)"
theme=web/themes/custom/hrflow_uswds
node scripts/hero-footage/render.mjs "$work/frames" 300
docker run --rm -v "$work:/w" --entrypoint sh linuxserver/ffmpeg:latest -c '
set -e
in="-framerate 30 -i /w/frames/frame-%04d.jpg -an"
ffmpeg -loglevel error -y $in -vf hqdn3d=3:3:8:8 -c:v libx264 -preset slow -crf 30 -pix_fmt yuv420p -profile:v high -movflags +faststart /w/hero-loop-1080.mp4
ffmpeg -loglevel error -y $in -vf hqdn3d=3:3:8:8,scale=960:540 -c:v libx264 -preset slow -crf 30 -pix_fmt yuv420p -movflags +faststart /w/hero-loop-540.mp4
ffmpeg -loglevel error -y $in -vf hqdn3d=3:3:8:8 -c:v libvpx-vp9 -crf 46 -b:v 0 -row-mt 1 -deadline good -cpu-used 2 -pix_fmt yuv420p /w/hero-loop-1080.webm
ffmpeg -loglevel error -y -i /w/frames/frame-0000.jpg -vf scale=1600:-2 -q:v 4 /w/hero-poster.jpg
'
cp "$work"/hero-loop-* "$theme/videos/"
cp "$work/hero-poster.jpg" "$theme/images/hero-poster.jpg"
rm -rf "$work"
echo "Updated $theme/videos and $theme/images/hero-poster.jpg"
