<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sync_changes', function (Blueprint $table): void {
            $table->bigIncrements('seq');
            $table->foreignUlid('school_id')->constrained()->cascadeOnDelete();
            $table->string('collection', 80);
            $table->ulid('record_id');
            $table->string('op', 16);
            $table->unsignedInteger('version');
            $table->timestamp('changed_at');
            $table->index(['school_id', 'seq']);
            $table->index(['school_id', 'collection', 'record_id', 'seq']);
        });
        Schema::create('sync_mutations', function (Blueprint $table): void {
            $table->id();
            $table->foreignUlid('school_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('device_id')->constrained()->cascadeOnDelete();
            $table->string('mid', 26);
            $table->string('collection', 80);
            $table->ulid('record_id');
            $table->json('result');
            $table->timestamp('created_at')->useCurrent();
            $table->unique(['device_id', 'mid']);
            $table->index(['school_id', 'created_at']);
        });
        Schema::create('sync_conflicts', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('school_id')->constrained()->cascadeOnDelete();
            $table->string('collection', 80);
            $table->ulid('record_id');
            $table->string('field', 80);
            $table->json('server_value')->nullable();
            $table->json('client_value')->nullable();
            $table->string('server_hlc', 120)->nullable();
            $table->string('client_hlc', 120)->nullable();
            $table->foreignUlid('created_by_device_id')->nullable()->constrained('devices')->nullOnDelete();
            $table->foreignUlid('resolved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('resolution', 16)->nullable();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();
            $table->index(['school_id', 'resolved_at', 'created_at']);
            $table->index(['school_id', 'collection', 'record_id']);
        });
        Schema::create('sync_devices_state', function (Blueprint $table): void {
            $table->id();
            $table->foreignUlid('school_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('device_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('last_cursor')->default(0);
            $table->bigInteger('clock_skew_ms')->default(0);
            $table->timestamp('last_synced_at')->nullable();
            $table->timestamps();
            $table->unique(['school_id', 'device_id']);
        });

        $tenant = static function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('school_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('version')->default(1);
            $table->json('fm')->nullable();
            $table->timestamps();
            $table->softDeletes();
        };
        Schema::create('news_posts', function (Blueprint $table) use ($tenant): void {
            $tenant($table);
            $table->string('title');
            $table->string('slug')->index();
            $table->text('excerpt')->nullable();
            $table->longText('body');
            $table->string('cover_media')->nullable();
            $table->string('status', 16)->default('draft');
            $table->timestamp('published_at')->nullable();
            $table->foreignUlid('author_id')->nullable()->constrained('users')->nullOnDelete();
            $table->unique(['school_id', 'slug']);
            $table->index(['school_id', 'status', 'updated_at']);
        });
        Schema::create('notices', function (Blueprint $table) use ($tenant): void {
            $tenant($table);
            $table->string('title');
            $table->longText('body');
            $table->json('audience')->nullable();
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->index(['school_id', 'starts_at', 'ends_at']);
        });
    }

    public function down(): void
    {
        foreach (['notices', 'news_posts', 'sync_devices_state', 'sync_conflicts', 'sync_mutations', 'sync_changes'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
