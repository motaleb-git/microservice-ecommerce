<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('media_files', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->string('original_name');
            $table->string('mime_type', 127);
            $table->unsignedBigInteger('size');
            $table->string('disk', 32)->default('s3');
            $table->string('path');
            $table->string('url');
            $table->string('visibility', 16)->default('public');
            $table->string('type', 32)->default('other');
            $table->uuid('owner_id')->nullable();
            $table->uuid('product_id')->nullable();
            $table->json('variants')->nullable();
            $table->timestamps();

            $table->index('owner_id');
            $table->index('product_id');
            $table->index('type');
        });

        Schema::create('processed_events', function (Blueprint $table): void {
            $table->string('event_id')->primary();
            $table->string('event_name');
            $table->timestamp('processed_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('processed_events');
        Schema::dropIfExists('media_files');
    }
};
