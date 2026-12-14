<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sync_uploads', function (Blueprint $table): void {
            $table->json('image_variants')->nullable();
            $table->string('safe_image_path')->nullable();
        });
        Schema::table('academic_calendar_events', fn (Blueprint $table) => $table->boolean('featured')->default(false)->after('is_public'));
        Schema::table('news_posts', fn (Blueprint $table) => $table->boolean('cover_consent_public')->default(false)->after('cover_media'));
        Schema::table('enquiries', function (Blueprint $table): void {
            $table->foreignUlid('assigned_to')->nullable()->after('status')->constrained('users')->nullOnDelete();
            $table->text('staff_notes')->nullable()->after('assigned_to');
            $table->timestamp('replied_at')->nullable()->after('staff_notes');
        });
        Schema::create('newsletter_subscribers', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('school_id')->constrained()->cascadeOnDelete();
            $table->string('email')->unique();
            $table->string('confirmation_hash', 64)->nullable()->index();
            $table->timestamp('confirmed_at')->nullable();
            $table->timestamp('unsubscribed_at')->nullable();
            $table->timestamps();
        });
        Schema::create('support_pledges', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('school_id')->constrained()->cascadeOnDelete();
            $table->string('name', 120);
            $table->string('email')->nullable();
            $table->string('phone', 40)->nullable();
            $table->string('interest', 80);
            $table->text('message')->nullable();
            $table->string('status', 24)->default('new');
            $table->foreignUlid('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $table->text('staff_notes')->nullable();
            $table->timestamps();
            $table->index(['school_id', 'status', 'created_at']);
        });
        Schema::create('privacy_consents', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('school_id')->constrained()->cascadeOnDelete();
            $table->string('visitor_key', 64)->index();
            $table->string('choice', 20);
            $table->string('policy_version', 40)->default('1');
            $table->timestamp('recorded_at');
            $table->timestamps();
            $table->index(['school_id', 'recorded_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('privacy_consents');
        Schema::dropIfExists('support_pledges');
        Schema::dropIfExists('newsletter_subscribers');
        Schema::table('enquiries', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('assigned_to');
            $table->dropColumn(['staff_notes', 'replied_at']);
        });
        Schema::table('sync_uploads', fn (Blueprint $table) => $table->dropColumn(['image_variants', 'safe_image_path']));
        Schema::table('academic_calendar_events', fn (Blueprint $table) => $table->dropColumn('featured'));
        Schema::table('news_posts', fn (Blueprint $table) => $table->dropColumn('cover_consent_public'));
    }
};
