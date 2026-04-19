[CmdletBinding()]
param(
    [Parameter(ValueFromRemainingArguments = $true)]
    [string[]]$Args
)

$ErrorActionPreference = "Stop"

$openClawRoot = Join-Path $PSScriptRoot "openclaw-official"

if (-not (Test-Path $openClawRoot)) {
    throw "openclaw-official was not found at $openClawRoot"
}

if (-not $Args -or $Args.Count -eq 0) {
    throw "Pass an OpenClaw CLI command, for example: .\openclaw-cli.ps1 health"
}

Push-Location $openClawRoot
try {
    & docker compose run --rm openclaw-cli @Args
} finally {
    Pop-Location
}
