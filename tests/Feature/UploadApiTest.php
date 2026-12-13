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
    $file = UploadedFile::fake()->create('cover.jpg', 25, 'image/jpeg');

    $this->withToken($token)->post('/api/v1/uploads', ['upload_id' => $id, 'file' => $file])->assertCreated()->assertJsonPath('data.id', $id);
    expect(DB::table('sync_uploads')->where('id', $id)->where('school_id', $user->school_id)->exists())->toBeTrue();

    $this->withToken($token)->post('/api/v1/uploads', ['upload_id' => $id, 'file' => UploadedFile::fake()->create('cover.jpg', 25, 'image/jpeg')])->assertOk()->assertJsonPath('data.id', $id);
});

it('denies photo uploads to users without CMS edit access', function (): void {
    $user = User::factory()->create();
    $user->assignRole('Teacher');
    $token = $this->postJson('/api/v1/auth/login', [
        'login' => $user->username, 'password' => 'password', 'device_id' => 'teacher-upload-device', 'device_name' => 'Teacher phone',
    ])->assertOk()->json('data.token');

    $this->withToken($token)->post('/api/v1/uploads', ['upload_id' => (string) Str::ulid(), 'file' => UploadedFile::fake()->create('cover.jpg', 25, 'image/jpeg')])->assertForbidden();
});
