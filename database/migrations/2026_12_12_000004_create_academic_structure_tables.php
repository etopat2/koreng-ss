<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $tenant = static function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('school_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('version')->default(1);
            $table->timestamps();
            $table->softDeletes();
        };

        Schema::create('levels', function (Blueprint $table) use ($tenant): void {
            $tenant($table);
            $table->string('code', 8);
            $table->string('name');
            $table->string('stage', 1);
            $table->boolean('active')->default(true);
            $table->unsignedTinyInteger('sort_order')->default(0);
            $table->unique(['school_id', 'code']);
        });
        Schema::create('streams', function (Blueprint $table) use ($tenant): void {
            $tenant($table);
            $table->foreignUlid('level_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('code', 16)->nullable();
            $table->boolean('active')->default(true);
            $table->unique(['school_id', 'level_id', 'name']);
        });
        Schema::create('subjects', function (Blueprint $table) use ($tenant): void {
            $tenant($table);
            $table->string('code', 20);
            $table->string('name');
            $table->string('type', 20)->default('compulsory');
            $table->json('level_availability')->nullable();
            $table->string('a_level_kind', 20)->nullable();
            $table->boolean('active')->default(true);
            $table->unique(['school_id', 'code']);
        });
        Schema::create('subject_combinations', function (Blueprint $table) use ($tenant): void {
            $tenant($table);
            $table->string('code', 16);
            $table->string('name');
            $table->json('subjects');
            $table->boolean('active')->default(true);
            $table->unique(['school_id', 'code']);
        });
        Schema::create('academic_years', function (Blueprint $table) use ($tenant): void {
            $tenant($table);
            $table->string('name', 20);
            $table->date('starts_on')->nullable();
            $table->date('ends_on')->nullable();
            $table->boolean('active')->default(false);
            $table->unique(['school_id', 'name']);
        });
        Schema::create('terms', function (Blueprint $table) use ($tenant): void {
            $tenant($table);
            $table->foreignUlid('academic_year_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('number');
            $table->string('name');
            $table->date('starts_on')->nullable();
            $table->date('ends_on')->nullable();
            $table->unique(['school_id', 'academic_year_id', 'number']);
        });
        Schema::create('houses', function (Blueprint $table) use ($tenant): void {
            $tenant($table);
            $table->string('name');
            $table->string('colour', 24)->nullable();
            $table->string('motto')->nullable();
            $table->string('master')->nullable();
            $table->unique(['school_id', 'name']);
        });
        Schema::create('clubs', function (Blueprint $table) use ($tenant): void {
            $tenant($table);
            $table->string('name');
            $table->string('patron')->nullable();
            $table->string('meeting_day', 20)->nullable();
            $table->string('colour', 24)->nullable();
            $table->unique(['school_id', 'name']);
        });
        Schema::create('colour_sets', function (Blueprint $table) use ($tenant): void {
            $tenant($table);
            $table->string('kind', 20);
            $table->string('name');
            $table->string('hex', 7)->nullable();
            $table->boolean('active')->default(true);
            $table->unique(['school_id', 'kind', 'name']);
        });
        Schema::create('grading_schemes', function (Blueprint $table) use ($tenant): void {
            $tenant($table);
            $table->string('code', 8);
            $table->string('name');
            $table->text('description')->nullable();
            $table->json('configuration')->nullable();
            $table->boolean('active')->default(true);
            $table->unique(['school_id', 'code']);
        });
        Schema::create('grading_bands', function (Blueprint $table) use ($tenant): void {
            $tenant($table);
            $table->foreignUlid('grading_scheme_id')->constrained()->cascadeOnDelete();
            $table->string('code', 16);
            $table->string('label');
            $table->decimal('minimum', 5, 2);
            $table->decimal('maximum', 5, 2);
            $table->unsignedTinyInteger('points')->nullable();
            $table->text('descriptor')->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->unique(['school_id', 'grading_scheme_id', 'code']);
        });
        Schema::create('aggregation_rules', function (Blueprint $table) use ($tenant): void {
            $tenant($table);
            $table->foreignUlid('grading_scheme_id')->constrained()->cascadeOnDelete();
            $table->string('code', 32);
            $table->json('configuration');
            $table->unique(['school_id', 'grading_scheme_id', 'code']);
        });
        Schema::create('report_formats', function (Blueprint $table) use ($tenant): void {
            $tenant($table);
            $table->string('code', 8);
            $table->string('name');
            $table->text('description')->nullable();
            $table->json('configuration')->nullable();
            $table->boolean('active')->default(true);
            $table->unique(['school_id', 'code']);
        });
    }

    public function down(): void
    {
        foreach (['report_formats', 'aggregation_rules', 'grading_bands', 'grading_schemes', 'colour_sets', 'clubs', 'houses', 'terms', 'academic_years', 'subject_combinations', 'subjects', 'streams', 'levels'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
