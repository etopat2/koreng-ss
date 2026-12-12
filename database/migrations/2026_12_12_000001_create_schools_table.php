<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('schools', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->string('name');
            $table->string('motto')->nullable();
            $table->unsignedSmallInteger('established_year')->nullable();
            $table->string('village')->nullable();
            $table->string('parish')->nullable();
            $table->string('sub_county')->nullable();
            $table->string('district')->nullable();
            $table->string('country')->default('Uganda');
            $table->unsignedInteger('version')->default(1);
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('schools');
    }
};
