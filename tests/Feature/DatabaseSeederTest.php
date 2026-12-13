<?php

declare(strict_types=1);

use App\Models\School;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

it('seeds tenant-owned academic records with the current school', function (): void {
    config(['kss.school_id' => null]);

    $this->seed();

    $schoolId = School::currentId();

    expect($schoolId)->not->toBeNull()
        ->and(DB::table('levels')->where('school_id', $schoolId)->count())->toBe(6)
        ->and(DB::table('subjects')->where('school_id', $schoolId)->exists())->toBeTrue();
});
