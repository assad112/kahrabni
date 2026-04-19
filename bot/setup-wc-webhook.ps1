# setup-wc-webhook.ps1
# Registers WooCommerce webhooks for the bot.

$PORT = if ($env:PORT) { $env:PORT } else { "3000" }
$WEBHOOK_URL = "http://host.docker.internal:$PORT/webhook/order"
$WEBHOOK_SECRET = if ($env:WC_WEBHOOK_SECRET) { $env:WC_WEBHOOK_SECRET } elseif ($env:WOOCOMMERCE_WEBHOOK_SECRET) { $env:WOOCOMMERCE_WEBHOOK_SECRET } else { $null }

Write-Host ""
Write-Host "========================================" -ForegroundColor Cyan
Write-Host "  WooCommerce webhook setup" -ForegroundColor Cyan
Write-Host "========================================" -ForegroundColor Cyan
Write-Host ""
Write-Host "Webhook URL: $WEBHOOK_URL" -ForegroundColor Yellow
Write-Host ""

$projectRoot = Split-Path -Parent $PSScriptRoot
Push-Location $projectRoot

function Invoke-WcCli {
  param(
    [Parameter(Mandatory = $true)]
    [string[]]$Arguments
  )

  $result = & docker compose --profile tools run --rm wpcli wp wc @Arguments 2>&1
  if ($LASTEXITCODE -ne 0) {
    throw ($result | Out-String).Trim()
  }
  return ($result | Out-String).Trim()
}

function Get-JsonPayloadText {
  param(
    [Parameter(Mandatory = $true)]
    [string]$Text
  )

  $lines = $Text -split "`r?`n"
  for ($i = 0; $i -lt $lines.Count; $i++) {
    $trimmed = $lines[$i].TrimStart()
    if ($trimmed.StartsWith('[') -or $trimmed.StartsWith('{')) {
      return ($lines[$i..($lines.Count - 1)] -join "`n")
    }
  }

  throw "Could not parse JSON from wp-cli output: $Text"
}

function Get-ExistingWebhooks {
  $raw = Invoke-WcCli -Arguments @('webhook', 'list', '--user=1', '--format=json')
  if ([string]::IsNullOrWhiteSpace($raw)) {
    return @()
  }

  $jsonPayload = Get-JsonPayloadText -Text $raw
  $parsed = $jsonPayload | ConvertFrom-Json

  if ($parsed -is [System.Array]) {
    return @($parsed)
  }

  return @($parsed)
}

function Set-WebhookState {
  param(
    [Parameter(Mandatory = $true)]
    [string]$Topic
  )

  Write-Host "[..] Processing topic: $Topic" -ForegroundColor White

  $existing = @(Get-ExistingWebhooks | Where-Object { $_.topic -eq $Topic })

  if ($existing.Count -gt 0) {
    foreach ($hook in $existing) {
      $id = [int]$hook.id
      Invoke-WcCli -Arguments @('webhook', 'delete', "$id", '--user=1', '--force=1') | Out-Null
      Write-Host "[OK] Deleted old webhook ($Topic) - ID: $id" -ForegroundColor Green
    }
  }

  $createArgs = @(
    'webhook',
    'create',
    '--user=1',
    "--topic=$Topic",
    "--delivery_url=$WEBHOOK_URL",
    '--status=active',
    '--porcelain'
  )

  if (-not [string]::IsNullOrWhiteSpace($WEBHOOK_SECRET)) {
    $createArgs += "--secret=$WEBHOOK_SECRET"
  }

  $createdOutput = Invoke-WcCli -Arguments $createArgs
  $createdId = (($createdOutput -split "`r?`n" | Select-Object -Last 1) -replace '\s', '')
  Write-Host "[OK] Created webhook ($Topic) - ID: $createdId" -ForegroundColor Green
}

try {
  if ([string]::IsNullOrWhiteSpace($WEBHOOK_SECRET)) {
    Write-Host "[WARN] WC_WEBHOOK_SECRET is not set. Webhook signature validation will be disabled." -ForegroundColor Yellow
  }

  Set-WebhookState -Topic 'order.created'
  Set-WebhookState -Topic 'order.updated'
}
catch {
  Write-Host "[ERROR] Webhook setup failed: $($_.Exception.Message)" -ForegroundColor Red
  exit 1
}
finally {
  Pop-Location
}

Write-Host ""
Write-Host "========================================" -ForegroundColor Cyan
Write-Host "  Setup complete" -ForegroundColor Green
Write-Host "========================================" -ForegroundColor Cyan
Write-Host ""
Write-Host "Next steps:" -ForegroundColor Yellow
Write-Host "1. Start the bot: cd bot ; npm start" -ForegroundColor White
Write-Host "2. Scan the WhatsApp QR code" -ForegroundColor White
Write-Host "3. Send a test message from the admin number" -ForegroundColor White
Write-Host "4. Keep WC_WEBHOOK_SECRET in .env synced with WooCommerce webhook secret" -ForegroundColor White
Write-Host ""
