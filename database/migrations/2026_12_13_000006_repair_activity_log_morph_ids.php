<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::connection()->getDriverName() !== 'mysql' || ! Schema::hasTable('activity_log')) {
            return;
        }

        foreach (['subject_id', 'causer_id'] as $column) {
            if (Schema::hasColumn('activity_log', $column) && Schema::getColumnType('activity_log', $column) !== 'string') {
                DB::statement("ALTER TABLE `activity_log` MODIFY `{$column}` VARCHAR(26) NULL");
            }
        }
    }

    public function down(): void
    {
        // Audit references must keep supporting ULID model identifiers.
    }
};
