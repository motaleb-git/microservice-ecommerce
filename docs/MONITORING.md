# Monitoring

Local observability for the micro-ecommerce platform: Prometheus metrics, Grafana dashboards, JSON logs, and HTTP health probes.

**Phase 20 — Complete**

## Stack

| Component | URL | Notes |
|-----------|-----|--------|
| Grafana | http://localhost:3002 | `admin` / `admin` |
| Prometheus | http://localhost:9090 | Scrape + alert rules |
| Gateway metrics | http://localhost:8000/metrics | Prometheus text format |
| RabbitMQ Prometheus | http://localhost:15692/metrics | Plugin `rabbitmq_prometheus` |
| MySQL exporter | http://localhost:9104/metrics | |
| Redis exporter | http://localhost:9121/metrics | |
| Blackbox exporter | http://localhost:9115 | Probes each service `/health` |

```bash
docker compose up -d prometheus grafana mysql-exporter redis-exporter blackbox-exporter
```

Existing RabbitMQ volumes may need a restart after the `enabled_plugins` mount is added:

```bash
docker compose up -d --force-recreate rabbitmq
```

## What is measured

- **RED (gateway):** request rate, status class (`2xx`/`4xx`/`5xx`), latency histogram (`ecommerce_http_*`).
- **Health:** blackbox HTTP probes against every Laravel `/health` endpoint.
- **Infrastructure:** MySQL, Redis, and RabbitMQ exporters.
- **Logs:** JSON on `stderr` (`LOG_CHANNEL=stderr` + `JsonFormatter`). Each request carries `correlation_id` / `request_id` via `Log::withContext`. Gateway also emits `http.request` lines (skips `/health` and `/metrics`).

## Alert rules

Defined in `infrastructure/docker/prometheus/alerts.yml`:

| Alert | Meaning |
|-------|---------|
| `GatewayDown` | `/metrics` scrape failed |
| `ServiceHealthFailing` | A service `/health` probe failed for 2m |
| `GatewayHighErrorRate` | 5xx share > 5% for 5m |
| `MySQLExporterDown` / `RedisExporterDown` | Exporter scrape failed |

There is no Alertmanager in this phase. Rules are visible under Prometheus → Alerts.

## Correlate a request

1. Read `X-Correlation-ID` from the HTTP response (or the JSON log field `correlation_id`).
2. Search container logs: `docker compose logs api-gateway | findstr <id>` (PowerShell) or `grep`.
3. Gateway logs include method, path, status, and duration for API calls.

## Related

- [TESTING.md](TESTING.md) — PHPUnit includes `GatewayMetricsTest`
- [DEVELOPMENT.md](DEVELOPMENT.md) — local ports
- [DEPLOYMENT.md](DEPLOYMENT.md) — production monitoring belongs with Kubernetes (Phase 22)
