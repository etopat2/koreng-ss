<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('school_classes', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('school_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('academic_year_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('level_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('stream_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignUlid('class_teacher_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('name', 100);
            $table->string('colour', 7)->nullable();
            $table->boolean('active')->default(true);
            $table->unsignedInteger('version')->default(1);
            $table->timestamps();
            $table->softDeletes();
            $table->unique(['school_id', 'academic_year_id', 'level_id', 'stream_id', 'name'], 'school_classes_school_year_level_stream_name_unique');
            $table->index(['school_id', 'active']);
        });

        Schema::create('subject_papers', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('school_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('subject_id')->constrained()->cascadeOnDelete();
            $table->string('code', 24);
            $table->string('name', 120);
            $table->decimal('maximum_mark', 6, 2)->default(100);
            $table->decimal('pass_mark', 6, 2)->default(50);
            $table->boolean('active')->default(true);
            $table->unsignedInteger('version')->default(1);
            $table->timestamps();
            $table->softDeletes();
            $table->unique(['school_id', 'subject_id', 'code']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('subject_papers');
        Schema::dropIfExists('school_classes');
    }
};
