<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('order_id');
            $table->uuid('user_id');
            $table->string('gateway', 30);
            $table->string('status', 30);
            $table->decimal('amount', 12, 2);
            $table->string('currency', 3)->default('USD');
            $table->string('gateway_payment_id')->nullable();
            $table->string('checkout_url')->nullable();
            $table->string('idempotency_key', 100)->nullable()->unique();
            $table->string('failure_reason')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'status']);
            $table->index('order_id');
        });

        Schema::create('transactions', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('payment_id');
            $table->string('type', 30);
            $table->string('status', 30);
            $table->decimal('amount', 12, 2);
            $table->string('gateway_transaction_id')->nullable();
            $table->json('raw_response')->nullable();
            $table->string('error_code')->nullable();
            $table->string('error_message')->nullable();
            $table->timestamps();

            $table->index('payment_id');
        });

        Schema::create('refunds', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('payment_id');
            $table->uuid('order_id');
            $table->decimal('amount', 12, 2);
            $table->string('currency', 3)->default('USD');
            $table->string('status', 30)->default('pending');
            $table->string('reason')->nullable();
            $table->string('gateway_refund_id')->nullable();
            $table->string('idempotency_key', 100)->nullable()->unique();
            $table->timestamps();

            $table->index('payment_id');
            $table->index('order_id');
        });

        Schema::create('webhook_logs', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->string('gateway', 30);
            $table->string('event_type')->nullable();
            $table->string('external_id')->nullable();
            $table->json('payload');
            $table->string('signature')->nullable();
            $table->boolean('signature_valid')->default(false);
            $table->string('processing_status', 30)->default('received');
            $table->text('processing_error')->nullable();
            $table->timestamps();

            $table->index(['gateway', 'created_at']);
            $table->index('external_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('webhook_logs');
        Schema::dropIfExists('refunds');
        Schema::dropIfExists('transactions');
        Schema::dropIfExists('payments');
    }
};
