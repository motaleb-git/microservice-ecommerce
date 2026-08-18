#!/usr/bin/env bash
# Run PHPUnit (and optional frontend / Playwright) from repo root.

set -euo pipefail

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
cd "$ROOT"

FRONTEND=0
E2E=0
SKIP_MISSING=0

while [[ $# -gt 0 ]]; do
  case "$1" in
    --frontend) FRONTEND=1 ;;
    --e2e) E2E=1 ;;
    --skip-missing) SKIP_MISSING=1 ;;
    *)
      echo "Unknown option: $1" >&2
      echo "Usage: ./scripts/run-tests.sh [--frontend] [--e2e] [--skip-missing]" >&2
      exit 1
      ;;
  esac
  shift
done

services=(
  api-gateway
  auth-service
  user-service
  catalog-service
  inventory-service
  cart-service
  order-service
  payment-service
  shipping-service
  coupon-service
  review-service
  notification-service
  search-service
  media-service
  analytics-service
)

passed=()
failed=()
skipped=()

run_suite() {
  local name="$1"
  local dir="$2"
  local cmd="$3"

  if [[ ! -d "$dir" ]]; then
    if [[ "$SKIP_MISSING" -eq 1 ]]; then
      skipped+=("$name")
      echo "SKIP $name (missing $dir)"
      return
    fi
    failed+=("$name")
    echo "FAIL $name (missing $dir)"
    return
  fi

  echo ""
  echo "=== $name ==="
  if (cd "$dir" && eval "$cmd"); then
    passed+=("$name")
    echo "PASS $name"
  else
    failed+=("$name")
    echo "FAIL $name"
  fi
}

echo "=== Micro-ecommerce tests ==="

if [[ -x "$ROOT/shared/php/messaging/vendor/bin/phpunit" || -f "$ROOT/shared/php/messaging/vendor/bin/phpunit" ]]; then
  run_suite "messaging" "$ROOT/shared/php/messaging" "php vendor/bin/phpunit"
else
  run_suite "messaging" "$ROOT/shared/php/messaging" "composer install --no-interaction --ignore-platform-reqs && php vendor/bin/phpunit"
fi

for service in "${services[@]}"; do
  dir="$ROOT/services/$service"
  if [[ ! -f "$dir/vendor/autoload.php" ]]; then
    if [[ "$SKIP_MISSING" -eq 1 ]]; then
      skipped+=("$service")
      echo "SKIP $service (composer dependencies missing)"
      continue
    fi
    failed+=("$service")
    echo "FAIL $service (run composer install)"
    continue
  fi
  run_suite "$service" "$dir" "php artisan test"
done

if [[ "$FRONTEND" -eq 1 || "$E2E" -eq 1 ]]; then
  declare -A apps=(
    ["customer-web"]="frontend/customer-web"
    ["admin-dashboard"]="admin/dashboard"
  )
  for name in customer-web admin-dashboard; do
    dir="${apps[$name]}"
    if [[ ! -d "$ROOT/$dir/node_modules" ]]; then
      skipped+=("$name")
      echo "SKIP $name (npm install first)"
      continue
    fi
    if [[ "$FRONTEND" -eq 1 ]]; then
      run_suite "$name" "$ROOT/$dir" "npm test"
    fi
  done
fi

if [[ "$E2E" -eq 1 ]]; then
  if [[ ! -d "$ROOT/e2e/node_modules" ]]; then
    if [[ "$SKIP_MISSING" -eq 1 ]]; then
      skipped+=("e2e")
      echo "SKIP e2e (npm install in e2e/)"
    else
      failed+=("e2e")
      echo "FAIL e2e (npm install in e2e/)"
    fi
  else
    run_suite "e2e" "$ROOT/e2e" "npx playwright test"
  fi
fi

echo ""
echo "=== Summary ==="
echo "Passed: ${passed[*]:-}"
if [[ ${#skipped[@]} -gt 0 ]]; then
  echo "Skipped: ${skipped[*]}"
fi
if [[ ${#failed[@]} -gt 0 ]]; then
  echo "Failed: ${failed[*]}"
  exit 1
fi

echo "All requested suites passed."
