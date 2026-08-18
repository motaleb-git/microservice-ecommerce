<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('coupons', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->string('code', 50)->unique();
            $table->string('name');
            $table->string('type', 30);
            $table->decimal('value', 12, 2);
            $table->decimal('min_order_amount', 12, 2)->nullable();
            $table->decimal('max_discount_amount', 12, 2)->nullable();
            $table->unsignedInteger('usage_limit')->nullable();
            $table->unsignedInteger('usage_limit_per_user')->nullable();
            $table->unsignedInteger('used_count')->default(0);
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('coupon_rules', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('coupon_id');
            $table->string('rule_type', 30);
            $table->uuid('target_id');
            $table->timestamps();

            $table->index(['coupon_id', 'rule_type']);
        });

        Schema::create('coupon_usages', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('coupon_id');
            $table->uuid('user_id')->nullable();
            $table->uuid('order_id')->nullable();
            $table->decimal('discount_amount', 12, 2);
            $table->string('status', 30)->default('applied');
            $table->timestamps();

            $table->index(['coupon_id', 'user_id']);
            $table->index('order_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('coupon_usages');
        Schema::dropIfExists('coupon_rules');
        Schema::dropIfExists('coupons');
    }
};
