<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\CategoryMetric;
use App\Models\ConversionEvent;
use App\Models\CustomerMetric;
use App\Models\DailySale;
use App\Models\MetricCounter;
use App\Models\MonthlySale;
use App\Models\ProcessedEvent;
use App\Models\ProductMetric;
use Carbon\CarbonInterface;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class AnalyticsService
{
    public const COUNTER_CUSTOMERS = 'total_customers';

    public const COUNTER_PRODUCTS = 'total_products';

    public const COUNTER_ORDERS = 'total_orders';

    public const COUNTER_PAID_ORDERS = 'paid_orders';

    public const COUNTER_PENDING_ORDERS = 'pending_orders';

    public const COUNTER_CANCELLED_ORDERS = 'cancelled_orders';

    public const COUNTER_FAILED_PAYMENTS = 'failed_payments';

    public const COUNTER_REFUNDS = 'refund_count';

    public const COUNTER_REFUND_AMOUNT = 'refund_amount';

    public const COUNTER_GROSS_REVENUE = 'gross_revenue';

    public const COUNTER_NET_REVENUE = 'net_revenue';

    public const COUNTER_COUPONS = 'coupons_applied';

    public const COUNTER_REVIEWS = 'reviews_created';

    public const COUNTER_SESSIONS = 'sessions';

    /**
     * @param  array{event: string, event_id: string, occurred_at?: string|null, data: array<string, mixed>}  $event
     */
    public function consumeEvent(array $event): array
    {
        return DB::transaction(function () use ($event): array {
            $eventId = (string) $event['event_id'];
            $eventType = (string) $event['event'];

            if (ProcessedEvent::query()->where('event_id', $eventId)->exists()) {
                return ['processed' => false, 'action' => 'duplicate'];
            }

            $occurredAt = isset($event['occurred_at'])
                ? Carbon::parse((string) $event['occurred_at'])
                : now();

            $data = (array) ($event['data'] ?? []);

            $action = match ($eventType) {
                'UserRegistered' => $this->handleUserRegistered($data, $occurredAt),
                'OrderCreated' => $this->handleOrderCreated($data, $occurredAt),
                'PaymentSucceeded' => $this->handlePaymentSucceeded($data, $occurredAt),
                'PaymentFailed' => $this->handlePaymentFailed($data, $occurredAt),
                'OrderCancelled' => $this->handleOrderCancelled($data, $occurredAt),
                'RefundCreated' => $this->handleRefundCreated($data, $occurredAt),
                'ProductCreated' => $this->handleProductCreated($data),
                'CouponApplied' => $this->handleCouponApplied($data, $occurredAt),
                'ReviewCreated' => $this->handleReviewCreated($data),
                default => 'ignored',
            };

            ProcessedEvent::query()->create([
                'id' => (string) Str::uuid(),
                'event_id' => $eventId,
                'event_type' => $eventType,
                'processed_at' => now(),
            ]);

            return [
                'processed' => $action !== 'ignored',
                'action' => $action,
                'event_id' => $eventId,
            ];
        });
    }

    /**
     * @return array<string, mixed>
     */
    public function dashboard(): array
    {
        $gross = $this->counter(self::COUNTER_GROSS_REVENUE);
        $paidOrders = (int) $this->counter(self::COUNTER_PAID_ORDERS);
        $sessions = max(1, (int) $this->counter(self::COUNTER_SESSIONS));
        $orders = (int) $this->counter(self::COUNTER_ORDERS);

        return [
            'total_revenue' => $gross,
            'net_revenue' => $this->counter(self::COUNTER_NET_REVENUE),
            'total_orders' => $orders,
            'paid_orders' => $paidOrders,
            'pending_orders' => (int) $this->counter(self::COUNTER_PENDING_ORDERS),
            'cancelled_orders' => (int) $this->counter(self::COUNTER_CANCELLED_ORDERS),
            'total_customers' => (int) $this->counter(self::COUNTER_CUSTOMERS),
            'total_products' => (int) $this->counter(self::COUNTER_PRODUCTS),
            'average_order_value' => $paidOrders > 0 ? round($gross / $paidOrders, 2) : 0.0,
            'conversion_rate' => round(($orders / $sessions) * 100, 2),
            'refunds' => [
                'count' => (int) $this->counter(self::COUNTER_REFUNDS),
                'amount' => $this->counter(self::COUNTER_REFUND_AMOUNT),
            ],
            'failed_payments' => (int) $this->counter(self::COUNTER_FAILED_PAYMENTS),
            'coupons_applied' => (int) $this->counter(self::COUNTER_COUPONS),
            'reviews_created' => (int) $this->counter(self::COUNTER_REVIEWS),
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function revenue(?string $from = null, ?string $to = null): array
    {
        return DailySale::query()
            ->when($from, fn ($q) => $q->whereDate('sale_date', '>=', $from))
            ->when($to, fn ($q) => $q->whereDate('sale_date', '<=', $to))
            ->orderBy('sale_date')
            ->get()
            ->map(fn (DailySale $row): array => [
                'date' => $row->sale_date?->toDateString(),
                'gross_revenue' => (float) $row->gross_revenue,
                'net_revenue' => (float) $row->net_revenue,
                'refund_amount' => (float) $row->refund_amount,
            ])
            ->all();
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function orders(?string $from = null, ?string $to = null): array
    {
        return DailySale::query()
            ->when($from, fn ($q) => $q->whereDate('sale_date', '>=', $from))
            ->when($to, fn ($q) => $q->whereDate('sale_date', '<=', $to))
            ->orderBy('sale_date')
            ->get()
            ->map(fn (DailySale $row): array => [
                'date' => $row->sale_date?->toDateString(),
                'order_count' => $row->order_count,
                'paid_order_count' => $row->paid_order_count,
                'cancelled_order_count' => $row->cancelled_order_count,
            ])
            ->all();
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function customers(?string $from = null, ?string $to = null): array
    {
        return CustomerMetric::query()
            ->when($from, fn ($q) => $q->whereDate('metric_date', '>=', $from))
            ->when($to, fn ($q) => $q->whereDate('metric_date', '<=', $to))
            ->orderBy('metric_date')
            ->get()
            ->map(fn (CustomerMetric $row): array => [
                'date' => $row->metric_date?->toDateString(),
                'new_customers' => $row->new_customers,
                'total_customers' => $row->total_customers,
            ])
            ->all();
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function topProducts(int $limit = 10): array
    {
        return ProductMetric::query()
            ->orderByDesc('revenue')
            ->limit(min(max($limit, 1), 50))
            ->get()
            ->map(fn (ProductMetric $row): array => [
                'product_id' => $row->product_id,
                'sku' => $row->sku,
                'name' => $row->name,
                'units_sold' => $row->units_sold,
                'revenue' => (float) $row->revenue,
                'order_count' => $row->order_count,
                'average_rating' => $row->review_count > 0
                    ? round((float) $row->rating_sum / $row->review_count, 2)
                    : null,
            ])
            ->all();
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function topCategories(int $limit = 10): array
    {
        return CategoryMetric::query()
            ->orderByDesc('revenue')
            ->limit(min(max($limit, 1), 50))
            ->get()
            ->map(fn (CategoryMetric $row): array => [
                'category_id' => $row->category_id,
                'units_sold' => $row->units_sold,
                'revenue' => (float) $row->revenue,
                'order_count' => $row->order_count,
                'product_count' => $row->product_count,
            ])
            ->all();
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function dailySales(?string $from = null, ?string $to = null): array
    {
        return DailySale::query()
            ->when($from, fn ($q) => $q->whereDate('sale_date', '>=', $from))
            ->when($to, fn ($q) => $q->whereDate('sale_date', '<=', $to))
            ->orderBy('sale_date')
            ->get()
            ->map(fn (DailySale $row): array => [
                'date' => $row->sale_date?->toDateString(),
                'order_count' => $row->order_count,
                'paid_order_count' => $row->paid_order_count,
                'cancelled_order_count' => $row->cancelled_order_count,
                'gross_revenue' => (float) $row->gross_revenue,
                'net_revenue' => (float) $row->net_revenue,
                'refund_amount' => (float) $row->refund_amount,
                'refund_count' => $row->refund_count,
            ])
            ->all();
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function monthlySales(?string $from = null, ?string $to = null): array
    {
        return MonthlySale::query()
            ->when($from, fn ($q) => $q->where('year_month', '>=', substr((string) $from, 0, 7)))
            ->when($to, fn ($q) => $q->where('year_month', '<=', substr((string) $to, 0, 7)))
            ->orderBy('year_month')
            ->get()
            ->map(fn (MonthlySale $row): array => [
                'year_month' => $row->year_month,
                'order_count' => $row->order_count,
                'paid_order_count' => $row->paid_order_count,
                'gross_revenue' => (float) $row->gross_revenue,
                'net_revenue' => (float) $row->net_revenue,
                'refund_amount' => (float) $row->refund_amount,
                'refund_count' => $row->refund_count,
            ])
            ->all();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function handleUserRegistered(array $data, CarbonInterface $occurredAt): string
    {
        $this->incrementCounter(self::COUNTER_CUSTOMERS, 1);
        $total = (int) $this->counter(self::COUNTER_CUSTOMERS);

        $metric = $this->dailyCustomerMetric($occurredAt);
        $metric->update([
            'new_customers' => $metric->new_customers + 1,
            'total_customers' => $total,
        ]);

        ConversionEvent::query()->create([
            'id' => (string) Str::uuid(),
            'event_type' => 'user_registered',
            'user_id' => isset($data['user_id']) ? (string) $data['user_id'] : null,
            'payload' => $data,
            'occurred_at' => $occurredAt,
        ]);

        return 'customer_incremented';
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function handleOrderCreated(array $data, CarbonInterface $occurredAt): string
    {
        $this->incrementCounter(self::COUNTER_ORDERS, 1);
        $this->incrementCounter(self::COUNTER_PENDING_ORDERS, 1);
        $this->incrementCounter(self::COUNTER_SESSIONS, 1);

        $daily = $this->dailySale($occurredAt);
        $daily->update(['order_count' => $daily->order_count + 1]);

        $monthly = $this->monthlySale($occurredAt);
        $monthly->update(['order_count' => $monthly->order_count + 1]);

        foreach ((array) ($data['items'] ?? []) as $item) {
            $productId = (string) ($item['product_id'] ?? '');
            if ($productId === '') {
                continue;
            }

            $qty = (int) ($item['quantity'] ?? 1);
            $lineTotal = (float) ($item['line_total'] ?? (($item['unit_price'] ?? 0) * $qty));
            $categoryId = isset($item['category_id']) ? (string) $item['category_id'] : null;

            $product = $this->productMetric($productId, [
                'sku' => $item['sku'] ?? null,
                'name' => $item['name'] ?? null,
                'category_id' => $categoryId,
            ]);
            $product->update([
                'units_sold' => $product->units_sold + $qty,
                'revenue' => (float) $product->revenue + $lineTotal,
                'order_count' => $product->order_count + 1,
            ]);

            if ($categoryId) {
                $category = $this->categoryMetric($categoryId);
                $category->update([
                    'units_sold' => $category->units_sold + $qty,
                    'revenue' => (float) $category->revenue + $lineTotal,
                    'order_count' => $category->order_count + 1,
                ]);
            }
        }

        ConversionEvent::query()->create([
            'id' => (string) Str::uuid(),
            'event_type' => 'order_created',
            'user_id' => isset($data['user_id']) ? (string) $data['user_id'] : null,
            'payload' => $data,
            'occurred_at' => $occurredAt,
        ]);

        return 'order_tracked';
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function handlePaymentSucceeded(array $data, CarbonInterface $occurredAt): string
    {
        $amount = (float) ($data['amount'] ?? 0);

        $this->incrementCounter(self::COUNTER_PAID_ORDERS, 1);
        $this->incrementCounter(self::COUNTER_PENDING_ORDERS, -1);
        $this->incrementCounter(self::COUNTER_GROSS_REVENUE, $amount);
        $this->incrementCounter(self::COUNTER_NET_REVENUE, $amount);

        $daily = $this->dailySale($occurredAt);
        $daily->update([
            'paid_order_count' => $daily->paid_order_count + 1,
            'gross_revenue' => (float) $daily->gross_revenue + $amount,
            'net_revenue' => (float) $daily->net_revenue + $amount,
        ]);

        $monthly = $this->monthlySale($occurredAt);
        $monthly->update([
            'paid_order_count' => $monthly->paid_order_count + 1,
            'gross_revenue' => (float) $monthly->gross_revenue + $amount,
            'net_revenue' => (float) $monthly->net_revenue + $amount,
        ]);

        return 'revenue_updated';
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function handlePaymentFailed(array $data, CarbonInterface $occurredAt): string
    {
        $this->incrementCounter(self::COUNTER_FAILED_PAYMENTS, 1);

        ConversionEvent::query()->create([
            'id' => (string) Str::uuid(),
            'event_type' => 'payment_failed',
            'user_id' => isset($data['user_id']) ? (string) $data['user_id'] : null,
            'payload' => $data,
            'occurred_at' => $occurredAt,
        ]);

        return 'failed_payment_tracked';
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function handleOrderCancelled(array $data, CarbonInterface $occurredAt): string
    {
        $this->incrementCounter(self::COUNTER_CANCELLED_ORDERS, 1);
        $this->incrementCounter(self::COUNTER_PENDING_ORDERS, -1);

        $daily = $this->dailySale($occurredAt);
        $daily->update(['cancelled_order_count' => $daily->cancelled_order_count + 1]);

        return 'order_cancelled';
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function handleRefundCreated(array $data, CarbonInterface $occurredAt): string
    {
        $amount = (float) ($data['amount'] ?? 0);

        $this->incrementCounter(self::COUNTER_REFUNDS, 1);
        $this->incrementCounter(self::COUNTER_REFUND_AMOUNT, $amount);
        $this->incrementCounter(self::COUNTER_NET_REVENUE, -$amount);

        $daily = $this->dailySale($occurredAt);
        $daily->update([
            'refund_count' => $daily->refund_count + 1,
            'refund_amount' => (float) $daily->refund_amount + $amount,
            'net_revenue' => (float) $daily->net_revenue - $amount,
        ]);

        $monthly = $this->monthlySale($occurredAt);
        $monthly->update([
            'refund_count' => $monthly->refund_count + 1,
            'refund_amount' => (float) $monthly->refund_amount + $amount,
            'net_revenue' => (float) $monthly->net_revenue - $amount,
        ]);

        return 'refund_tracked';
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function handleProductCreated(array $data): string
    {
        $this->incrementCounter(self::COUNTER_PRODUCTS, 1);

        $productId = (string) ($data['product_id'] ?? '');
        if ($productId !== '') {
            $this->productMetric($productId, [
                'sku' => $data['sku'] ?? null,
                'name' => $data['name'] ?? null,
                'category_id' => $data['category_id'] ?? null,
            ]);

            if (! empty($data['category_id'])) {
                $category = $this->categoryMetric((string) $data['category_id']);
                $category->update(['product_count' => $category->product_count + 1]);
            }
        }

        return 'product_counted';
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function handleCouponApplied(array $data, CarbonInterface $occurredAt): string
    {
        $this->incrementCounter(self::COUNTER_COUPONS, 1);

        ConversionEvent::query()->create([
            'id' => (string) Str::uuid(),
            'event_type' => 'coupon_applied',
            'user_id' => isset($data['user_id']) ? (string) $data['user_id'] : null,
            'payload' => $data,
            'occurred_at' => $occurredAt,
        ]);

        return 'coupon_tracked';
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function handleReviewCreated(array $data): string
    {
        $this->incrementCounter(self::COUNTER_REVIEWS, 1);

        $productId = (string) ($data['product_id'] ?? '');
        if ($productId !== '') {
            $product = $this->productMetric($productId);
            $product->update([
                'review_count' => $product->review_count + 1,
                'rating_sum' => (float) $product->rating_sum + (float) ($data['rating'] ?? 0),
            ]);
        }

        return 'review_tracked';
    }

    private function counter(string $key): float
    {
        return (float) (MetricCounter::query()->where('key', $key)->value('value') ?? 0);
    }

    private function incrementCounter(string $key, float $amount): void
    {
        $counter = MetricCounter::query()->firstOrCreate(
            ['key' => $key],
            ['value' => 0],
        );

        $counter->update([
            'value' => max(0, (float) $counter->value + $amount),
        ]);
    }

    private function dailySale(CarbonInterface $date): DailySale
    {
        $saleDate = $date->toDateString();

        $existing = DailySale::query()->whereDate('sale_date', $saleDate)->first();
        if ($existing !== null) {
            return $existing;
        }

        try {
            return DailySale::query()->create([
                'id' => (string) Str::uuid(),
                'sale_date' => $saleDate,
            ]);
        } catch (UniqueConstraintViolationException) {
            return DailySale::query()->whereDate('sale_date', $saleDate)->firstOrFail();
        }
    }

    private function monthlySale(CarbonInterface $date): MonthlySale
    {
        return MonthlySale::query()->firstOrCreate(
            ['year_month' => $date->format('Y-m')],
            ['id' => (string) Str::uuid()],
        );
    }

    private function dailyCustomerMetric(CarbonInterface $date): CustomerMetric
    {
        $metricDate = $date->toDateString();

        $existing = CustomerMetric::query()->whereDate('metric_date', $metricDate)->first();
        if ($existing !== null) {
            return $existing;
        }

        try {
            return CustomerMetric::query()->create([
                'id' => (string) Str::uuid(),
                'metric_date' => $metricDate,
                'new_customers' => 0,
                'total_customers' => (int) $this->counter(self::COUNTER_CUSTOMERS),
            ]);
        } catch (UniqueConstraintViolationException) {
            return CustomerMetric::query()->whereDate('metric_date', $metricDate)->firstOrFail();
        }
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function productMetric(string $productId, array $attributes = []): ProductMetric
    {
        $metric = ProductMetric::query()->firstOrCreate(
            ['product_id' => $productId],
            ['id' => (string) Str::uuid()],
        );

        $updates = array_filter([
            'sku' => $attributes['sku'] ?? null,
            'name' => $attributes['name'] ?? null,
            'category_id' => $attributes['category_id'] ?? null,
        ], fn ($value) => $value !== null && $value !== '');

        if ($updates !== []) {
            $metric->update($updates);
        }

        return $metric->fresh();
    }

    private function categoryMetric(string $categoryId): CategoryMetric
    {
        return CategoryMetric::query()->firstOrCreate(
            ['category_id' => $categoryId],
            ['id' => (string) Str::uuid()],
        );
    }
}
