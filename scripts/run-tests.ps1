# Run PHPUnit (and optional frontend / Playwright) from repo root.
param(
    [switch]$Frontend,
    [switch]$E2E,
    [switch]$SkipMissing
)

$ErrorActionPreference = "Stop"
$root = Split-Path -Parent $PSScriptRoot
Set-Location $root

$services = @(
    "api-gateway",
    "auth-service",
    "user-service",
    "catalog-service",
    "inventory-service",
    "cart-service",
    "order-service",
    "payment-service",
    "shipping-service",
    "coupon-service",
    "review-service",
    "notification-service",
    "search-service",
    "media-service",
    "analytics-service"
)

$failed = @()
$skipped = @()
$passed = @()

function Invoke-PhpUnit {
    param(
        [string]$Name,
        [string]$Path,
        [string]$Command
    )

    if (-not (Test-Path $Path)) {
        if ($SkipMissing) {
            $script:skipped += $Name
            Write-Host "SKIP $Name (missing $Path)" -ForegroundColor Yellow
            return
        }
        $script:failed += $Name
        Write-Host "FAIL $Name (missing $Path)" -ForegroundColor Red
        return
    }

    Write-Host ""
    Write-Host "=== $Name ===" -ForegroundColor Cyan
    Push-Location $Path
    try {
        cmd /c $Command
        if ($LASTEXITCODE -ne 0) {
            $script:failed += $Name
            Write-Host "FAIL $Name" -ForegroundColor Red
        } else {
            $script:passed += $Name
            Write-Host "PASS $Name" -ForegroundColor Green
        }
    } finally {
        Pop-Location
    }
}

Write-Host "=== Micro-ecommerce tests ===" -ForegroundColor Cyan

$messagingVendor = Join-Path $root "shared\php\messaging\vendor\bin\phpunit"
$messagingCmd = if (Test-Path $messagingVendor) {
    "php vendor\bin\phpunit"
} else {
    "composer install --no-interaction --ignore-platform-reqs && php vendor\bin\phpunit"
}
Invoke-PhpUnit -Name "messaging" -Path (Join-Path $root "shared\php\messaging") -Command $messagingCmd

foreach ($service in $services) {
    $dir = Join-Path $root "services\$service"
    $artisan = Join-Path $dir "artisan"
    $vendor = Join-Path $dir "vendor\autoload.php"
    if (-not (Test-Path $vendor)) {
        if ($SkipMissing) {
            $skipped += $service
            Write-Host "SKIP $service (composer dependencies missing)" -ForegroundColor Yellow
            continue
        }
        Write-Host "FAIL $service (run composer install)" -ForegroundColor Red
        $failed += $service
        continue
    }
    if (-not (Test-Path $artisan)) {
        $failed += $service
        Write-Host "FAIL $service (artisan missing)" -ForegroundColor Red
        continue
    }
    Invoke-PhpUnit -Name $service -Path $dir -Command "php artisan test"
}

$frontendApps = @(
    @{ Name = "customer-web"; Path = "frontend\customer-web" },
    @{ Name = "admin-dashboard"; Path = "admin\dashboard" }
)

if ($Frontend -or $E2E) {
    foreach ($app in $frontendApps) {
        $dir = Join-Path $root $app.Path
        $modules = Join-Path $dir "node_modules"
        if (-not (Test-Path $modules)) {
            if ($SkipMissing -or -not $Frontend) {
                $skipped += $app.Name
                Write-Host "SKIP $($app.Name) (npm install first)" -ForegroundColor Yellow
                continue
            }
            $failed += $app.Name
            Write-Host "FAIL $($app.Name) (npm install first)" -ForegroundColor Red
            continue
        }
        if ($Frontend) {
            Invoke-PhpUnit -Name $app.Name -Path $dir -Command "npm test"
        }
    }
}

if ($E2E) {
    $e2eDir = Join-Path $root "e2e"
    if (-not (Test-Path (Join-Path $e2eDir "node_modules"))) {
        if ($SkipMissing) {
            $skipped += "e2e"
            Write-Host "SKIP e2e (npm install in e2e/)" -ForegroundColor Yellow
        } else {
            $failed += "e2e"
            Write-Host "FAIL e2e (npm install in e2e/)" -ForegroundColor Red
        }
    } else {
        Invoke-PhpUnit -Name "e2e" -Path $e2eDir -Command "npx playwright test"
    }
}

Write-Host ""
Write-Host "=== Summary ===" -ForegroundColor Cyan
Write-Host ("Passed: {0}" -f ($passed -join ", "))
if ($skipped.Count -gt 0) {
    Write-Host ("Skipped: {0}" -f ($skipped -join ", ")) -ForegroundColor Yellow
}
if ($failed.Count -gt 0) {
    Write-Host ("Failed: {0}" -f ($failed -join ", ")) -ForegroundColor Red
    exit 1
}

Write-Host "All requested suites passed." -ForegroundColor Green
