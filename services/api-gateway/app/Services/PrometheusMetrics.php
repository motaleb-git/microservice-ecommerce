<?php

declare(strict_types=1);

namespace App\Services;

use Illuminate\Support\Facades\Cache;

final class PrometheusMetrics
{
    private const HTTP_TOTAL = 'ecommerce_http_requests_total';

    private const HTTP_DURATION_BUCKET = 'ecommerce_http_request_duration_seconds_bucket';

    private const HTTP_DURATION_SUM = 'ecommerce_http_request_duration_seconds_sum';

    private const HTTP_DURATION_COUNT = 'ecommerce_http_request_duration_seconds_count';

    /**
     * @var list<float>
     */
    private const BUCKETS = [0.005, 0.01, 0.025, 0.05, 0.1, 0.25, 0.5, 1.0, 2.5, 5.0, 10.0];

    public function observeHttp(string $method, string $pathGroup, int $status, float $seconds): void
    {
        $method = strtoupper($method);
        $class = ((int) floor($status / 100)).'xx';
        $seconds = max(0.0, $seconds);

        $this->incr(self::HTTP_TOTAL, [
            'method' => $method,
            'path' => $pathGroup,
            'status' => $class,
        ]);

        $this->incr(self::HTTP_DURATION_COUNT, []);
        $this->addFloat(self::HTTP_DURATION_SUM, [], $seconds);

        foreach (self::BUCKETS as $le) {
            if ($seconds <= $le) {
                $this->incr(self::HTTP_DURATION_BUCKET, ['le' => $this->formatLe($le)]);
            }
        }

        $this->incr(self::HTTP_DURATION_BUCKET, ['le' => '+Inf']);
    }

    public function render(): string
    {
        $lines = [
            '# HELP ecommerce_up 1 when the process can serve metrics.',
            '# TYPE ecommerce_up gauge',
            'ecommerce_up 1',
            '',
            '# HELP ecommerce_http_requests_total HTTP requests handled by the API gateway.',
            '# TYPE ecommerce_http_requests_total counter',
        ];

        $totals = $this->readPrefixed(self::HTTP_TOTAL);
        if ($totals === []) {
            $lines[] = 'ecommerce_http_requests_total{method="GET",path="none",status="2xx"} 0';
        } else {
            foreach ($totals as $item) {
                $lines[] = $this->formatMetric(self::HTTP_TOTAL, $item['labels'], $item['value']);
            }
        }

        $lines[] = '';
        $lines[] = '# HELP ecommerce_http_request_duration_seconds Gateway HTTP request duration.';
        $lines[] = '# TYPE ecommerce_http_request_duration_seconds histogram';

        $buckets = $this->readPrefixed(self::HTTP_DURATION_BUCKET);
        usort($buckets, static function (array $a, array $b): int {
            $left = $a['labels']['le'] ?? '';
            $right = $b['labels']['le'] ?? '';
            if ($left === '+Inf') {
                return 1;
            }
            if ($right === '+Inf') {
                return -1;
            }

            return (float) $left <=> (float) $right;
        });

        foreach ($buckets as $item) {
            $lines[] = $this->formatMetric(self::HTTP_DURATION_BUCKET, $item['labels'], $item['value']);
        }

        $sum = $this->readPrefixed(self::HTTP_DURATION_SUM);
        $count = $this->readPrefixed(self::HTTP_DURATION_COUNT);
        $lines[] = $this->formatMetric(self::HTTP_DURATION_SUM, $sum[0]['labels'] ?? [], $sum[0]['value'] ?? 0.0);
        $lines[] = $this->formatMetric(self::HTTP_DURATION_COUNT, $count[0]['labels'] ?? [], $count[0]['value'] ?? 0);

        return implode("\n", $lines)."\n";
    }

    /**
     * @param  array<string, string>  $labels
     */
    private function incr(string $name, array $labels, int $by = 1): void
    {
        $key = $this->cacheKey($name, $labels);
        $current = (int) Cache::get($key, 0);
        Cache::forever($key, $current + $by);
    }

    /**
     * @param  array<string, string>  $labels
     */
    private function addFloat(string $name, array $labels, float $by): void
    {
        $key = $this->cacheKey($name, $labels);
        $current = (float) Cache::get($key, 0);
        Cache::forever($key, $current + $by);
    }

    /**
     * @return list<array{labels: array<string, string>, value: float}>
     */
    private function readPrefixed(string $name): array
    {
        $prefix = 'metrics:'.$name.':';
        $rows = [];

        foreach ($this->keys($prefix) as $key) {
            $encoded = substr($key, strlen($prefix));
            $labels = $encoded === '_' ? [] : $this->decodeLabels($encoded);
            $rows[] = [
                'labels' => $labels,
                'value' => (float) Cache::get($key, 0),
            ];
        }

        return $rows;
    }

    /**
     * @return list<string>
     */
    private function keys(string $prefix): array
    {
        $indexKey = 'metrics:index';
        /** @var list<string> $index */
        $index = Cache::get($indexKey, []);

        return array_values(array_filter(
            $index,
            static fn (string $key): bool => str_starts_with($key, $prefix),
        ));
    }

    /**
     * @param  array<string, string>  $labels
     */
    private function cacheKey(string $name, array $labels): string
    {
        ksort($labels);
        $encoded = $labels === [] ? '_' : $this->encodeLabels($labels);
        $key = 'metrics:'.$name.':'.$encoded;

        $indexKey = 'metrics:index';
        /** @var list<string> $index */
        $index = Cache::get($indexKey, []);
        if (! in_array($key, $index, true)) {
            $index[] = $key;
            Cache::forever($indexKey, $index);
        }

        return $key;
    }

    /**
     * @param  array<string, string>  $labels
     */
    private function encodeLabels(array $labels): string
    {
        return rawurlencode(json_encode($labels, JSON_THROW_ON_ERROR));
    }

    /**
     * @return array<string, string>
     */
    private function decodeLabels(string $encoded): array
    {
        $decoded = json_decode(rawurldecode($encoded), true);

        if (! is_array($decoded)) {
            return [];
        }

        /** @var array<string, string> $decoded */
        return $decoded;
    }

    /**
     * @param  array<string, string>  $labels
     */
    private function formatMetric(string $name, array $labels, float $value): string
    {
        if ($labels === []) {
            return sprintf('%s %s', $name, $this->formatValue($value));
        }

        $parts = [];
        foreach ($labels as $label => $labelValue) {
            $parts[] = sprintf('%s="%s"', $label, $this->escape($labelValue));
        }

        return sprintf('%s{%s} %s', $name, implode(',', $parts), $this->formatValue($value));
    }

    private function formatValue(float $value): string
    {
        if (floor($value) == $value) {
            return (string) (int) $value;
        }

        return rtrim(rtrim(sprintf('%.6f', $value), '0'), '.');
    }

    private function formatLe(float $le): string
    {
        return rtrim(rtrim(sprintf('%.3f', $le), '0'), '.');
    }

    private function escape(string $value): string
    {
        return str_replace(['\\', "\n", '"'], ['\\\\', '\\n', '\\"'], $value);
    }
}
