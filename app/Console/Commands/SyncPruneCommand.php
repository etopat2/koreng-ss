<?php

declare(strict_types=1);

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class SyncPruneCommand extends Command
{
    protected $signature = 'sync:prune {--days= : Retention days, defaults to config/sync.php}';

    protected $description = 'Remove sync history that every active device has already passed';

    public function handle(): int
    {
        $days = max(1, (int) ($this->option('days') ?: config('sync.retention_days', 90)));
        $cutoff = now()->subDays($days);
        $minCursor = DB::table('sync_devices_state')->selectRaw('school_id, MIN(last_cursor) as cursor')->groupBy('school_id')->get()->keyBy('school_id');
        $deleted = 0;
        DB::table('sync_changes')->where('changed_at', '<', $cutoff)->orderBy('seq')->chunkById(500, function ($rows) use ($minCursor, &$deleted): void {
            $safe = $rows->filter(fn ($row) => isset($minCursor[$row->school_id]) && (int) $row->seq <= (int) $minCursor[$row->school_id]->cursor)->pluck('seq');
            if ($safe->isNotEmpty()) {
                $deleted += DB::table('sync_changes')->whereIn('seq', $safe)->delete();
            }
        }, 'seq');
        DB::table('sync_mutations')->where('created_at', '<', $cutoff)->delete();
        $this->info("Pruned {$deleted} acknowledged sync changes.");

        return self::SUCCESS;
    }
}
