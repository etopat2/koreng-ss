<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('cms_pages')) {
            Schema::create('cms_pages', function (Blueprint $table): void {
                $table->ulid('id')->primary();
                $table->foreignUlid('school_id')->constrained()->cascadeOnDelete();
                $table->string('slug');
                $table->string('title');
                $table->string('meta_description', 320)->nullable();
                $table->string('status', 20)->default('published');
                $table->timestamps();
                $table->softDeletes();
                $table->unique(['school_id', 'slug']);
            });
        }
        if (! Schema::hasTable('cms_page_blocks')) {
            Schema::create('cms_page_blocks', function (Blueprint $table): void {
                $table->ulid('id')->primary();
                $table->foreignUlid('page_id')->constrained('cms_pages')->cascadeOnDelete();
                $table->unsignedSmallInteger('sort_order')->default(0);
                $table->string('type', 40)->default('text');
                $table->string('heading')->nullable();
                $table->longText('body')->nullable();
                $table->json('data')->nullable();
                $table->timestamps();
                $table->index(['page_id', 'sort_order']);
            });
        }
        foreach (['cms_staff_profiles', 'cms_partners', 'cms_gallery_albums', 'cms_downloads', 'cms_vacancies'] as $name) {
            if (Schema::hasTable($name)) {
                continue;
            }
            Schema::create($name, function (Blueprint $table) use ($name): void {
                $table->ulid('id')->primary();
                $table->foreignUlid('school_id')->constrained()->cascadeOnDelete();
                $table->string('slug');
                $table->string('title');
                $table->string('subtitle')->nullable();
                $table->text('description')->nullable();
                $table->string('image_url', 2048)->nullable();
                $table->json('data')->nullable();
                $table->boolean('is_public')->default(true);
                if ($name === 'cms_vacancies') {
                    $table->date('closes_at')->nullable();
                }
                $table->timestamps();
                $table->softDeletes();
                $table->unique(['school_id', 'slug']);
            });
        }
        if (! Schema::hasTable('cms_gallery_photos')) {
            Schema::create('cms_gallery_photos', function (Blueprint $table): void {
                $table->ulid('id')->primary();
                $table->foreignUlid('school_id')->constrained()->cascadeOnDelete();
                $table->foreignUlid('album_id')->constrained('cms_gallery_albums')->cascadeOnDelete();
                $table->string('image_url', 2048);
                $table->string('webp_url', 2048)->nullable();
                $table->text('srcset')->nullable();
                $table->string('caption')->nullable();
                $table->boolean('is_public')->default(false);
                $table->boolean('consent_public')->default(false);
                $table->unsignedSmallInteger('sort_order')->default(0);
                $table->timestamps();
                $table->softDeletes();
                $table->index(['school_id', 'album_id', 'is_public', 'consent_public'], 'cms_gallery_photos_public_idx');
            });
        }
        if (! Schema::hasIndex('cms_gallery_photos', 'cms_gallery_photos_public_idx')) {
            Schema::table('cms_gallery_photos', fn (Blueprint $table) => $table->index(['school_id', 'album_id', 'is_public', 'consent_public'], 'cms_gallery_photos_public_idx'));
        }
        if (! Schema::hasTable('enquiries')) {
            Schema::create('enquiries', function (Blueprint $table): void {
                $table->ulid('id')->primary();
                $table->foreignUlid('school_id')->constrained()->cascadeOnDelete();
                $table->string('name', 120);
                $table->string('email')->nullable();
                $table->string('phone', 40)->nullable();
                $table->string('subject', 160);
                $table->text('message');
                $table->string('status', 20)->default('new');
                $table->timestamps();
                $table->index(['school_id', 'created_at']);
            });
        }
    }

    public function down(): void
    {
        foreach (['enquiries', 'cms_gallery_photos', 'cms_vacancies', 'cms_downloads', 'cms_gallery_albums', 'cms_partners', 'cms_staff_profiles', 'cms_page_blocks', 'cms_pages'] as $name) {
            Schema::dropIfExists($name);
        }
    }
};
