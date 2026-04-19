#!/usr/bin/env bash
# Kahrabni — bulk WebP converter.
#
# Walks wp-content/uploads, runs cwebp on every .png/.jpg/.jpeg whose .webp
# sibling is missing or stale, and writes a sibling <name>.<ext>.webp file
# (e.g. IMG_3607-2.png -> IMG_3607-2.png.webp). The mu-plugin
# `kahrabni-webp-rewrite.php` then serves the .webp version when the browser
# advertises Accept: image/webp.
#
# Usage:
#   bash docker/convert-to-webp.sh           # convert everything
#   bash docker/convert-to-webp.sh --dry     # show what would convert
#   bash docker/convert-to-webp.sh --force   # re-encode even if .webp exists
#
# Requires Docker — uses the official cwebp image so you don't need libwebp
# installed locally.

set -euo pipefail

ROOT="$(cd "$(dirname "$0")/.." && pwd)"
UPLOADS="$ROOT/kahrabni.store_wpvivid-11fc5325cfc30_2026-04-11-02-34_backup_all.part005/uploads"

if [[ ! -d "$UPLOADS" ]]; then
  echo "uploads dir not found: $UPLOADS" >&2
  exit 1
fi

DRY=0
FORCE=0
for arg in "$@"; do
  case "$arg" in
    --dry)   DRY=1 ;;
    --force) FORCE=1 ;;
  esac
done

# cwebp tuning:
#   -q 82  : visually lossless for photos, ~30% smaller than mozjpeg q85
#   -m 4   : balanced speed/compression
#   -mt    : multi-threaded
#   -metadata none : drop EXIF/ICC; we don't need it on web delivery
CWEBP_FLAGS="-q 82 -m 4 -mt -metadata none -quiet"

count_total=0
count_done=0
count_skip=0

# Use the official Google webp tools image. Mount uploads at /work.
DOCKER_IMG="ghcr.io/h2non/imaginary:latest"  # has cwebp baked in; fallback below
DOCKER_IMG="silentsokolov/cwebp:latest"      # tiny image, just cwebp
# If you'd rather not pull a third-party image:
#   DOCKER_IMG="webdiscus/cwebp:latest"

echo "Pulling cwebp image ($DOCKER_IMG)..."
if [[ $DRY -eq 0 ]]; then
  docker pull "$DOCKER_IMG" >/dev/null 2>&1 || {
    echo "Could not pull $DOCKER_IMG, falling back to building locally..."
    DOCKER_IMG="kahrabni/cwebp:local"
    docker build -t "$DOCKER_IMG" - <<'DOCKERFILE'
FROM debian:bookworm-slim
RUN apt-get update && apt-get install -y --no-install-recommends webp && rm -rf /var/lib/apt/lists/*
ENTRYPOINT ["cwebp"]
DOCKERFILE
  }
fi

cwebp_run() {
  local src="$1"
  local dst="$2"
  # Path inside container: strip the host prefix
  local src_rel="${src#$UPLOADS/}"
  local dst_rel="${dst#$UPLOADS/}"
  docker run --rm -v "$UPLOADS":/work -w /work "$DOCKER_IMG" \
    $CWEBP_FLAGS "$src_rel" -o "$dst_rel"
}

while IFS= read -r -d '' src; do
  count_total=$((count_total + 1))
  dst="${src}.webp"

  if [[ -f "$dst" && $FORCE -eq 0 ]]; then
    if [[ "$dst" -nt "$src" ]]; then
      count_skip=$((count_skip + 1))
      continue
    fi
  fi

  if [[ $DRY -eq 1 ]]; then
    echo "WOULD: $src -> $dst"
    continue
  fi

  if cwebp_run "$src" "$dst" 2>/dev/null; then
    count_done=$((count_done + 1))
    if (( count_done % 25 == 0 )); then
      echo "  ... converted $count_done files"
    fi
  else
    echo "  FAIL: $src" >&2
  fi
done < <(find "$UPLOADS" -type f \( -iname '*.png' -o -iname '*.jpg' -o -iname '*.jpeg' \) -print0)

echo ""
echo "Done."
echo "  Total source images: $count_total"
echo "  Converted:           $count_done"
echo "  Skipped (up-to-date): $count_skip"
