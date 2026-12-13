<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('houses', function (Blueprint $table): void {
            $table->string('second_colour', 24)->nullable();
            $table->string('crest')->nullable();
        });
        Schema::table('clubs', function (Blueprint $table): void {
            $table->text('description')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('clubs', fn (Blueprint $table) => $table->dropColumn('description'));
        Schema::table('houses', fn (Blueprint $table) => $table->dropColumn(['second_colour', 'crest']));
    }
};
