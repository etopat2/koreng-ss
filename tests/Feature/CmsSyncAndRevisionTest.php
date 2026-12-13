<?php

declare(strict_types=1);

use App\Domain\Cms\Models\CmsPage;
use App\Domain\Cms\Models\NewsPost;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\SchoolSeeder;
use Database\Seeders\SettingsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    config(['kss.school_id' => null]);
    $this->seed([SchoolSeeder::class, SettingsSeeder::class, PermissionSeeder::class]);
});

it('syncs CMS pages and blocks through their registered collections', function (): void {
    $user = User::factory()->create();
    $user->assignRole('System Administrator');
    $login = $this->postJson('/api/v1/auth/login', ['login' => $user->username, 'password' => 'password', 'device_id' => 'cms-device', 'device_name' => 'CMS device'])->assertOk();
    $token = $login->json('data.token');
    $pageId = (string) Str::ulid();
    $blockId = (string) Str::ulid();
    $now = now()->valueOf();
    $mutations = [
        ['mid' => (string) Str::ulid(), 'collection' => 'pages', 'record_id' => $pageId, 'op' => 'create', 'fields' => ['title' => 'Our story', 'slug' => 'our-story', 'status' => 'draft'], 'hlc' => ['title' => $now.'.1.phone', 'slug' => $now.'.1.phone', 'status' => $now.'.1.phone'], 'base_version' => 0],
        ['mid' => (string) Str::ulid(), 'collection' => 'page_blocks', 'record_id' => $blockId, 'op' => 'create', 'fields' => ['page_id' => $pageId, 'sort_order' => 0, 'type' => 'text', 'heading' => 'Welcome', 'body' => 'Saved offline'], 'hlc' => ['page_id' => $now.'.2.phone', 'sort_order' => $now.'.2.phone', 'type' => $now.'.2.phone', 'heading' => $now.'.2.phone', 'body' => $now.'.2.phone'], 'base_version' => 0],
    ];
    $response = $this->withToken($token)->postJson('/api/v1/sync/push', ['device_id' => 'cms-device', 'client_time' => now()->toIso8601String(), 'mutations' => $mutations])->assertOk();
    $response->assertJsonPath('data.results.0.status', 'applied');
    $response->assertJsonPath('data.results.1.status', 'applied');
    $this->getJson('/api/v1/sync/snapshot?collection=pages')->assertOk()->assertJsonPath('data.records.0.data.slug', 'our-story');
    $this->getJson('/api/v1/sync/snapshot?collection=page_blocks')->assertOk()->assertJsonPath('data.records.0.data.heading', 'Welcome');
    expect(CmsPage::query()->whereKey($pageId)->exists())->toBeTrue();
});

it('records content revisions and restores them through the authorised API', function (): void {
    $user = User::factory()->create();
    $user->assignRole('System Administrator');
    $page = CmsPage::query()->create(['school_id' => $user->school_id, 'title' => 'First title', 'slug' => 'revision-page', 'status' => 'draft']);
    $page->title = 'Second title';
    $page->version++;
    $page->save();
    $token = $this->postJson('/api/v1/auth/login', ['login' => $user->username, 'password' => 'password', 'device_id' => 'revision-device', 'device_name' => 'CMS device'])->assertOk()->json('data.token');
    $this->withToken($token)->getJson('/api/v1/cms/pages/'.$page->id.'/revisions')->assertOk()->assertJsonPath('data.0.revision', 2);
    $this->withToken($token)->postJson('/api/v1/cms/pages/'.$page->id.'/revisions/1/restore')->assertOk()->assertJsonPath('data.restored', true);
    expect(CmsPage::query()->findOrFail($page->id)->title)->toBe('First title');
});

it('requires the publishing permission for an offline news publish', function (): void {
    $editor = User::factory()->create();
    $editor->assignRole('Teacher');
    $editor->givePermissionTo('cms.edit');
    $token = $this->postJson('/api/v1/auth/login', ['login' => $editor->username, 'password' => 'password', 'device_id' => 'draft-device', 'device_name' => 'Teacher phone'])->assertOk()->json('data.token');
    $recordId = (string) Str::ulid();
    $fields = ['title' => 'Needs approval', 'slug' => 'needs-approval', 'body' => 'An editor draft', 'status' => 'published', 'published_at' => now()->toIso8601String()];
    $mutation = ['mid' => (string) Str::ulid(), 'collection' => 'news_posts', 'record_id' => $recordId, 'op' => 'create', 'fields' => $fields, 'hlc' => array_fill_keys(array_keys($fields), now()->valueOf().'.1.teacher'), 'base_version' => 0];
    $this->withToken($token)->postJson('/api/v1/sync/push', ['device_id' => 'draft-device', 'client_time' => now()->toIso8601String(), 'mutations' => [$mutation]])->assertOk()->assertJsonPath('data.results.0.status', 'rejected');
    expect(NewsPost::query()->whereKey($recordId)->exists())->toBeFalse();
});
