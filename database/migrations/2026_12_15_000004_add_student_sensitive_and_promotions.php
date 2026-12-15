<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('student_sensitive_records', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('school_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('student_id')->constrained()->cascadeOnDelete();
            $table->text('special_needs')->nullable();
            $table->text('health_alerts')->nullable();
            $table->text('discipline_notes')->nullable();
            $table->json('fm')->nullable();
            $table->unsignedInteger('version')->default(1);
            $table->timestamps();
            $table->softDeletes();
            $table->unique(['school_id', 'student_id']);
        });

        Schema::create('student_promotions', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->ulid('batch_id')->index();
            $table->foreignUlid('school_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('student_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('from_class_id')->nullable()->constrained('school_classes')->nullOnDelete();
            $table->foreignUlid('to_class_id')->constrained('school_classes')->cascadeOnDelete();
            $table->foreignUlid('changed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('undo_until');
            $table->timestamp('undone_at')->nullable();
            $table->text('reason')->nullable();
            $table->unsignedInteger('version')->default(1);
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('student_promotions');
        Schema::dropIfExists('student_sensitive_records');
    }
};
