<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cms_pages', function (Blueprint $table): void {
            $table->timestamp('scheduled_at')->nullable();
            $table->timestamp('published_at')->nullable();
            $table->unsignedInteger('version')->default(1);
            $table->json('fm')->nullable();
        });
        Schema::table('academic_calendar_events', fn (Blueprint $table) => $table->json('fm')->nullable());
        Schema::table('news_posts', function (Blueprint $table): void {
            $table->string('category')->nullable();
            $table->boolean('featured')->default(false);
            $table->timestamp('scheduled_at')->nullable();
        });
        Schema::table('cms_page_blocks', function (Blueprint $table): void {
            $table->foreignUlid('school_id')->nullable()->after('id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('version')->default(1);
            $table->json('fm')->nullable();
            $table->softDeletes();
        });
        foreach (DB::table('cms_pages')->get(['id', 'school_id']) as $page) {
            DB::table('cms_page_blocks')->where('page_id', $page->id)->whereNull('school_id')->update(['school_id' => $page->school_id]);
        }
        foreach (['cms_staff_profiles', 'cms_partners', 'cms_gallery_albums', 'cms_downloads', 'cms_vacancies'] as $name) {
            Schema::table($name, function (Blueprint $table) use ($name): void {
                $table->unsignedInteger('version')->default(1);
                $table->json('fm')->nullable();
                if ($name === 'cms_gallery_albums') {
                    $table->string('category')->nullable();
                    $table->string('cover_photo_id', 26)->nullable();
                }
                if ($name === 'cms_downloads') {
                    $table->string('category')->default('General');
                    $table->string('file_url', 2048)->nullable();
                }
                if ($name === 'cms_vacancies') {
                    $table->string('status', 20)->default('draft');
                    $table->timestamp('scheduled_at')->nullable();
                    $table->timestamp('published_at')->nullable();
                    $table->foreignUlid('submitted_by')->nullable()->constrained('users')->nullOnDelete();
                    $table->foreignUlid('approved_by')->nullable()->constrained('users')->nullOnDelete();
                }
            });
        }
        Schema::table('cms_gallery_photos', function (Blueprint $table): void {
            $table->unsignedInteger('version')->default(1);
            $table->json('fm')->nullable();
            $table->boolean('is_public')->default(true)->change();
        });
        Schema::create('cms_revisions', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('school_id')->constrained()->cascadeOnDelete();
            $table->string('record_type', 40);
            $table->string('record_id', 26);
            $table->unsignedInteger('revision');
            $table->json('snapshot');
            $table->foreignUlid('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['school_id', 'record_type', 'record_id', 'revision']);
            $table->index(['school_id', 'record_type', 'record_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cms_revisions');
        Schema::table('news_posts', fn (Blueprint $table) => $table->dropColumn(['category', 'featured', 'scheduled_at']));
        Schema::table('academic_calendar_events', fn (Blueprint $table) => $table->dropColumn('fm'));
        Schema::table('cms_gallery_photos', fn (Blueprint $table) => $table->dropColumn(['version', 'fm']));
        foreach (['cms_staff_profiles', 'cms_partners', 'cms_gallery_albums', 'cms_downloads', 'cms_vacancies'] as $name) {
            Schema::table($name, function (Blueprint $table) use ($name): void {
                $columns = ['version', 'fm'];
                if ($name === 'cms_gallery_albums') {
                    $columns = [...$columns, 'category', 'cover_photo_id'];
                }
                if ($name === 'cms_downloads') {
                    $columns = [...$columns, 'category', 'file_url'];
                }
                if ($name === 'cms_vacancies') {
                    $columns = [...$columns, 'status', 'scheduled_at', 'published_at', 'submitted_by', 'approved_by'];
                }
                $table->dropColumn($columns);
            });
        }
        Schema::table('cms_page_blocks', function (Blueprint $table): void {
            $table->dropSoftDeletes();
            $table->dropConstrainedForeignId('school_id');
            $table->dropColumn(['version', 'fm']);
        });
        Schema::table('cms_pages', fn (Blueprint $table) => $table->dropColumn(['scheduled_at', 'published_at', 'version', 'fm']));
    }
};
