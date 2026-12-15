<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('students', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('school_id')->constrained()->cascadeOnDelete();
            $table->string('admission_no')->nullable();
            $table->string('provisional_ref')->nullable();
            $table->string('first_name', 100);
            $table->string('middle_name', 100)->nullable();
            $table->string('last_name', 100);
            $table->string('sex', 20)->nullable();
            $table->date('date_of_birth')->nullable();
            $table->string('photo_path')->nullable();
            $table->string('village')->nullable();
            $table->string('parish')->nullable();
            $table->string('religion')->nullable();
            $table->string('previous_school')->nullable();
            $table->foreignUlid('level_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignUlid('school_class_id')->nullable()->constrained('school_classes')->nullOnDelete();
            $table->string('stream_name')->nullable();
            $table->string('combination')->nullable();
            $table->string('student_type')->default('day');
            $table->string('status')->default('active');
            $table->string('schoolpay_code')->nullable();
            $table->date('enrolled_on')->nullable();
            $table->json('consent_flags')->nullable();
            $table->json('fm')->nullable();
            $table->unsignedInteger('version')->default(1);
            $table->foreignUlid('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignUlid('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
            $table->unique(['school_id', 'admission_no']);
            $table->unique(['school_id', 'provisional_ref']);
            $table->index(['school_id', 'status', 'school_class_id']);
            $table->index(['school_id', 'last_name', 'first_name']);
        });

        Schema::create('guardians', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('school_id')->constrained()->cascadeOnDelete();
            $table->string('first_name', 100);
            $table->string('last_name', 100)->nullable();
            $table->string('phone', 40)->nullable();
            $table->string('whatsapp_phone', 40)->nullable();
            $table->string('email')->nullable();
            $table->string('occupation')->nullable();
            $table->json('fm')->nullable();
            $table->unsignedInteger('version')->default(1);
            $table->timestamps();
            $table->softDeletes();
            $table->index(['school_id', 'phone']);
        });

        Schema::create('student_guardians', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('school_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('student_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('guardian_id')->constrained()->cascadeOnDelete();
            $table->string('relationship', 80)->nullable();
            $table->boolean('primary_contact')->default(false);
            $table->boolean('sponsor')->default(false);
            $table->boolean('emergency_contact')->default(false);
            $table->unsignedInteger('version')->default(1);
            $table->timestamps();
            $table->softDeletes();
            $table->unique(['school_id', 'student_id', 'guardian_id']);
        });

        Schema::create('student_groups', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('school_id')->constrained()->cascadeOnDelete();
            $table->string('kind', 20);
            $table->string('name', 120);
            $table->string('colour', 7)->nullable();
            $table->boolean('active')->default(true);
            $table->unsignedInteger('version')->default(1);
            $table->timestamps();
            $table->softDeletes();
            $table->unique(['school_id', 'kind', 'name']);
        });

        Schema::create('student_group_memberships', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('school_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('student_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('student_group_id')->constrained()->cascadeOnDelete();
            $table->date('starts_on')->nullable();
            $table->date('ends_on')->nullable();
            $table->unsignedInteger('version')->default(1);
            $table->timestamps();
            $table->softDeletes();
            $table->unique(['school_id', 'student_id', 'student_group_id', 'starts_on'], 'student_group_membership_natural_unique');
        });

        Schema::create('student_documents', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('school_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('student_id')->constrained()->cascadeOnDelete();
            $table->string('kind', 80);
            $table->string('name', 200);
            $table->string('path', 2048);
            $table->date('issued_on')->nullable();
            $table->date('expires_on')->nullable();
            $table->unsignedInteger('version')->default(1);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('student_status_history', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('school_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('student_id')->constrained()->cascadeOnDelete();
            $table->string('from_status')->nullable();
            $table->string('to_status');
            $table->text('reason')->nullable();
            $table->foreignUlid('changed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('changed_at');
            $table->unsignedInteger('version')->default(1);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('admission_number_counters', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('school_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('year');
            $table->unsignedInteger('last_sequence')->default(0);
            $table->timestamps();
            $table->unique(['school_id', 'year']);
        });

        Schema::create('student_import_batches', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('school_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('status', 20)->default('queued');
            $table->json('rows');
            $table->json('report')->nullable();
            $table->unsignedInteger('total_rows')->default(0);
            $table->unsignedInteger('processed_rows')->default(0);
            $table->timestamps();
            $table->index(['school_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('admission_number_counters');
        Schema::dropIfExists('student_import_batches');
        Schema::dropIfExists('student_status_history');
        Schema::dropIfExists('student_documents');
        Schema::dropIfExists('student_group_memberships');
        Schema::dropIfExists('student_groups');
        Schema::dropIfExists('student_guardians');
        Schema::dropIfExists('guardians');
        Schema::dropIfExists('students');
    }
};
