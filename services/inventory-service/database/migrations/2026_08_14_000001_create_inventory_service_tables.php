<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('warehouses', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->string('name');
            $table->string('code', 50)->unique();
            $table->string('city', 100)->nullable();
            $table->char('country', 2)->nullable();
            $table->boolean('is_active')->default(true);
            $table->boolean('is_default')->default(false);
            $table->unsignedInteger('low_stock_threshold')->default(10);
            $table->timestamps();
        });

        Schema::create('stock_levels', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('warehouse_id');
            $table->string('sku', 100);
            $table->uuid('product_id')->nullable();
            $table->uuid('variant_id')->nullable();
            $table->integer('quantity')->default(0);
            $table->integer('reserved_quantity')->default(0);
            $table->unsignedInteger('low_stock_threshold')->nullable();
            $table->timestamps();

            $table->unique(['warehouse_id', 'sku']);
            $table->index('sku');
        });

        Schema::create('stock_reservations', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('order_id');
            $table->string('status', 20)->default('active');
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();

            $table->index(['order_id', 'status']);
        });

        Schema::create('stock_reservation_items', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('reservation_id');
            $table->uuid('warehouse_id');
            $table->string('sku', 100);
            $table->unsignedInteger('quantity');
            $table->timestamps();

            $table->index('reservation_id');
        });

        Schema::create('stock_movements', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('warehouse_id');
            $table->string('sku', 100);
            $table->string('type', 30);
            $table->integer('quantity_change');
            $table->integer('quantity_after');
            $table->string('reference_type', 50)->nullable();
            $table->uuid('reference_id')->nullable();
            $table->text('notes')->nullable();
            $table->uuid('created_by')->nullable();
            $table->timestamp('created_at');

            $table->index(['warehouse_id', 'sku']);
            $table->index(['reference_type', 'reference_id']);
        });

        Schema::create('stock_transfers', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('from_warehouse_id');
            $table->uuid('to_warehouse_id');
            $table->string('sku', 100);
            $table->unsignedInteger('quantity');
            $table->string('status', 20)->default('completed');
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['from_warehouse_id', 'to_warehouse_id']);
        });

        Schema::create('damaged_stock', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('warehouse_id');
            $table->string('sku', 100);
            $table->unsignedInteger('quantity');
            $table->string('reason', 100);
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['warehouse_id', 'sku']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('damaged_stock');
        Schema::dropIfExists('stock_transfers');
        Schema::dropIfExists('stock_movements');
        Schema::dropIfExists('stock_reservation_items');
        Schema::dropIfExists('stock_reservations');
        Schema::dropIfExists('stock_levels');
        Schema::dropIfExists('warehouses');
    }
};
