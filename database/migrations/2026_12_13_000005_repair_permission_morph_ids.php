<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::connection()->getDriverName() !== 'mysql') {
            return;
        }

        foreach (['model_has_roles', 'model_has_permissions'] as $table) {
            if (! Schema::hasTable($table) || Schema::getColumnType($table, 'model_id') === 'string') {
                continue;
            }

            if (DB::table($table)->exists()) {
                throw new RuntimeException("The legacy {$table} table contains assignments and needs a reviewed ID migration.");
            }

            DB::statement("ALTER TABLE `{$table}` MODIFY model_id VARCHAR(26) NOT NULL");
        }
    }

    public function down(): void
    {
        // Morph IDs must remain wide enough to store ULIDs.
    }
};
