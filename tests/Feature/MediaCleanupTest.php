<?php

declare(strict_types=1);

use App\Models\User;
use Database\Seeders\SchoolSeeder;
use Database\Seeders\SettingsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

it('removes only old uploads that are not referenced by public content', function (): void {
    config(['kss.school_id' => null]);
    $this->seed([SchoolSeeder::class, SettingsSeeder::class]);
    Storage::fake('local');
    $schoolId = DB::table('schools')->value('id');
    $userId = User::factory()->create(['school_id' => $schoolId])->id;
    $orphanId = (string) Str::ulid();
    $usedId = (string) Str::ulid();
    $brandId = (string) Str::ulid();
    foreach ([[$orphanId, 'orphan.jpg'], [$usedId, 'used.jpg'], [$brandId, 'brand.webp']] as [$id, $file]) {
        Storage::disk('local')->put('sync-uploads/'.$schoolId.'/'.$file, 'image payload');
        DB::table('sync_uploads')->insert([
            'id' => $id, 'school_id' => $schoolId, 'user_id' => $userId, 'path' => 'sync-uploads/'.$schoolId.'/'.$file,
            'original_name' => $file, 'mime_type' => 'image/jpeg', 'size' => 13, 'created_at' => now()->subDays(45), 'updated_at' => now()->subDays(45),
        ]);
    }
    DB::table('cms_gallery_albums')->insert(['id' => (string) Str::ulid(), 'school_id' => $schoolId, 'slug' => 'approved', 'title' => 'Approved', 'is_public' => false, 'created_at' => now(), 'updated_at' => now()]);
    $albumId = DB::table('cms_gallery_albums')->value('id');
    DB::table('cms_gallery_photos')->insert(['id' => (string) Str::ulid(), 'school_id' => $schoolId, 'album_id' => $albumId, 'image_url' => $usedId, 'is_public' => false, 'consent_public' => false, 'created_at' => now(), 'updated_at' => now()]);
    DB::table('settings')->updateOrInsert(
        ['school_id' => $schoolId, 'group' => 'brand', 'key' => 'logo.crest'],
        ['id' => (string) Str::ulid(), 'value' => json_encode('/brand-media/'.$brandId), 'version' => 1, 'created_at' => now(), 'updated_at' => now()],
    );

    $this->artisan('media:clean-orphans')->expectsOutput('Removed 1 unlinked upload.')->assertSuccessful();
    expect(Storage::disk('local')->exists('sync-uploads/'.$schoolId.'/orphan.jpg'))->toBeFalse()
        ->and(Storage::disk('local')->exists('sync-uploads/'.$schoolId.'/used.jpg'))->toBeTrue()
        ->and(Storage::disk('local')->exists('sync-uploads/'.$schoolId.'/brand.webp'))->toBeTrue()
        ->and(DB::table('sync_uploads')->where('id', $usedId)->exists())->toBeTrue()
        ->and(DB::table('sync_uploads')->where('id', $brandId)->exists())->toBeTrue();
});
