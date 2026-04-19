# OpenClaw Official Setup For Kahrabni

This project now uses the official `openclaw-official/` repository as the OpenClaw runtime instead of the deleted legacy `openclaw/` bridge.

## What this setup does

- Runs OpenClaw separately from the WordPress container
- Gives OpenClaw the full project workspace so it can manage the whole site
- Keeps OpenClaw state in `.openclaw-state/`
- Loads project instructions from `AGENTS.md`
- Loads the custom workspace skill at `skills/kahrabni_site_manager/SKILL.md`

## Workspace layout

- Official source: `openclaw-official/`
- Local OpenClaw state: `.openclaw-state/`
- Project workspace seen by OpenClaw: the repo root itself
- Custom site skill: `skills/kahrabni_site_manager/SKILL.md`

## Local Docker wiring

`openclaw-official/.env` points the official Docker Compose setup at:

- config dir: `../.openclaw-state`
- workspace dir: `..`
- gateway port: `18789`

This means OpenClaw sees the entire `kahrabni1` project as its workspace and can manage Docker, files, and the local WordPress site.

## How to run

From the project root:

```powershell
.\openclaw-start.ps1
```

Open the Control UI at:

```text
http://localhost:18789
```

Use this local token in the UI:

```text
kahrabni-local-openclaw-token
```

## Run CLI commands

Examples:

```powershell
.\openclaw-cli.ps1 health
.\openclaw-cli.ps1 dashboard --no-open
.\openclaw-cli.ps1 channels login
```

## Notes

- The local site remains at `http://localhost:8080`
- OpenClaw manages the site from the host workspace, not from inside WordPress
- If OpenClaw needs to change WordPress code baked into the image, rebuild with `docker compose up -d --build wordpress`
