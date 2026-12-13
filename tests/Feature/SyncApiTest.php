<?php

declare(strict_types=1);

use App\Domain\Cms\Models\NewsPost;
use App\Domain\Cms\Models\Notice;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\SchoolSeeder;
use Database\Seeders\SettingsSeeder;
use Database\Seeders\SyncExampleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Spatie\Activitylog\Models\Activity;
use Tests\TestCase;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    config(['kss.school_id' => null]);
    $this->seed([SchoolSeeder::class, SettingsSeeder::class, PermissionSeeder::class]);
});

function syncSession(TestCase $test, User $user, string $clientDevice = 'sync-test-phone'): string
{
    $response = $test->postJson('/api/v1/auth/login', [
        'login' => $user->username, 'password' => 'password', 'device_id' => $clientDevice, 'device_name' => 'Sync test phone',
    ])->assertOk();

    return $response->json('data.token');
}

function syncMutation(array $fields, string $id, ?string $mid = null): array
{
    return ['mid' => $mid ?? (string) Str::ulid(), 'collection' => 'news_posts', 'record_id' => $id, 'op' => 'create', 'fields' => $fields, 'hlc' => array_fill_keys(array_keys($fields), now()->valueOf().'.0001.device-a'), 'base_version' => 0];
}

it('applies mutations idempotently and returns latest state through cursor pull', function (): void {
    $user = User::factory()->create();
    $user->assignRole('System Administrator');
    $token = syncSession($this, $user);
    $recordId = (string) Str::ulid();
    $mutation = syncMutation(['title' => 'First update', 'slug' => 'first-update', 'body' => 'Text'], $recordId);
    $payload = ['device_id' => 'sync-test-phone', 'client_time' => now()->toIso8601String(), 'mutations' => [$mutation]];
    $this->withToken($token)->postJson('/api/v1/sync/push', $payload)->assertOk()->assertJsonPath('data.results.0.status', 'applied');
    $this->app['auth']->forgetGuards();
    $this->withToken($token)->postJson('/api/v1/sync/push', $payload)->assertOk()->assertJsonPath('data.results.0.status', 'duplicate');
    $this->withToken($token)->getJson('/api/v1/sync/pull?cursor=0')->assertOk()->assertJsonPath('data.records.0.id', $recordId)->assertJsonPath('meta.next_cursor', 1);
    expect(NewsPost::query()->count())->toBe(1);
});

it('rejects another device identifier and denies a user without collection permission', function (): void {
    $teacher = User::factory()->create();
    $teacher->assignRole('Teacher');
    $token = syncSession($this, $teacher, 'bound-device');
    $this->withToken($token)->postJson('/api/v1/sync/push', ['device_id' => 'other-device', 'client_time' => now()->toIso8601String(), 'mutations' => []])->assertForbidden();
    $user = User::factory()->create();
    $user->assignRole('Student');
    $token = syncSession($this, $user, 'student-device');
    $this->app['auth']->forgetGuards();
    $payload = ['device_id' => 'student-device', 'client_time' => now()->toIso8601String(), 'mutations' => [syncMutation(['title' => 'No', 'slug' => 'no', 'body' => 'No'], (string) Str::ulid())]];
    $this->withToken($token)->postJson('/api/v1/sync/push', $payload)->assertOk()->assertJsonPath('data.results.0.status', 'rejected')->assertJsonPath('data.results.0.reason_code', 'forbidden');
});

it('reports large client clock skew and supports scoped bootstrap pages', function (): void {
    $user = User::factory()->create();
    $user->assignRole('System Administrator');
    $token = syncSession($this, $user);
    NewsPost::query()->create(['title' => 'A', 'slug' => 'a', 'body' => 'A', 'school_id' => $user->school_id]);
    NewsPost::query()->create(['title' => 'B', 'slug' => 'b', 'body' => 'B', 'school_id' => $user->school_id]);
    $payload = ['device_id' => 'sync-test-phone', 'client_time' => now()->subDays(2)->toIso8601String(), 'mutations' => []];
    $this->withToken($token)->postJson('/api/v1/sync/push', $payload)->assertOk()->assertJsonPath('meta.clock_warning', true);
    $first = $this->withToken($token)->getJson('/api/v1/sync/snapshot?collection=news_posts&limit=1')->assertOk();
    expect($first->json('data.records'))->toHaveCount(1)->and($first->json('meta.page'))->not->toBeNull();
    $page = urlencode($first->json('meta.page'));
    $this->withToken($token)->getJson('/api/v1/sync/snapshot?collection=news_posts&limit=1&page='.$page)->assertOk()->assertJsonPath('meta.has_more', false);
});

it('rejects edits to approved records and gives a plain locked reason', function (): void {
    config(['sync.collections.news_posts.strategy' => 'locked_after_approval']);
    $user = User::factory()->create();
    $user->assignRole('System Administrator');
    $token = syncSession($this, $user);
    $record = NewsPost::query()->create(['title' => 'Approved', 'slug' => 'approved', 'body' => 'Text', 'status' => 'approved', 'school_id' => $user->school_id]);
    $mutation = syncMutation(['title' => 'Changed'], $record->id);
    $mutation['op'] = 'update';
    $mutation['base_version'] = 1;
    $this->app['auth']->forgetGuards();
    $this->withToken($token)->postJson('/api/v1/sync/push', ['device_id' => 'sync-test-phone', 'client_time' => now()->toIso8601String(), 'mutations' => [$mutation]])
        ->assertOk()->assertJsonPath('data.results.0.status', 'rejected')->assertJsonPath('data.results.0.reason_code', 'locked');
});

it('creates an authorised conflict inbox item and resolves it with an audit entry', function (): void {
    config(['sync.collections.news_posts.strategy' => 'manual_review']);
    $user = User::factory()->create();
    $user->assignRole('System Administrator');
    $token = syncSession($this, $user);
    $id = (string) Str::ulid();
    $first = syncMutation(['title' => 'First', 'slug' => 'first', 'body' => 'Text'], $id);
    $this->withToken($token)->postJson('/api/v1/sync/push', ['device_id' => 'sync-test-phone', 'client_time' => now()->toIso8601String(), 'mutations' => [$first]])->assertOk();
    $second = syncMutation(['title' => 'Second'], $id);
    $second['op'] = 'update';
    $second['base_version'] = 0;
    $this->app['auth']->forgetGuards();
    $this->withToken($token)->postJson('/api/v1/sync/push', ['device_id' => 'sync-test-phone', 'client_time' => now()->toIso8601String(), 'mutations' => [$second]])->assertOk()->assertJsonPath('data.results.0.status', 'conflict');
    $this->app['auth']->forgetGuards();
    $inbox = $this->withToken($token)->getJson('/api/v1/sync/conflicts')->assertOk();
    $conflictId = $inbox->json('data.0.id');
    $this->withToken($token)->postJson('/api/v1/sync/conflicts/'.$conflictId.'/resolve', ['choice' => 'client'])->assertOk()->assertJsonPath('data.record.data.title', 'Second');
    expect(Activity::query()->where('description', 'sync.conflict.resolved')->exists())->toBeTrue();
});

it('sends evict events when a user cannot read a changed collection', function (): void {
    $writer = User::factory()->create();
    $writer->assignRole('System Administrator');
    $record = NewsPost::query()->create(['title' => 'News', 'slug' => 'news', 'body' => 'Text', 'school_id' => $writer->school_id]);
    $teacher = User::factory()->create();
    $teacher->assignRole('Teacher');
    $token = syncSession($this, $teacher, 'reader-device');
    $this->withToken($token)->getJson('/api/v1/sync/pull?cursor=0')->assertOk()->assertJsonPath('data.records.0.op', 'evict')->assertJsonPath('data.records.0.id', $record->id);
});

it('converges to the same field value across random two-device interleavings', function (): void {
    $user = User::factory()->create();
    $user->assignRole('System Administrator');
    $tokenA = syncSession($this, $user, 'device-a');
    $this->app['auth']->forgetGuards();
    $tokenB = syncSession($this, $user, 'device-b');
    $this->app['auth']->forgetGuards();
    // Field clocks use Unix milliseconds; keep these safely ahead of client/server skew.
    $clock = (int) now()->valueOf() + 100_000;
    $orders = array_fill(0, 12, [0, 1]);
    foreach ($orders as $index => $order) {
        if ($index % 2 === 1) {
            $order = [1, 0];
        }
        $post = NewsPost::query()->create(['title' => 'Start', 'slug' => 'interleave-'.$index, 'body' => 'Text', 'school_id' => $user->school_id, 'fm' => ['title' => '1.0001.seed']]);
        $recordId = (string) $post->id;
        $mutations = [
            ['mid' => (string) Str::ulid(), 'collection' => 'news_posts', 'record_id' => $recordId, 'op' => 'update', 'fields' => ['title' => 'Device A'], 'hlc' => ['title' => ($clock + 10_000).'.0001.deviceA'], 'base_version' => 1],
            ['mid' => (string) Str::ulid(), 'collection' => 'news_posts', 'record_id' => $recordId, 'op' => 'update', 'fields' => ['title' => 'Device B'], 'hlc' => ['title' => ($clock + 20_000).'.0001.deviceB'], 'base_version' => 1],
        ];
        foreach ($order as $which) {
            $token = $which === 0 ? $tokenA : $tokenB;
            $deviceId = $which === 0 ? 'device-a' : 'device-b';
            $this->app['auth']->forgetGuards();
            $this->withToken($token)->postJson('/api/v1/sync/push', ['device_id' => $deviceId, 'client_time' => now()->toIso8601String(), 'mutations' => [$mutations[$which]]])->assertOk();
        }
        expect(NewsPost::query()->findOrFail($recordId)->title)->toBe('Device B');
    }
});

it('keeps the checked in TypeScript registry generated from config', function (): void {
    $this->artisan('sync:registry', ['--check' => true])->assertExitCode(0);
});

it('keeps example collection seed data idempotent', function (): void {
    $this->seed(SyncExampleSeeder::class);
    $before = [NewsPost::query()->count(), Notice::query()->count(), DB::table('sync_changes')->count()];
    $this->seed(SyncExampleSeeder::class);
    expect([NewsPost::query()->count(), Notice::query()->count(), DB::table('sync_changes')->count()])->toBe($before);
});

it('paginates pull changes and sends deleted records as tombstones', function (): void {
    $user = User::factory()->create();
    $user->assignRole('System Administrator');
    $token = syncSession($this, $user);
    $first = NewsPost::query()->create(['title' => 'One', 'slug' => 'one', 'body' => 'Text', 'school_id' => $user->school_id]);
    NewsPost::query()->create(['title' => 'Two', 'slug' => 'two', 'body' => 'Text', 'school_id' => $user->school_id]);
    $first->delete();
    $this->withToken($token)->getJson('/api/v1/sync/pull?cursor=0&limit=1')->assertOk()->assertJsonPath('meta.next_cursor', 1)->assertJsonPath('meta.has_more', true);
    $this->app['auth']->forgetGuards();
    $this->withToken($token)->getJson('/api/v1/sync/pull?cursor=1&limit=2')->assertOk()->assertJsonPath('meta.next_cursor', 3)->assertJsonPath('meta.has_more', false)->assertJsonPath('data.records.1.deleted_at', fn ($value) => $value !== null);
});
