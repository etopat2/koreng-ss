<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('admission_applications', function (Blueprint $table): void {
            if (! Schema::hasColumn('admission_applications', 'custom_data')) {
                $table->json('custom_data')->nullable();
            }
            if (! Schema::hasColumn('admission_applications', 'possible_duplicate')) {
                $table->boolean('possible_duplicate')->default(false);
            }
        });
    }

    public function down(): void
    {
        Schema::table('admission_applications', function (Blueprint $table): void {
            if (Schema::hasColumn('admission_applications', 'possible_duplicate')) {
                $table->dropColumn('possible_duplicate');
            }
            if (Schema::hasColumn('admission_applications', 'custom_data')) {
                $table->dropColumn('custom_data');
            }
        });
    }
};
