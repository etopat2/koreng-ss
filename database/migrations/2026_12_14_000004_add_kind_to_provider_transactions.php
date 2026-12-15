<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('provider_transactions') && ! Schema::hasColumn('provider_transactions', 'transaction_kind')) {
            Schema::table('provider_transactions', function (Blueprint $table): void {
                $table->string('transaction_kind', 32)->default('regular')->after('provider');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('provider_transactions') && Schema::hasColumn('provider_transactions', 'transaction_kind')) {
            Schema::table('provider_transactions', function (Blueprint $table): void {
                $table->dropColumn('transaction_kind');
            });
        }
    }
};
