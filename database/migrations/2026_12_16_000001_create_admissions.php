<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('admission_intakes', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('school_id')->constrained()->cascadeOnDelete();
            $table->string('name', 160);
            $table->unsignedSmallInteger('year');
            $table->string('level', 12);
            $table->unsignedInteger('seats')->nullable();
            $table->json('requirements')->nullable();
            $table->date('opens_on')->nullable();
            $table->date('closes_on')->nullable();
            $table->unsignedBigInteger('application_fee_ugx')->nullable();
            $table->boolean('published')->default(false);
            $table->unsignedInteger('version')->default(1);
            $table->timestamps();
            $table->softDeletes();
            $table->unique(['school_id', 'year', 'level', 'name']);
            $table->index(['school_id', 'published', 'closes_on']);
        });

        Schema::create('admission_applications', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('school_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('intake_id')->constrained('admission_intakes')->cascadeOnDelete();
            $table->string('application_no', 40);
            $table->string('first_name', 100);
            $table->string('middle_name', 100)->nullable();
            $table->string('last_name', 100);
            $table->string('sex', 20)->nullable();
            $table->date('date_of_birth')->nullable();
            $table->string('religion')->nullable();
            $table->string('previous_school')->nullable();
            $table->string('previous_results')->nullable();
            $table->string('parish')->nullable();
            $table->string('source', 80)->nullable();
            $table->string('guardian_name', 200);
            $table->string('guardian_phone', 40);
            $table->string('guardian_email')->nullable();
            $table->text('special_needs')->nullable();
            $table->json('documents')->nullable();
            $table->json('custom_data')->nullable();
            $table->boolean('possible_duplicate')->default(false);
            $table->json('scores')->nullable();
            $table->string('status', 32)->default('received');
            $table->text('remarks')->nullable();
            $table->timestamp('interview_at')->nullable();
            $table->foreignUlid('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->foreignUlid('student_id')->nullable()->constrained('students')->nullOnDelete();
            $table->boolean('is_walk_in')->default(false);
            $table->unsignedInteger('version')->default(1);
            $table->json('fm')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->unique(['school_id', 'application_no']);
            $table->index(['school_id', 'intake_id', 'status']);
            $table->index(['school_id', 'parish', 'sex', 'previous_school'], 'admission_applications_analytics_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('admission_applications');
        Schema::dropIfExists('admission_intakes');
    }
};
