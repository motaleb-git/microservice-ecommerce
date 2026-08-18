<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('daily_sales', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->date('sale_date')->unique();
            $table->unsignedInteger('order_count')->default(0);
            $table->unsignedInteger('paid_order_count')->default(0);
            $table->unsignedInteger('cancelled_order_count')->default(0);
            $table->decimal('gross_revenue', 14, 2)->default(0);
            $table->decimal('net_revenue', 14, 2)->default(0);
            $table->decimal('refund_amount', 14, 2)->default(0);
            $table->unsignedInteger('refund_count')->default(0);
            $table->timestamps();
        });

        Schema::create('monthly_sales', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->string('year_month', 7)->unique();
            $table->unsignedInteger('order_count')->default(0);
            $table->unsignedInteger('paid_order_count')->default(0);
            $table->decimal('gross_revenue', 14, 2)->default(0);
            $table->decimal('net_revenue', 14, 2)->default(0);
            $table->decimal('refund_amount', 14, 2)->default(0);
            $table->unsignedInteger('refund_count')->default(0);
            $table->timestamps();
        });

        Schema::create('product_metrics', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('product_id')->unique();
            $table->string('sku', 100)->nullable();
            $table->string('name')->nullable();
            $table->uuid('category_id')->nullable();
            $table->unsignedInteger('units_sold')->default(0);
            $table->decimal('revenue', 14, 2)->default(0);
            $table->unsignedInteger('order_count')->default(0);
            $table->unsignedInteger('review_count')->default(0);
            $table->decimal('rating_sum', 12, 2)->default(0);
            $table->timestamps();

            $table->index('category_id');
            $table->index(['units_sold', 'revenue']);
        });

        Schema::create('category_metrics', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('category_id')->unique();
            $table->unsignedInteger('units_sold')->default(0);
            $table->decimal('revenue', 14, 2)->default(0);
            $table->unsignedInteger('order_count')->default(0);
            $table->unsignedInteger('product_count')->default(0);
            $table->timestamps();
        });

        Schema::create('customer_metrics', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->date('metric_date')->unique();
            $table->unsignedInteger('new_customers')->default(0);
            $table->unsignedInteger('total_customers')->default(0);
            $table->timestamps();
        });

        Schema::create('conversion_events', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->string('event_type', 50);
            $table->uuid('user_id')->nullable();
            $table->uuid('session_id')->nullable();
            $table->json('payload')->nullable();
            $table->timestamp('occurred_at');
            $table->timestamps();

            $table->index(['event_type', 'occurred_at']);
        });

        Schema::create('metric_counters', function (Blueprint $table): void {
            $table->string('key')->primary();
            $table->decimal('value', 16, 2)->default(0);
            $table->timestamps();
        });

        Schema::create('processed_events', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('event_id')->unique();
            $table->string('event_type');
            $table->timestamp('processed_at');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('processed_events');
        Schema::dropIfExists('metric_counters');
        Schema::dropIfExists('conversion_events');
        Schema::dropIfExists('customer_metrics');
        Schema::dropIfExists('category_metrics');
        Schema::dropIfExists('product_metrics');
        Schema::dropIfExists('monthly_sales');
        Schema::dropIfExists('daily_sales');
    }
};
