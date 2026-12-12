<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\School;
use Illuminate\Database\Seeder;

class SchoolSeeder extends Seeder
{
    public function run(): void
    {
        School::query()->firstOrCreate(['name' => 'Koreng Secondary School'], [
            'motto' => 'Unity Fosters Change',
            'established_year' => 2017,
            'village' => 'Koreng Village',
            'parish' => 'Koreng Parish',
            'sub_county' => 'Kangole Sub-county',
            'district' => 'Bukedea District',
            'country' => 'Uganda',
        ]);
    }
}
