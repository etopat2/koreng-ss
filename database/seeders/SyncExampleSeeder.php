<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Domain\Cms\Models\NewsPost;
use App\Domain\Cms\Models\Notice;
use App\Models\School;
use Illuminate\Database\Seeder;

class SyncExampleSeeder extends Seeder
{
    public function run(): void
    {
        $schoolId = School::currentId();
        if (! $schoolId) {
            return;
        }
        NewsPost::withoutGlobalScopes()->firstOrCreate(['school_id' => $schoolId, 'slug' => 'welcome-to-koreng'], [
            'title' => 'Welcome to Koreng Secondary School', 'excerpt' => 'Unity Fosters Change.', 'body' => 'Welcome to our school community.', 'status' => 'published', 'published_at' => now(),
        ]);
        Notice::withoutGlobalScopes()->firstOrCreate(['school_id' => $schoolId, 'title' => 'School office hours'], [
            'body' => 'The school office is open on school days.', 'audience' => ['staff', 'parents'], 'starts_at' => now()->startOfDay(), 'ends_at' => now()->addDays(30)->endOfDay(),
        ]);
    }
}
