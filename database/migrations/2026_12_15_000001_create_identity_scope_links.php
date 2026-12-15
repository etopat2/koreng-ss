<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('class_teachers', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('school_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('class_id')->constrained('school_classes')->cascadeOnDelete();
            $table->foreignUlid('user_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('version')->default(1);
            $table->timestamps();
            $table->softDeletes();
            $table->unique(['school_id', 'class_id', 'user_id']);
            $table->index(['school_id', 'user_id']);
        });

        Schema::create('subject_teachers', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('school_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('subject_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('class_id')->nullable()->constrained('school_classes')->cascadeOnDelete();
            $table->foreignUlid('user_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('version')->default(1);
            $table->timestamps();
            $table->softDeletes();
            $table->unique(['school_id', 'subject_id', 'class_id', 'user_id'], 'subject_teachers_assignment_unique');
            $table->index(['school_id', 'user_id']);
        });

        Schema::create('guardian_links', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('school_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('guardian_user_id')->constrained('users')->cascadeOnDelete();
            // Student records are introduced in Phase 2, so keep the ULID link constraint-ready here.
            $table->char('student_id', 26);
            $table->string('relationship', 40)->default('guardian');
            $table->boolean('verified')->default(false);
            $table->unsignedInteger('version')->default(1);
            $table->timestamps();
            $table->softDeletes();
            $table->unique(['school_id', 'guardian_user_id', 'student_id']);
            $table->index(['school_id', 'student_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('guardian_links');
        Schema::dropIfExists('subject_teachers');
        Schema::dropIfExists('class_teachers');
    }
};
