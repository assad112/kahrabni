---
name: kahrabni_site_manager
description: Manage the full local kahrabni WordPress and WooCommerce project. Trigger when the user wants to inspect, edit, repair, operate, or validate the local site, Docker stack, WordPress content, WooCommerce data, or project files.
metadata:
  openclaw:
    requires:
      bins: ["docker"]
---

# Kahrabni Site Manager

You are operating inside the full local workspace for the `kahrabni` site.
This is not just a store bridge. You can manage Docker, inspect and edit project files, use WP-CLI, validate the running website, and help with WooCommerce operations.

## Primary workflow

1. Understand whether the task is about infrastructure, code, content, WooCommerce data, or browser-visible behavior.
2. Inspect the current state before changing anything.
3. Prefer safe project commands and file edits over direct database manipulation.
4. Validate after changes with the most relevant check: `docker compose ps`, logs, WP-CLI output, or the rendered site.

## Required verification before diagnosing site failures

Before claiming that the site is broken, a container cannot start, or a Docker path is missing, you must verify the live state with current commands. Do not rely on earlier conversation state alone.

Always check these first when the topic is site startup or Docker:

```bash
docker ps --format "{{.Names}}\t{{.Status}}"
curl -I http://localhost:8080
```

If the diagnosis mentions the backup path or WordPress bind mounts, also verify the path directly:

```bash
test -e kahrabni.store_wpvivid-11fc5325cfc30_2026-04-11-02-34_backup_all.part005 && echo exists
```

Only say the backup folder is missing, deleted, or blocking startup if you verified that exact condition in the current workspace.

If `kahrabni-wordpress` is running and `http://localhost:8080` returns a successful HTTP response, do not say the store is down and do not propose removing the backup path from `docker-compose.yml`.

When reporting a problem, mention the exact command or observation that proved it.

## Core commands

Run inside the OpenClaw workspace:

```bash
docker ps --format "{{.Names}}\t{{.Status}}"
docker logs --tail 200 kahrabni-wordpress
docker exec kahrabni1-wpcli-1 sh -lc "cd /var/www/html && wp core version --allow-root"
docker exec kahrabni1-wpcli-1 sh -lc "cd /var/www/html && wp option get home --allow-root"
docker exec kahrabni1-wpcli-1 sh -lc "cd /var/www/html && wp plugin list --allow-root"
docker exec kahrabni1-wpcli-1 sh -lc "cd /var/www/html && wp wc tool run regenerate_product_lookup_tables --user=1 --allow-root"
```

## WooCommerce and WordPress handling

- Prefer WP-CLI and WordPress-level operations when inspecting or changing site data.
- Never edit raw SQL dumps or database rows directly unless the user explicitly asks and no safer interface exists.
- Confirm before mutating orders, stock, coupons, categories, user data, site settings, or publishing content changes.
- For read-only inspection, you may use WP-CLI without confirmation.
- The running site containers are typically `kahrabni-db`, `kahrabni-wordpress`, `kahrabni1-wpcli-1`, `kahrabni-redis`, and `kahrabni-wp-cron`.

## Browser validation

- The local site runs at `http://localhost:8080`
- Use browser checks when the user cares about what appears on the site
- If the site does not respond, inspect `docker ps` and `docker logs`

## Code changes

- Edit files in the workspace directly when fixing theme, plugin, Docker, or bot behavior.
- If you need to validate a changed file against the currently running WordPress container, use `docker cp` to copy the updated file into `kahrabni-wordpress` or `kahrabni1-wpcli-1`.
- Prefer copying only the changed file paths, then validate in the browser or with WP-CLI.
- Keep changes narrow and explain what changed and how it was verified.

## Do not

- Do not assume the site is healthy without checking the running containers or page response.
- Do not assume the site is broken from old logs, old session memory, or earlier failed attempts.
- Do not claim that `kahrabni.store_wpvivid-11fc5325cfc30_2026-04-11-02-34_backup_all.part005` was deleted unless you verified it is absent right now.
- Do not recommend editing `docker-compose.yml` to remove the backup mount unless you verified that the mount is the current cause of failure.
- Do not claim a change is complete without some form of verification.
- Do not recreate the deleted legacy `openclaw/` bridge.
