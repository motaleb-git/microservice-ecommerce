<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('profiles', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('auth_user_id')->unique();
            $table->string('name');
            $table->string('email');
            $table->string('phone', 30)->nullable();
            $table->string('avatar_url')->nullable();
            $table->timestamps();

            $table->index('email');
        });

        Schema::create('addresses', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('auth_user_id');
            $table->string('type', 20);
            $table->string('label', 100)->nullable();
            $table->string('first_name', 100);
            $table->string('last_name', 100);
            $table->string('phone', 30)->nullable();
            $table->string('address_line_1');
            $table->string('address_line_2')->nullable();
            $table->string('city', 100);
            $table->string('state', 100)->nullable();
            $table->string('postal_code', 20);
            $table->char('country', 2);
            $table->boolean('is_default')->default(false);
            $table->timestamps();

            $table->index(['auth_user_id', 'type']);
            $table->index(['auth_user_id', 'is_default']);
        });

        Schema::create('preferences', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('auth_user_id')->unique();
            $table->string('language', 10)->default('en');
            $table->string('currency', 3)->default('USD');
            $table->boolean('notification_email')->default(true);
            $table->boolean('notification_sms')->default(false);
            $table->boolean('notification_push')->default(true);
            $table->timestamps();
        });

        Schema::create('processed_events', function (Blueprint $table): void {
            $table->uuid('event_id')->primary();
            $table->string('event_name');
            $table->timestamp('processed_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('processed_events');
        Schema::dropIfExists('preferences');
        Schema::dropIfExists('addresses');
        Schema::dropIfExists('profiles');
    }
};
