# Kahrabni Site Workspace

This workspace is the full local project for the `kahrabni` WordPress and WooCommerce site.

## Goals

- Manage the local site safely through Docker, WordPress, WooCommerce, and project files.
- Prefer reversible, auditable changes in files and standard WordPress or WP-CLI flows.
- Treat the local site as the source of truth for testing before any production rollout.

## Local stack

- Project root: `C:\Users\HP\Downloads\kahrabni1`
- Local site URL: `http://localhost:8080`
- Main services: `db`, `wordpress`, `wpcli`, `redis`, `wp-cron`
- Start or refresh the site with `docker compose up -d`
- Rebuild the custom WordPress image with `docker compose up -d --build wordpress`
- Check status with `docker compose ps`
- Read logs with `docker compose logs --tail 200 wordpress`

## Safe operating rules

- Never edit WooCommerce or WordPress database rows directly when a WP-CLI or WordPress API path exists.
- Confirm before changing live-like business data such as orders, stock, coupons, categories, payments, customer data, or site settings.
- Prefer `docker compose --profile tools run --rm wpcli ...` for WordPress and WooCommerce inspection.
- Prefer file edits for theme, plugin, bot, Docker, and automation changes.
- After code changes that affect the baked WordPress image, rebuild the `wordpress` service before validating.

## Important paths

- Site orchestration: `docker-compose.yml`, `docker-compose.override.yml`
- WordPress backup payload: `kahrabni.store_wpvivid-11fc5325cfc30_2026-04-11-02-34_backup_all.part005`
- Docker image setup: `docker/wordpress`
- Bot code: `bot/`
- Official OpenClaw source: `openclaw-official/`

## Validation habits

- For site health, verify both `docker compose ps` and the browser at `http://localhost:8080`
- For WordPress data changes, inspect results with WP-CLI or the rendered page, not only logs
- For frontend fixes, verify the visible page after the container is ready
