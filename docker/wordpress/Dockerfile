# Kahrabni — custom WordPress image.
#
# The plain wordpress:php8.3-apache image works but Docker Desktop on Windows
# bind-mounts the host folder over /var/www/html, and every PHP `require` then
# pays a 5-20ms NTFS-to-Linux translation tax. With 4000+ files in WP + plugins
# that adds 30+ seconds per request.
#
# This image bakes the entire backup folder into the container's ext4 layer so
# only `uploads/` (where the user actually writes) stays bind-mounted. Code
# files are then served at full Linux filesystem speed.

FROM wordpress:php8.3-apache

# Install zip + mysql client + the phpredis extension (used by the
# object-cache.php drop-in to back WP_Object_Cache with Redis).
RUN apt-get update \
 && apt-get install -y --no-install-recommends \
        less \
        default-mysql-client \
        docker-cli \
        docker-compose \
        $PHPIZE_DEPS \
 && pecl install redis \
 && docker-php-ext-enable redis \
 && apt-get purge -y --auto-remove $PHPIZE_DEPS \
 && rm -rf /var/lib/apt/lists/* /tmp/pear

# Copy the entire site (core + wp-content) into the image. Build context is
# the project root, so the path is relative to that.
COPY --chown=www-data:www-data \
     kahrabni.store_wpvivid-11fc5325cfc30_2026-04-11-02-34_backup_all.part005/ \
     /var/www/html/

# The extracted backup stores content directories at the document root
# (plugins/, themes/, uploads/, ...) while WordPress expects them under
# wp-content/. Move them into place at build time so runtime does not need
# expensive bind mounts from the Windows host for code files.
RUN set -eux; \
    mkdir -p /var/www/html/wp-content; \
    for dir in plugins themes uploads mu-plugins languages litespeed jetpack-waf; do \
        if [ -d "/var/www/html/${dir}" ]; then \
            rm -rf "/var/www/html/wp-content/${dir}"; \
            mv "/var/www/html/${dir}" "/var/www/html/wp-content/${dir}"; \
        fi; \
    done

# Make sure the dynamic dirs are writable by Apache.
RUN find /var/www/html -type d -exec chmod 755 {} \; \
 && find /var/www/html -type f -exec chmod 644 {} \; \
 && chown -R www-data:www-data /var/www/html

# Runtime fixups: Docker's first-run volume population can leave the custom
# page-cache directory owned by root, which prevents Apache from writing cache
# files and keeps every request stuck on MISS.
COPY docker/wordpress/entrypoint.sh /usr/local/bin/kahrabni-entrypoint.sh
RUN chmod 755 /usr/local/bin/kahrabni-entrypoint.sh

# Drop the OPcache + JIT tuning into php conf.d so it loads on container boot.
COPY docker/php/opcache.ini /usr/local/etc/php/conf.d/zz-kahrabni-opcache.ini

ENTRYPOINT ["kahrabni-entrypoint.sh"]
CMD ["apache2-foreground"]
