<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shipping_methods', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->string('code', 50)->unique();
            $table->string('name');
            $table->string('carrier', 100);
            $table->string('description')->nullable();
            $table->unsignedSmallInteger('estimated_days_min')->default(3);
            $table->unsignedSmallInteger('estimated_days_max')->default(7);
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('shipping_zones', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->string('code', 50)->unique();
            $table->string('name');
            $table->json('countries');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('shipping_rates', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('shipping_method_id');
            $table->uuid('shipping_zone_id');
            $table->decimal('base_rate', 12, 2);
            $table->decimal('per_kg_rate', 12, 2)->default(0);
            $table->decimal('min_order_amount', 12, 2)->nullable();
            $table->decimal('max_order_amount', 12, 2)->nullable();
            $table->string('currency', 3)->default('USD');
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['shipping_method_id', 'shipping_zone_id'], 'shipping_rates_method_zone_unique');
            $table->index('shipping_zone_id');
        });

        Schema::create('shipments', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('order_id')->unique();
            $table->uuid('user_id');
            $table->uuid('shipping_method_id');
            $table->string('status', 30);
            $table->string('carrier', 100);
            $table->string('tracking_number')->nullable()->unique();
            $table->decimal('shipping_cost', 12, 2)->default(0);
            $table->string('currency', 3)->default('USD');
            $table->json('shipping_address');
            $table->timestamp('estimated_delivery')->nullable();
            $table->timestamp('shipped_at')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->string('idempotency_key', 100)->nullable()->unique();
            $table->timestamps();

            $table->index(['user_id', 'status']);
            $table->index('shipping_method_id');
        });

        Schema::create('tracking_events', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('shipment_id');
            $table->string('status', 30);
            $table->string('description')->nullable();
            $table->string('location')->nullable();
            $table->timestamp('occurred_at');
            $table->timestamps();

            $table->index(['shipment_id', 'occurred_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tracking_events');
        Schema::dropIfExists('shipments');
        Schema::dropIfExists('shipping_rates');
        Schema::dropIfExists('shipping_zones');
        Schema::dropIfExists('shipping_methods');
    }
};
