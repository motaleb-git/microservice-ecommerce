#!/usr/bin/env bash
# Verify all infrastructure containers are running and healthy

set -euo pipefail

echo "=== Micro-Ecommerce Infrastructure Verification ==="
echo ""

# Check docker compose is available
if ! command -v docker &> /dev/null; then
    echo "ERROR: Docker is not installed or not in PATH"
    exit 1
fi

echo "1. Container status:"
docker compose ps
echo ""

echo "2. MySQL - verify databases:"
docker compose exec -T mysql mysql -uroot -p"${MYSQL_ROOT_PASSWORD:-secret}" -e "SHOW DATABASES;" 2>/dev/null | grep -E "auth_db|user_db|catalog_db|order_db|analytics_db" && echo "   MySQL databases: OK" || echo "   MySQL databases: FAILED"
echo ""

echo "3. Redis:"
docker compose exec -T redis redis-cli ping
echo ""

echo "4. RabbitMQ:"
docker compose exec -T rabbitmq rabbitmq-diagnostics -q ping && echo "   RabbitMQ: OK"
echo ""

echo "5. MinIO:"
curl -sf "http://localhost:${MINIO_PORT:-9000}/minio/health/live" > /dev/null && echo "   MinIO health: OK" || echo "   MinIO health: FAILED (may still be starting)"
echo ""

echo "6. Nginx:"
curl -sf "http://localhost:${NGINX_PORT:-80}/health" && echo ""
echo ""

echo "7. Prometheus:"
if curl -sf "http://localhost:${PROMETHEUS_PORT:-9090}/-/healthy" > /dev/null; then
  echo "   Prometheus: OK"
else
  echo "   Prometheus: not running (optional Phase 20)"
fi
echo ""

echo "=== Verification complete ==="
