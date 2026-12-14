<?php

declare(strict_types=1);

use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\SchoolSeeder;
use Database\Seeders\SettingsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    config(['kss.school_id' => null]);
    $this->seed([SchoolSeeder::class, SettingsSeeder::class, PermissionSeeder::class]);
});

it('stores a CMS photo privately and safely accepts an idempotent retry', function (): void {
    Storage::fake('local');
    $user = User::factory()->create();
    $user->assignRole('System Administrator');
    $clientDevice = 'upload-test-device';
    $token = $this->postJson('/api/v1/auth/login', [
        'login' => $user->username, 'password' => 'password', 'device_id' => $clientDevice, 'device_name' => 'Upload test phone',
    ])->assertOk()->json('data.token');
    $id = (string) Str::ulid();
    $png = (string) file_get_contents(public_path('brand/koreng-crest-512.png'));
    $file = UploadedFile::fake()->createWithContent('cover.png', $png);

    $this->withToken($token)->post('/api/v1/uploads', ['upload_id' => $id, 'file' => $file])->assertCreated()->assertJsonPath('data.id', $id)->assertJsonPath('data.image_ready', true);
    $upload = DB::table('sync_uploads')->where('id', $id)->where('school_id', $user->school_id)->first();
    expect($upload)->not->toBeNull()->and($upload->safe_image_path)->not->toBeNull()->and(json_decode($upload->image_variants, true)['webp'])->not->toBeEmpty();

    $albumId = (string) Str::ulid();
    DB::table('cms_gallery_albums')->insert(['id' => $albumId, 'school_id' => $user->school_id, 'slug' => 'approved-photo', 'title' => 'Approved photo', 'is_public' => true, 'created_at' => now(), 'updated_at' => now()]);
    DB::table('cms_gallery_photos')->insert(['id' => (string) Str::ulid(), 'school_id' => $user->school_id, 'album_id' => $albumId, 'image_url' => $id, 'is_public' => true, 'consent_public' => false, 'created_at' => now(), 'updated_at' => now()]);
    $this->get("/media/{$id}/480")->assertNotFound();
    DB::table('cms_gallery_photos')->where('image_url', $id)->update(['consent_public' => true]);
    $this->get("/media/{$id}/480")->assertOk()->assertHeader('content-type', 'image/webp');

    $this->withToken($token)->post('/api/v1/uploads', ['upload_id' => $id, 'file' => UploadedFile::fake()->createWithContent('cover.png', $png)])->assertOk()->assertJsonPath('data.id', $id);
});

it('denies photo uploads to users without CMS edit access', function (): void {
    $user = User::factory()->create();
    $user->assignRole('Teacher');
    $token = $this->postJson('/api/v1/auth/login', [
        'login' => $user->username, 'password' => 'password', 'device_id' => 'teacher-upload-device', 'device_name' => 'Teacher phone',
    ])->assertOk()->json('data.token');

    $this->withToken($token)->post('/api/v1/uploads', ['upload_id' => (string) Str::ulid(), 'file' => UploadedFile::fake()->createWithContent('cover.png', (string) file_get_contents(public_path('brand/koreng-crest-512.png')))])->assertForbidden();
});
