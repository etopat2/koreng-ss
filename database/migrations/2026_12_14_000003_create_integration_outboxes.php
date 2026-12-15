<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sms_messages', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('school_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('recipient', 40);
            $table->text('message');
            $table->string('event', 100)->default('general_notice');
            $table->string('status', 32)->default('held_simulation');
            $table->unsignedSmallInteger('segments')->default(1);
            $table->unsignedInteger('cost_estimate_ugx')->default(0);
            $table->unsignedSmallInteger('attempts')->default(0);
            $table->string('provider_message_id')->nullable();
            $table->string('failure_reason')->nullable();
            $table->string('delivery_report_id')->nullable();
            $table->unsignedInteger('version')->default(1);
            $table->timestamps();
            $table->softDeletes();
            $table->index(['school_id', 'status', 'created_at']);
            $table->unique(['school_id', 'delivery_report_id']);
        });

        Schema::create('provider_transactions', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('school_id')->constrained()->cascadeOnDelete();
            $table->string('provider')->default('schoolpay');
            $table->string('transaction_kind', 32)->default('regular');
            $table->string('provider_receipt_number', 120);
            $table->string('student_code', 120)->nullable();
            $table->unsignedBigInteger('amount_minor');
            $table->string('currency', 3)->default('UGX');
            $table->dateTime('provider_paid_at')->nullable();
            $table->string('completion_status', 60)->nullable();
            $table->string('state', 32)->default('staged');
            $table->json('provider_payload');
            $table->unsignedInteger('version')->default(1);
            $table->timestamps();
            $table->softDeletes();
            $table->unique(['school_id', 'provider', 'provider_receipt_number'], 'provider_transactions_receipt_unique');
            $table->index(['school_id', 'state', 'provider_paid_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('provider_transactions');
        Schema::dropIfExists('sms_messages');
    }
};
