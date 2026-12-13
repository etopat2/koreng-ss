<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Domain\Cms\Models\CmsAlbum;
use App\Domain\Cms\Models\NewsPost;
use App\Models\School;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment(['local', 'staging'])) {
            throw new \RuntimeException('Demo data is allowed only in local and staging environments.');
        }
        $this->call([SchoolSeeder::class, SettingsSeeder::class, AcademicStructureSeeder::class, GradingAndReportsSeeder::class, PermissionSeeder::class]);
        $school = School::current();
        if (! $school) {
            return;
        }
        foreach ([
            ['staff-demo-headteacher', 'Demo Headteacher', 'Headteacher'],
            ['staff-demo-teacher', 'Demo Teacher', 'Teacher'],
            ['staff-demo-bursar', 'Demo Bursar', 'Bursar/Accounts'],
        ] as [$username, $name, $role]) {
            $user = User::withoutGlobalScopes()->firstOrCreate(['username' => $username], [
                'school_id' => $school->id, 'name' => $name, 'password' => Hash::make('demo-only-change-me'),
                'status' => 'active', 'must_change_password' => true,
            ]);
            $user->syncRoles([$role]);
        }
        foreach ([
            ['demo-term-opening', 'A new term begins at Koreng', 'Families and learners are welcome back. Please contact the office for this term’s confirmed dates.'],
            ['demo-school-community', 'Our school community grows together', 'Koreng Secondary School continues to serve families in Bukedea District.'],
        ] as [$slug, $title, $body]) {
            NewsPost::withoutGlobalScopes()->firstOrCreate(['school_id' => $school->id, 'slug' => $slug], [
                'title' => $title, 'excerpt' => $body, 'body' => $body, 'status' => 'published', 'published_at' => now(),
            ]);
        }
        CmsAlbum::withoutGlobalScopes()->firstOrCreate(['school_id' => $school->id, 'slug' => 'demo-school-life'], [
            'title' => 'School life sample album', 'description' => 'Replace this sample album with approved school photographs.',
            'is_public' => false, 'status' => 'draft',
        ]);
    }
}
