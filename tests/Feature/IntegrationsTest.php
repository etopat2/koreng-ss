<?php

declare(strict_types=1);

use App\Domain\Communication\Models\SmsMessage;
use App\Domain\Fees\Models\ProviderTransaction;
use App\Models\User;
use App\Support\SchoolPay\SchoolPayGateway;
use App\Support\Settings\SettingStore;
use App\Support\Sms\SmsGuard;
use Database\Seeders\SchoolSeeder;
use Database\Seeders\SettingsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Http;
use Spatie\Activitylog\Models\Activity;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    config(['kss.school_id' => null]);
    $this->seed(SchoolSeeder::class);
    $this->seed(SettingsSeeder::class);
    Gate::define('settings.view', fn () => true);
    Gate::define('settings.manage', fn () => true);
});

it('counts GSM-7 and Unicode segments with the right multi-part limits', function (): void {
    $guard = app(SmsGuard::class);
    expect($guard->segments(str_repeat('a', 160)))->toMatchArray(['segments' => 1, 'encoding' => 'GSM-7'])
        ->and($guard->segments(str_repeat('a', 161)))->toMatchArray(['segments' => 2, 'encoding' => 'GSM-7'])
        ->and($guard->segments(str_repeat('あ', 71)))->toMatchArray(['segments' => 2, 'encoding' => 'Unicode']);
});

it('holds live messages during quiet hours and rejects opted-out numbers', function (): void {
    app(SettingStore::class)->update('sms', ['enabled' => true, 'quiet_hours' => ['start' => '20:00', 'end' => '07:00'], 'opt_out_numbers' => ['+256700000001']]);
    $guard = app(SmsGuard::class);
    expect($guard->check('+256700000001', 'Notice', true)['reason'])->toContain('asked not to receive')
        ->and($guard->check('0700000001', 'Notice', false)['reason'])->toContain('starting with +256');
    $this->travelTo(now()->setTime(21, 0));
    expect($guard->check('+256700000002', 'Notice', true)['reason'])->toContain('quiet hours');
});

it('holds messages in simulation and makes no HTTP request while live SMS is off', function (): void {
    Http::fake();
    $user = User::factory()->create();
    $this->actingAs($user);
    app(SettingStore::class)->update('sms', ['enabled' => true, 'live_enabled' => false]);

    $response = $this->postJson('/api/v1/sms/messages', ['recipient' => '+256700000001', 'message' => 'Term notice']);
    $response->assertCreated()->assertJsonPath('data.status', 'held_simulation')->assertJsonPath('meta.message', 'Not sent - live SMS is off');
    expect(SmsMessage::query()->count())->toBe(1);
    Http::assertNothingSent();
});

it('blocks direct live-switch setting writes and requires all safety checks plus password re-entry', function (): void {
    $user = User::factory()->create();
    $this->actingAs($user);
    app(SettingStore::class)->update('sms', ['enabled' => true, 'username' => 'test', 'api_key' => 'test-key']);
    app(SettingStore::class)->update('sms', ['last_test_at' => now()->toIso8601String()], true);

    $this->putJson('/api/v1/settings/sms', ['data' => ['live_enabled' => true]])->assertUnprocessable();
    $this->postJson('/api/v1/integrations/sms/live', ['enabled' => true, 'password' => 'password', 'confirmation' => 'ENABLE LIVE SMS', 'readiness' => ['quiet_hours' => true]])->assertUnprocessable();
    $this->postJson('/api/v1/integrations/sms/live', ['enabled' => true, 'password' => 'wrong-password', 'confirmation' => 'ENABLE LIVE SMS', 'readiness' => ['quiet_hours' => true, 'opt_outs' => true, 'consent' => true, 'cost_review' => true]])->assertUnprocessable();
    $this->postJson('/api/v1/integrations/sms/live', ['enabled' => true, 'password' => 'password', 'confirmation' => 'ENABLE LIVE SMS', 'readiness' => ['quiet_hours' => true, 'opt_outs' => true, 'consent' => true, 'cost_review' => true]])->assertOk()->assertJsonPath('data.live_enabled', true);
    expect(Activity::query()->where('log_name', 'integrations')->where('event', 'integration.live-switch')->exists())->toBeTrue();
});

it('sends the explicit SMS connection test only to the administrator phone and never returns the API key', function (): void {
    Http::fake(['api.sandbox.africastalking.com/*' => Http::response(['SMSMessageData' => ['Recipients' => [['statusCode' => '101', 'messageId' => 'test-message-1']]]], 200)]);
    $user = User::factory()->create();
    $this->actingAs($user);
    app(SettingStore::class)->update('sms', ['enabled' => true, 'username' => 'sandbox', 'api_key' => 'private-key']);

    $this->postJson('/api/v1/integrations/sms/test', ['recipient' => $user->phone, 'message' => 'Connection test.'])
        ->assertOk()->assertJsonPath('data.success', true)->assertJsonMissing(['private-key']);
    $this->getJson('/api/v1/integrations/sms')->assertOk()->assertJsonPath('data.api_key.configured', true)->assertJsonMissing(['private-key']);
    Http::assertSent(fn ($request) => $request->url() === 'https://api.sandbox.africastalking.com/version1/messaging'
        && $request->hasHeader('apiKey', 'private-key')
        && $request['to'] === $user->phone);
    expect(app(SettingStore::class)->get('sms.last_test_at'))->not->toBe('');
});

it('verifies and deduplicates SMS delivery reports', function (): void {
    $user = User::factory()->create();
    $this->actingAs($user);
    app(SettingStore::class)->update('sms', ['delivery_report_secret' => 'callback-secret']);
    $row = SmsMessage::query()->create(['created_by' => $user->id, 'recipient' => $user->phone, 'message' => 'Notice', 'event' => 'general_notice', 'status' => 'sent', 'provider_message_id' => 'provider-id-1']);

    $this->postJson('/api/v1/sms/delivery-report', ['messageId' => 'provider-id-1', 'reportId' => 'report-1', 'status' => 'Success'])->assertNotFound();
    $this->withHeader('X-Delivery-Secret', 'callback-secret')->postJson('/api/v1/sms/delivery-report', ['messageId' => 'provider-id-1', 'reportId' => 'report-1', 'status' => 'Success'])->assertOk();
    $this->withHeader('X-Delivery-Secret', 'callback-secret')->postJson('/api/v1/sms/delivery-report', ['messageId' => 'provider-id-1', 'reportId' => 'report-1', 'status' => 'Success'])->assertOk();
    expect($row->fresh()->status)->toBe('delivered')->and($row->fresh()->delivery_report_id)->toBe('report-1');
});

it('keeps SchoolPay sync dormant and stages simulator receipts idempotently', function (): void {
    Http::fake();
    $this->artisan('schoolpay:sync')->expectsOutput('Skipped: SchoolPay live sync is off.')->assertSuccessful();
    Http::assertNothingSent();
    $this->artisan('schoolpay:sync', ['--simulate' => true])->assertSuccessful();
    $this->artisan('schoolpay:sync', ['--simulate' => true])->assertSuccessful();
    expect(ProviderTransaction::query()->where('provider_receipt_number', 'like', 'SIM-%')->count())->toBe(1);
    expect(DB::table('provider_transactions')->value('state'))->toBe('staged');
});

it('builds the documented SchoolPay request hash and rejects ranges over 31 days', function (): void {
    Http::fake(['schoolpay.co.ug/*' => Http::response(json_decode(file_get_contents(base_path('tests/Fixtures/schoolpay/transactions.json')), true), 200)]);
    app(SettingStore::class)->update('schoolpay', ['school_code' => '123456', 'api_password' => 'provider-secret']);

    $transactions = app(SchoolPayGateway::class)->fetch('2026-12-01', '2026-12-01');
    expect($transactions)->toHaveCount(2)->and($transactions[1]['transactionKind'])->toBe('supplementary');
    $expectedHash = strtoupper(md5('1234562026-12-01provider-secret'));
    Http::assertSent(fn ($request) => str_ends_with($request->url(), '/123456/2026-12-01/2026-12-01/'.$expectedHash));
    expect(fn () => app(SchoolPayGateway::class)->fetch('2026-12-01', '2027-01-02'))->toThrow(RuntimeException::class);
});
