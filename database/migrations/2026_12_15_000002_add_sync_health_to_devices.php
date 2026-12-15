<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('devices')) {
            return;
        }

        Schema::table('devices', function (Blueprint $table): void {
            if (! Schema::hasColumn('devices', 'app_version')) {
                $table->string('app_version', 40)->nullable();
            }
            if (! Schema::hasColumn('devices', 'storage_used_bytes')) {
                $table->unsignedBigInteger('storage_used_bytes')->nullable();
            }
            if (! Schema::hasColumn('devices', 'storage_quota_bytes')) {
                $table->unsignedBigInteger('storage_quota_bytes')->nullable();
            }
            if (! Schema::hasColumn('devices', 'queued_mutations')) {
                $table->unsignedInteger('queued_mutations')->default(0);
            }
            if (! Schema::hasColumn('devices', 'queued_uploads')) {
                $table->unsignedInteger('queued_uploads')->default(0);
            }
            if (! Schema::hasColumn('devices', 'last_reported_at')) {
                $table->timestamp('last_reported_at')->nullable();
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('devices')) {
            return;
        }

        Schema::table('devices', function (Blueprint $table): void {
            $columns = ['app_version', 'storage_used_bytes', 'storage_quota_bytes', 'queued_mutations', 'queued_uploads', 'last_reported_at'];
            foreach ($columns as $column) {
                if (Schema::hasColumn('devices', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
