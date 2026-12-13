<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Some local installs recorded the original Laravel users migration while
        // retaining its starter schema. Convert the empty starter table to the
        // ULID key expected by the school tables before adding the KSS fields.
        if (DB::connection()->getDriverName() === 'mysql' && Schema::hasTable('users') && Schema::getColumnType('users', 'id') !== 'string') {
            if (DB::table('users')->exists()) {
                throw new RuntimeException('The legacy users table contains accounts and needs a reviewed ID migration before login fields can be repaired.');
            }

            DB::statement('ALTER TABLE users MODIFY id CHAR(26) NOT NULL');
        }

        if (! Schema::hasTable('users')) {
            return;
        }

        $columns = [
            'school_id' => fn (Blueprint $table) => $table->char('school_id', 26)->nullable()->index(),
            'username' => fn (Blueprint $table) => $table->string('username')->nullable()->unique(),
            'phone' => fn (Blueprint $table) => $table->string('phone', 16)->nullable()->unique(),
            'status' => fn (Blueprint $table) => $table->string('status')->default('active')->index(),
            'must_change_password' => fn (Blueprint $table) => $table->boolean('must_change_password')->default(false),
            'last_seen_at' => fn (Blueprint $table) => $table->timestamp('last_seen_at')->nullable(),
            'staff_id' => fn (Blueprint $table) => $table->char('staff_id', 26)->nullable()->index(),
            'student_id' => fn (Blueprint $table) => $table->char('student_id', 26)->nullable()->index(),
            'parent_id' => fn (Blueprint $table) => $table->char('parent_id', 26)->nullable()->index(),
        ];

        foreach ($columns as $column => $define) {
            if (! Schema::hasColumn('users', $column)) {
                Schema::table('users', $define);
            }
        }
    }

    public function down(): void
    {
        // Keep the additive repair in place; reverting it could make accounts
        // created after this migration inaccessible.
    }
};
