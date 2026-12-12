<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('settings', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->string('group')->default('school');
            $table->string('key');
            $table->json('value')->nullable();
            $table->foreignUlid('school_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('version')->default(1);
            $table->timestamps();
            $table->unique(['group', 'key', 'school_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('settings');
    }
};
