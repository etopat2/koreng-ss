<?php

declare(strict_types=1);

namespace App\Support\Sync;

use App\Domain\Identity\Models\Device;
use App\Domain\Students\Models\Student;
use App\Models\User;
use App\Support\Sync\Strategies\AppendOnlyStrategy;
use App\Support\Sync\Strategies\LockedAfterApprovalStrategy;
use App\Support\Sync\Strategies\LwwFieldsStrategy;
use App\Support\Sync\Strategies\ManualReviewStrategy;
use App\Support\Sync\Strategies\ServerAuthoritativeStrategy;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

final class SyncService
{
    /**
     * @param  list<array<string, mixed>>  $mutations
     * @return list<array<string, mixed>>
     */
    public function push(User $user, Device $device, array $mutations, string $clientTime): array
    {
        $started = microtime(true);
        $serverNow = now();
        $client = strtotime($clientTime);
        $skew = $client === false ? 0 : (int) ($serverNow->getTimestamp() * 1000 - $client * 1000);
        $state = DB::table('sync_devices_state')->where(['school_id' => $user->school_id, 'device_id' => $device->id])->first();
        DB::table('sync_devices_state')->updateOrInsert(
            ['school_id' => $user->school_id, 'device_id' => $device->id],
            ['clock_skew_ms' => $skew, 'last_synced_at' => $serverNow, 'created_at' => $state->created_at ?? $serverNow, 'updated_at' => $serverNow],
        );
        $results = [];
        foreach ($mutations as $mutation) {
            try {
                $results[] = DB::transaction(fn () => $this->applyMutation($user, $device, $mutation, $skew));
            } catch (Throwable $exception) {
                report($exception);
                $result = ['mid' => $mutation['mid'] ?? null, 'status' => 'rejected', 'reason_code' => 'invalid', 'reason' => 'We could not save this change. Check the information and try again.'];
                if (isset($mutation['mid'], $mutation['record_id']) && is_string($mutation['mid']) && is_string($mutation['record_id'])) {
                    $result = DB::transaction(function () use ($user, $device, $mutation, $result): array {
                        $existing = DB::table('sync_mutations')->where(['device_id' => $device->id, 'mid' => $mutation['mid']])->first();
                        if ($existing) {
                            return array_merge((array) json_decode($existing->result, true), ['status' => 'duplicate']);
                        }

                        return $this->storeResult($user, $device, $mutation, $result);
                    });
                }
                $results[] = $result;
            }
        }
        Log::info('sync.push.completed', ['school_id' => $user->school_id, 'device_id' => $device->id, 'received' => count($mutations), 'applied' => count(array_filter($results, fn ($r) => in_array($r['status'], ['applied', 'merged'], true))), 'duration_ms' => (int) ((microtime(true) - $started) * 1000)]);

        return $results;
    }

    /**
     * @param  array<string, mixed>  $mutation
     * @return array<string, mixed>
     */
    private function applyMutation(User $user, Device $device, array $mutation, int $skew): array
    {
        $prior = DB::table('sync_mutations')->where(['device_id' => $device->id, 'mid' => $mutation['mid']])->first();
        if ($prior) {
            return array_merge((array) json_decode($prior->result, true), ['status' => 'duplicate']);
        }
        $collection = (string) $mutation['collection'];
        $config = config("sync.collections.{$collection}");
        if (! is_array($config)) {
            return $this->storeResult($user, $device, $mutation, ['status' => 'rejected', 'reason_code' => 'invalid', 'reason' => 'This type of record cannot be synced.']);
        }
        $handler = app($config['handler']);
        $modelClass = $config['model'];
        $record = $modelClass::withTrashed()->find($mutation['record_id']);
        $ability = ($mutation['op'] ?? '') === 'delete' ? 'delete' : ($record ? 'update' : 'create');
        if (! $user->can($config['permissions']['write']) || ! $handler->authorize($user, 'write', $record)) {
            return $this->storeResult($user, $device, $mutation, ['status' => 'rejected', 'reason_code' => 'forbidden', 'reason' => 'You do not have permission to make this change.']);
        }
        if ($record && ! app($config['scope'])->apply($modelClass::query(), $user)->whereKey($record->getKey())->exists()) {
            return $this->storeResult($user, $device, $mutation, ['status' => 'rejected', 'reason_code' => 'forbidden', 'reason' => 'This record is outside your school access.']);
        }
        if (! in_array($mutation['op'] ?? '', ['create', 'update', 'delete'], true)) {
            return $this->storeResult($user, $device, $mutation, ['status' => 'rejected', 'reason_code' => 'invalid', 'reason' => 'This change could not be understood.']);
        }
        if ($record && $ability === 'delete' && ! Gate::forUser($user)->allows('delete', $record)) {
            return $this->storeResult($user, $device, $mutation, ['status' => 'rejected', 'reason_code' => 'forbidden', 'reason' => 'You do not have permission to remove this record.']);
        }
        $locked = $record && in_array($record->getAttribute('status'), ['approved', 'locked'], true);
        $versionChanged = $record && (int) ($mutation['base_version'] ?? $record->version) !== (int) $record->version;
        $reviewFields = (array) ($config['manual_review_fields'] ?? []);
        $changedReviewFields = array_intersect(array_keys((array) ($mutation['fields'] ?? [])), $reviewFields);
        $hasReviewConflict = $versionChanged && $changedReviewFields !== []
            && count(array_intersect($changedReviewFields, array_keys((array) ($record->fm ?? [])))) > 0;
        $strategy = app(match ($config['strategy'] ?? 'lww_fields') {
            'append_only' => AppendOnlyStrategy::class,
            'locked_after_approval' => LockedAfterApprovalStrategy::class,
            'server_authoritative' => ServerAuthoritativeStrategy::class,
            'manual_review' => ManualReviewStrategy::class,
            default => LwwFieldsStrategy::class,
        });
        $outcome = $hasReviewConflict ? 'conflict' : $strategy->outcome($record !== null, (bool) $versionChanged, (bool) $locked);
        if ($outcome === 'rejected') {
            $reasonCode = $locked ? 'locked' : 'invalid';
            $reason = $locked ? 'This record is approved. Ask the Director of Studies to unlock it.' : 'This record can only be added once.';

            return $this->storeResult($user, $device, $mutation, ['status' => 'rejected', 'reason_code' => $reasonCode, 'reason' => $reason]);
        }
        if ($outcome === 'conflict') {
            foreach ((array) ($mutation['fields'] ?? []) as $field => $value) {
                if (! isset(($record->fm ?? [])[$field])) {
                    continue;
                }
                DB::table('sync_conflicts')->insert([
                    'id' => Str::ulid(), 'school_id' => $user->school_id, 'collection' => $collection,
                    'record_id' => $record->getKey(), 'field' => $field,
                    'server_value' => json_encode($record->getAttribute($field)), 'client_value' => json_encode($value),
                    'server_hlc' => (string) (($record->fm ?? [])[$field] ?? ''), 'client_hlc' => (string) (($mutation['hlc'] ?? [])[$field] ?? ''),
                    'created_by_device_id' => $device->id, 'created_at' => now(), 'updated_at' => now(),
                ]);
            }

            return $this->storeResult($user, $device, $mutation, ['status' => 'conflict', 'record' => $this->envelope($collection, $record), 'reason' => 'Two devices changed this record. An authorised staff member must choose which value to keep.']);
        }
        if (($config['strategy'] ?? '') === SyncStrategy::LockedAfterApproval->value && $record && in_array($record->getAttribute('status'), ['approved', 'locked'], true)) {
            return $this->storeResult($user, $device, $mutation, ['status' => 'rejected', 'reason_code' => 'locked', 'reason' => 'This record is approved. Ask the Director of Studies to unlock it.']);
        }
        if ($mutation['op'] === 'delete') {
            if ($record && ! $record->trashed()) {
                $record->setAttribute('version', ((int) $record->version) + 1);
                $record->delete();
            }

            return $this->storeResult($user, $device, $mutation, ['status' => 'applied', 'record' => $record ? $this->envelope($collection, $record) : null]);
        }
        $payload = (array) ($mutation['fields'] ?? []);
        $allowedFields = array_keys((array) $config['fields']);
        $payload = array_intersect_key($payload, array_flip($allowedFields));
        $hlc = array_map(static fn (mixed $stamp): string => (string) $stamp, (array) ($mutation['hlc'] ?? []));
        $authorised = $handler->apply($record, (string) $mutation['record_id'], $payload, $hlc, $skew, $user);

        return $this->storeResult($user, $device, $mutation, ['status' => $outcome, 'record' => $this->envelope($collection, $authorised)]);
    }

    /**
     * @param  array<string, mixed>  $result
     * @param  array<string, mixed>  $mutation
     * @return array<string, mixed>
     */
    private function storeResult(User $user, Device $device, array $mutation, array $result): array
    {
        DB::table('sync_mutations')->insert([
            'school_id' => $user->school_id, 'device_id' => $device->id, 'mid' => $mutation['mid'],
            'collection' => (string) ($mutation['collection'] ?? ''), 'record_id' => (string) ($mutation['record_id'] ?? Str::ulid()),
            'result' => json_encode($result, JSON_THROW_ON_ERROR), 'created_at' => now(),
        ]);

        return array_merge(['mid' => $mutation['mid']], $result);
    }

    /** @return array<string, mixed> */
    public function envelope(string $collection, Model $record): array
    {
        $config = (array) config("sync.collections.{$collection}", []);
        $data = $record->only(array_keys((array) ($config['fields'] ?? [])));
        if ($collection === 'students') {
            if ($record instanceof Student) {
                $data['class_colour'] = $record->schoolClass?->colour;
            }
        }

        $updatedAt = $record->getAttribute('updated_at');
        $deletedAt = $record->getAttribute('deleted_at');

        return ['id' => $record->getKey(), 'collection' => $collection, 'data' => $data, 'version' => (int) ($record->getAttribute('version') ?? 1), 'updated_at' => $updatedAt instanceof CarbonInterface ? $updatedAt->toIso8601String() : null, 'deleted_at' => $deletedAt instanceof CarbonInterface ? $deletedAt->toIso8601String() : null, 'fm' => $record->getAttribute('fm') ?? []];
    }
}
