# Verify all infrastructure containers are running and healthy (PowerShell)

$ErrorActionPreference = "Stop"

Write-Host "=== Micro-Ecommerce Infrastructure Verification ===" -ForegroundColor Cyan
Write-Host ""

if (-not (Get-Command docker -ErrorAction SilentlyContinue)) {
    Write-Host "ERROR: Docker is not installed or not in PATH" -ForegroundColor Red
    exit 1
}

Write-Host "1. Container status:"
docker compose ps
Write-Host ""

$rootPassword = if ($env:MYSQL_ROOT_PASSWORD) { $env:MYSQL_ROOT_PASSWORD } else { "secret" }

Write-Host "2. MySQL - verify databases:"
$databases = docker compose exec -T mysql mysql -uroot -p"$rootPassword" -e "SHOW DATABASES;" 2>$null
$required = @("auth_db", "user_db", "catalog_db", "order_db", "analytics_db")
$found = $required | Where-Object { $databases -match $_ }
if ($found.Count -eq $required.Count) {
    Write-Host "   MySQL databases: OK" -ForegroundColor Green
} else {
    Write-Host "   MySQL databases: FAILED" -ForegroundColor Red
}
Write-Host ""

Write-Host "3. Redis:"
docker compose exec -T redis redis-cli ping
Write-Host ""

Write-Host "4. RabbitMQ:"
docker compose exec -T rabbitmq rabbitmq-diagnostics -q ping
Write-Host "   RabbitMQ: OK" -ForegroundColor Green
Write-Host ""

$minioPort = if ($env:MINIO_PORT) { $env:MINIO_PORT } else { "9000" }
Write-Host "5. MinIO:"
try {
    Invoke-WebRequest -Uri "http://localhost:$minioPort/minio/health/live" -UseBasicParsing -TimeoutSec 5 | Out-Null
    Write-Host "   MinIO health: OK" -ForegroundColor Green
} catch {
    Write-Host "   MinIO health: FAILED (may still be starting)" -ForegroundColor Yellow
}
Write-Host ""

$nginxPort = if ($env:NGINX_PORT) { $env:NGINX_PORT } else { "80" }
Write-Host "6. Nginx:"
try {
    $response = Invoke-WebRequest -Uri "http://localhost:$nginxPort/health" -UseBasicParsing -TimeoutSec 5
    Write-Host $response.Content
} catch {
    Write-Host "   Nginx health: FAILED" -ForegroundColor Red
}
Write-Host ""

Write-Host "7. Prometheus:"
try {
    Invoke-WebRequest -Uri "http://localhost:$((if ($env:PROMETHEUS_PORT) { $env:PROMETHEUS_PORT } else { '9090' }))/-/healthy" -UseBasicParsing -TimeoutSec 5 | Out-Null
    Write-Host "   Prometheus: OK" -ForegroundColor Green
} catch {
    Write-Host "   Prometheus: not running (optional Phase 20)" -ForegroundColor Yellow
}
Write-Host ""

Write-Host "=== Verification complete ===" -ForegroundColor Cyan
