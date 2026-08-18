#!/usr/bin/env python3
"""Patch docker-compose.yml for Phase 18 RabbitMQ wiring."""
from pathlib import Path
import re

path = Path(r"d:\DockerSites\micro-ecommerce\docker-compose.yml")
text = path.read_text(encoding="utf-8").replace("\r\n", "\n")

messaging_services = [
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
    "analytics-service",
]

queues = {
    "notification-service": "notification.events",
    "analytics-service": "analytics.events",
    "search-service": "search.events",
    "user-service": "user.events",
    "order-service": "order.events",
}

# 1) Build contexts
for svc in messaging_services:
    old = (
        f"  {svc}:\n"
        f"    build:\n"
        f"      context: ./services/{svc}\n"
        f"      dockerfile: Dockerfile\n"
    )
    new = (
        f"  {svc}:\n"
        f"    build:\n"
        f"      context: .\n"
        f"      dockerfile: services/{svc}/Dockerfile\n"
    )
    if old not in text:
        raise SystemExit(f"Build block not found for {svc}")
    text = text.replace(old, new, 1)

# 2) Insert messaging env before ports for each service block
base_env = """      MESSAGING_ENABLED: "true"
      RABBITMQ_HOST: rabbitmq
      RABBITMQ_PORT: 5672
      RABBITMQ_USER: ${RABBITMQ_USER:-guest}
      RABBITMQ_PASSWORD: ${RABBITMQ_PASSWORD:-guest}
      RABBITMQ_VHOST: /
      RABBITMQ_EXCHANGE: ecommerce.events"""


def patch_service(src: str, svc: str) -> str:
    # Locate service block until next top-level service or volumes/networks
    pattern = rf"(?m)^(  {re.escape(svc)}:\n)(.*?)(?=\n  [a-zA-Z0-9_-]+:\n|\nvolumes:\n|\nnetworks:\n)"
    m = re.search(pattern, src, flags=re.S)
    if not m:
        raise SystemExit(f"Service block not found: {svc}")
    head, body = m.group(1), m.group(2)
    if "MESSAGING_ENABLED" in body:
        return src

    env = base_env
    if svc in queues:
        env += f"\n      RABBITMQ_QUEUE: {queues[svc]}"

    # Insert before ports
    if "\n    ports:\n" not in body:
        raise SystemExit(f"No ports section for {svc}")
    body = body.replace("\n    ports:\n", f"\n{env}\n    ports:\n", 1)

    # Add rabbitmq depends_on
    if "rabbitmq:" not in body:
        dep_add = "      rabbitmq:\n        condition: service_healthy\n"
        if "redis:\n        condition: service_healthy\n" in body:
            body = body.replace(
                "redis:\n        condition: service_healthy\n",
                "redis:\n        condition: service_healthy\n" + dep_add,
                1,
            )
        elif "mysql:\n        condition: service_healthy\n" in body:
            body = body.replace(
                "mysql:\n        condition: service_healthy\n",
                "mysql:\n        condition: service_healthy\n" + dep_add,
                1,
            )
        elif "opensearch:\n        condition: service_healthy\n" in body:
            body = body.replace(
                "opensearch:\n        condition: service_healthy\n",
                "opensearch:\n        condition: service_healthy\n" + dep_add,
                1,
            )
        else:
            raise SystemExit(f"No depends_on hook for {svc}")

    return src[: m.start()] + head + body + src[m.end() :]


for svc in messaging_services:
    text = patch_service(text, svc)

# Fix search sqlite path
text = text.replace(
    "DB_DATABASE: /var/www/html/database/database.sqlite",
    "DB_DATABASE: /var/www/services/search-service/database/database.sqlite",
)

# 3) Append consumer / outbox sidecar services before volumes:
sidecars = """
  notification-consumer:
    build:
      context: .
      dockerfile: services/notification-service/Dockerfile
    container_name: micro-ecommerce-notification-consumer
    restart: unless-stopped
    command: ["php", "artisan", "messaging:consume"]
    environment:
      APP_NAME: "Notification Consumer"
      APP_ENV: local
      APP_DEBUG: "true"
      DB_CONNECTION: mysql
      DB_HOST: mysql
      DB_PORT: 3306
      DB_DATABASE: notification_db
      DB_USERNAME: ${MYSQL_USER:-ecommerce}
      DB_PASSWORD: ${MYSQL_PASSWORD:-ecommerce_secret}
      REDIS_HOST: redis
      REDIS_PORT: 6379
      CACHE_STORE: redis
      SESSION_DRIVER: array
      QUEUE_CONNECTION: sync
      MAIL_MAILER: log
      AUTH_SERVICE_VALIDATE_URL: http://auth-service:8000/internal/v1/tokens/validate
      USER_SERVICE_PROFILE_URL: http://user-service:8000/internal/v1/users
      NOTIFICATION_ADMIN_EMAIL: admin@example.com
      MESSAGING_ENABLED: "true"
      RABBITMQ_HOST: rabbitmq
      RABBITMQ_PORT: 5672
      RABBITMQ_USER: ${RABBITMQ_USER:-guest}
      RABBITMQ_PASSWORD: ${RABBITMQ_PASSWORD:-guest}
      RABBITMQ_VHOST: /
      RABBITMQ_EXCHANGE: ecommerce.events
      RABBITMQ_QUEUE: notification.events
    depends_on:
      notification-service:
        condition: service_healthy
      rabbitmq:
        condition: service_healthy
    networks:
      - micro-ecommerce

  analytics-consumer:
    build:
      context: .
      dockerfile: services/analytics-service/Dockerfile
    container_name: micro-ecommerce-analytics-consumer
    restart: unless-stopped
    command: ["php", "artisan", "messaging:consume"]
    environment:
      APP_NAME: "Analytics Consumer"
      APP_ENV: local
      APP_DEBUG: "true"
      DB_CONNECTION: mysql
      DB_HOST: mysql
      DB_PORT: 3306
      DB_DATABASE: analytics_db
      DB_USERNAME: ${MYSQL_USER:-ecommerce}
      DB_PASSWORD: ${MYSQL_PASSWORD:-ecommerce_secret}
      REDIS_HOST: redis
      REDIS_PORT: 6379
      CACHE_STORE: redis
      SESSION_DRIVER: array
      QUEUE_CONNECTION: sync
      AUTH_SERVICE_VALIDATE_URL: http://auth-service:8000/internal/v1/tokens/validate
      AUTH_ADMIN_ROLES: admin
      MESSAGING_ENABLED: "true"
      RABBITMQ_HOST: rabbitmq
      RABBITMQ_PORT: 5672
      RABBITMQ_USER: ${RABBITMQ_USER:-guest}
      RABBITMQ_PASSWORD: ${RABBITMQ_PASSWORD:-guest}
      RABBITMQ_VHOST: /
      RABBITMQ_EXCHANGE: ecommerce.events
      RABBITMQ_QUEUE: analytics.events
    depends_on:
      analytics-service:
        condition: service_healthy
      rabbitmq:
        condition: service_healthy
    networks:
      - micro-ecommerce

  search-consumer:
    build:
      context: .
      dockerfile: services/search-service/Dockerfile
    container_name: micro-ecommerce-search-consumer
    restart: unless-stopped
    command: ["php", "artisan", "messaging:consume"]
    environment:
      APP_NAME: "Search Consumer"
      APP_ENV: local
      APP_DEBUG: "true"
      DB_CONNECTION: sqlite
      DB_DATABASE: /var/www/services/search-service/database/database.sqlite
      REDIS_HOST: redis
      REDIS_PORT: 6379
      CACHE_STORE: redis
      SESSION_DRIVER: array
      QUEUE_CONNECTION: sync
      SEARCH_DRIVER: opensearch
      OPENSEARCH_URL: http://opensearch:9200
      OPENSEARCH_INDEX: products
      MESSAGING_ENABLED: "true"
      RABBITMQ_HOST: rabbitmq
      RABBITMQ_PORT: 5672
      RABBITMQ_USER: ${RABBITMQ_USER:-guest}
      RABBITMQ_PASSWORD: ${RABBITMQ_PASSWORD:-guest}
      RABBITMQ_VHOST: /
      RABBITMQ_EXCHANGE: ecommerce.events
      RABBITMQ_QUEUE: search.events
    depends_on:
      search-service:
        condition: service_healthy
      rabbitmq:
        condition: service_healthy
      opensearch:
        condition: service_healthy
    networks:
      - micro-ecommerce

  user-consumer:
    build:
      context: .
      dockerfile: services/user-service/Dockerfile
    container_name: micro-ecommerce-user-consumer
    restart: unless-stopped
    command: ["php", "artisan", "messaging:consume"]
    environment:
      APP_NAME: "User Consumer"
      APP_ENV: local
      APP_DEBUG: "true"
      DB_CONNECTION: mysql
      DB_HOST: mysql
      DB_PORT: 3306
      DB_DATABASE: user_db
      DB_USERNAME: ${MYSQL_USER:-ecommerce}
      DB_PASSWORD: ${MYSQL_PASSWORD:-ecommerce_secret}
      REDIS_HOST: redis
      REDIS_PORT: 6379
      CACHE_STORE: redis
      SESSION_DRIVER: array
      QUEUE_CONNECTION: sync
      AUTH_SERVICE_VALIDATE_URL: http://auth-service:8000/internal/v1/tokens/validate
      MESSAGING_ENABLED: "true"
      RABBITMQ_HOST: rabbitmq
      RABBITMQ_PORT: 5672
      RABBITMQ_USER: ${RABBITMQ_USER:-guest}
      RABBITMQ_PASSWORD: ${RABBITMQ_PASSWORD:-guest}
      RABBITMQ_VHOST: /
      RABBITMQ_EXCHANGE: ecommerce.events
      RABBITMQ_QUEUE: user.events
    depends_on:
      user-service:
        condition: service_healthy
      rabbitmq:
        condition: service_healthy
    networks:
      - micro-ecommerce

  order-consumer:
    build:
      context: .
      dockerfile: services/order-service/Dockerfile
    container_name: micro-ecommerce-order-consumer
    restart: unless-stopped
    command: ["php", "artisan", "messaging:consume"]
    environment:
      APP_NAME: "Order Consumer"
      APP_ENV: local
      APP_DEBUG: "true"
      DB_CONNECTION: mysql
      DB_HOST: mysql
      DB_PORT: 3306
      DB_DATABASE: order_db
      DB_USERNAME: ${MYSQL_USER:-ecommerce}
      DB_PASSWORD: ${MYSQL_PASSWORD:-ecommerce_secret}
      REDIS_HOST: redis
      REDIS_PORT: 6379
      CACHE_STORE: redis
      SESSION_DRIVER: array
      QUEUE_CONNECTION: sync
      AUTH_SERVICE_VALIDATE_URL: http://auth-service:8000/internal/v1/tokens/validate
      CART_SERVICE_SHOW_URL: http://cart-service:8000/internal/v1/carts
      CART_SERVICE_CHECKOUT_URL: http://cart-service:8000/internal/v1/carts
      CATALOG_SERVICE_PRICE_URL: http://catalog-service:8000/internal/v1/products
      INVENTORY_SERVICE_RESERVE_URL: http://inventory-service:8000/internal/v1/stock/reserve
      INVENTORY_SERVICE_RELEASE_URL: http://inventory-service:8000/internal/v1/stock/release
      USER_SERVICE_DEFAULT_ADDRESS_URL: http://user-service:8000/internal/v1/users
      MESSAGING_ENABLED: "true"
      RABBITMQ_HOST: rabbitmq
      RABBITMQ_PORT: 5672
      RABBITMQ_USER: ${RABBITMQ_USER:-guest}
      RABBITMQ_PASSWORD: ${RABBITMQ_PASSWORD:-guest}
      RABBITMQ_VHOST: /
      RABBITMQ_EXCHANGE: ecommerce.events
      RABBITMQ_QUEUE: order.events
    depends_on:
      order-service:
        condition: service_healthy
      rabbitmq:
        condition: service_healthy
    networks:
      - micro-ecommerce

  order-outbox:
    build:
      context: .
      dockerfile: services/order-service/Dockerfile
    container_name: micro-ecommerce-order-outbox
    restart: unless-stopped
    command: ["sh", "-c", "while true; do php artisan messaging:outbox-flush; sleep 2; done"]
    environment:
      APP_NAME: "Order Outbox"
      APP_ENV: local
      APP_DEBUG: "true"
      DB_CONNECTION: mysql
      DB_HOST: mysql
      DB_PORT: 3306
      DB_DATABASE: order_db
      DB_USERNAME: ${MYSQL_USER:-ecommerce}
      DB_PASSWORD: ${MYSQL_PASSWORD:-ecommerce_secret}
      REDIS_HOST: redis
      REDIS_PORT: 6379
      CACHE_STORE: redis
      SESSION_DRIVER: array
      QUEUE_CONNECTION: sync
      MESSAGING_ENABLED: "true"
      RABBITMQ_HOST: rabbitmq
      RABBITMQ_PORT: 5672
      RABBITMQ_USER: ${RABBITMQ_USER:-guest}
      RABBITMQ_PASSWORD: ${RABBITMQ_PASSWORD:-guest}
      RABBITMQ_VHOST: /
      RABBITMQ_EXCHANGE: ecommerce.events
    depends_on:
      order-service:
        condition: service_healthy
      rabbitmq:
        condition: service_healthy
    networks:
      - micro-ecommerce

  payment-outbox:
    build:
      context: .
      dockerfile: services/payment-service/Dockerfile
    container_name: micro-ecommerce-payment-outbox
    restart: unless-stopped
    command: ["sh", "-c", "while true; do php artisan messaging:outbox-flush; sleep 2; done"]
    environment:
      APP_NAME: "Payment Outbox"
      APP_ENV: local
      APP_DEBUG: "true"
      DB_CONNECTION: mysql
      DB_HOST: mysql
      DB_PORT: 3306
      DB_DATABASE: payment_db
      DB_USERNAME: ${MYSQL_USER:-ecommerce}
      DB_PASSWORD: ${MYSQL_PASSWORD:-ecommerce_secret}
      REDIS_HOST: redis
      REDIS_PORT: 6379
      CACHE_STORE: redis
      SESSION_DRIVER: array
      QUEUE_CONNECTION: sync
      MESSAGING_ENABLED: "true"
      RABBITMQ_HOST: rabbitmq
      RABBITMQ_PORT: 5672
      RABBITMQ_USER: ${RABBITMQ_USER:-guest}
      RABBITMQ_PASSWORD: ${RABBITMQ_PASSWORD:-guest}
      RABBITMQ_VHOST: /
      RABBITMQ_EXCHANGE: ecommerce.events
    depends_on:
      payment-service:
        condition: service_healthy
      rabbitmq:
        condition: service_healthy
    networks:
      - micro-ecommerce

"""

if "notification-consumer:" not in text:
    if "\nvolumes:\n" not in text:
        raise SystemExit("volumes section not found")
    text = text.replace("\nvolumes:\n", sidecars + "\nvolumes:\n", 1)

path.write_text(text, encoding="utf-8")
print("docker-compose.yml updated successfully")
print("MESSAGING_ENABLED count:", text.count("MESSAGING_ENABLED"))
print("notification-consumer present:", "notification-consumer:" in text)
