<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reviews', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('product_id');
            $table->uuid('user_id');
            $table->unsignedTinyInteger('rating');
            $table->string('title')->nullable();
            $table->text('body')->nullable();
            $table->string('status', 30)->default('pending');
            $table->boolean('verified_purchase')->default(false);
            $table->uuid('order_id')->nullable();
            $table->unsignedInteger('helpful_count')->default(0);
            $table->timestamps();

            $table->unique(['product_id', 'user_id']);
            $table->index(['product_id', 'status']);
            $table->index('user_id');
        });

        Schema::create('review_images', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('review_id');
            $table->string('url');
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index('review_id');
        });

        Schema::create('review_reports', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('review_id');
            $table->uuid('user_id');
            $table->string('reason');
            $table->string('status', 30)->default('open');
            $table->timestamps();

            $table->unique(['review_id', 'user_id']);
        });

        Schema::create('review_helpful_votes', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('review_id');
            $table->uuid('user_id');
            $table->timestamps();

            $table->unique(['review_id', 'user_id']);
        });

        Schema::create('review_moderation_log', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('review_id');
            $table->uuid('moderator_id')->nullable();
            $table->string('from_status', 30)->nullable();
            $table->string('to_status', 30);
            $table->string('note')->nullable();
            $table->timestamps();

            $table->index('review_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('review_moderation_log');
        Schema::dropIfExists('review_helpful_votes');
        Schema::dropIfExists('review_reports');
        Schema::dropIfExists('review_images');
        Schema::dropIfExists('reviews');
    }
};
