#!/bin/sh
set -eu

cache_root="/var/www/html/wp-content/cache"

mkdir -p \
  "$cache_root/kahrabni-page-cache" \
  "$cache_root/kahrabni-page-cache-runtime"

chown -R www-data:www-data "$cache_root"
find "$cache_root" -type d -exec chmod 755 {} \;
find "$cache_root" -type f -exec chmod 644 {} \;

exec docker-entrypoint.sh "$@"
