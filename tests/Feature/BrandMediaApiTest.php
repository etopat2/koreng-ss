<?php

declare(strict_types=1);

use App\Models\User;
use App\Support\Settings\SettingStore;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\SchoolSeeder;
use Database\Seeders\SettingsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    config(['kss.school_id' => null]);
    $this->seed([SchoolSeeder::class, SettingsSeeder::class, PermissionSeeder::class]);
});

it('serves processed brand logos publicly only after the logo setting selects the asset', function (): void {
    Storage::fake('local');
    $user = User::factory()->create();
    $user->assignRole('System Administrator');
    $token = $this->postJson('/api/v1/auth/login', [
        'login' => $user->username, 'password' => 'password', 'device_id' => 'brand-media-test-device', 'device_name' => 'Settings phone',
    ])->assertOk()->json('data.token');
    $png = (string) file_get_contents(public_path('brand/koreng-crest-512.png'));

    $response = $this->withToken($token)->post('/api/v1/settings/brand/media', [
        'purpose' => 'crest', 'file' => UploadedFile::fake()->createWithContent('crest.png', $png),
    ])->assertCreated()->assertJsonPath('data.image_ready', true);
    $id = $response->json('data.id');
    $upload = DB::table('sync_uploads')->where('id', $id)->first();

    expect($upload)->not->toBeNull()->and($upload->safe_image_path)->not->toBeNull();
    $this->get('/brand-media/'.$id)->assertNotFound();

    app(SettingStore::class)->update('brand', ['logo.crest' => '/brand-media/'.$id]);
    $this->get('/brand-media/'.$id)->assertOk()->assertHeader('content-type', 'image/webp');
});

it('keeps uploaded signatures private and requires settings permission to read them', function (): void {
    Storage::fake('local');
    $admin = User::factory()->create();
    $admin->assignRole('System Administrator');
    $adminToken = $this->postJson('/api/v1/auth/login', [
        'login' => $admin->username, 'password' => 'password', 'device_id' => 'brand-signature-admin-device', 'device_name' => 'Settings phone',
    ])->assertOk()->json('data.token');
    $png = (string) file_get_contents(public_path('brand/koreng-crest-512.png'));

    $response = $this->withToken($adminToken)->post('/api/v1/settings/brand/media', [
        'purpose' => 'signature', 'file' => UploadedFile::fake()->createWithContent('signature.png', $png),
    ])->assertCreated();
    $id = $response->json('data.id');
    $privatePath = $response->json('data.setting_value');
    app(SettingStore::class)->update('brand', ['signature_image' => $privatePath]);

    $this->get('/brand-media/'.$id)->assertNotFound();
    $this->withToken($adminToken)->get($privatePath)->assertOk()->assertHeader('content-type', 'image/webp');

    $teacher = User::factory()->create();
    $teacher->assignRole('Teacher');
    expect($teacher->can('settings.manage'))->toBeFalse();
    $teacherToken = $this->postJson('/api/v1/auth/login', [
        'login' => $teacher->username, 'password' => 'password', 'device_id' => 'brand-signature-teacher-device', 'device_name' => 'Teacher phone',
    ])->assertOk()->json('data.token');
    app('auth')->forgetGuards();
    $this->withToken($teacherToken)->get($privatePath)->assertForbidden();
});
