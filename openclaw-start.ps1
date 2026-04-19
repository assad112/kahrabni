[CmdletBinding()]
param()

$ErrorActionPreference = "Stop"

$repoRoot = $PSScriptRoot
$openClawRoot = Join-Path $repoRoot "openclaw-official"

if (-not (Test-Path $openClawRoot)) {
    throw "openclaw-official was not found at $openClawRoot"
}

Write-Host "Starting OpenClaw Gateway for the kahrabni workspace..."
Push-Location $openClawRoot
try {
    docker compose up -d --build openclaw-gateway
} finally {
    Pop-Location
}

Write-Host ""
Write-Host "Control UI: http://localhost:18789"
Write-Host "Workspace: $repoRoot"
Write-Host "Token: kahrabni-local-openclaw-token"
