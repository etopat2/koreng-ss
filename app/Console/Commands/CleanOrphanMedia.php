<?php

declare(strict_types=1);

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

class CleanOrphanMedia extends Command
{
    protected $signature = 'media:clean-orphans {--days=30 : Keep unlinked uploads for at least this many days}';

    protected $description = 'Remove old website uploads that are no longer linked to school content.';

    public function handle(): int
    {
        $keepDays = max(30, (int) $this->option('days'));
        $references = collect();
        foreach (['cms_gallery_photos' => ['image_url'], 'cms_gallery_albums' => ['image_url'], 'cms_partners' => ['image_url'], 'cms_staff_profiles' => ['image_url'], 'cms_vacancies' => ['image_url'], 'cms_downloads' => ['file_url'], 'news_posts' => ['cover_media']] as $table => $columns) {
            if (! Schema::hasTable($table)) {
                continue;
            }
            foreach ($columns as $column) {
                if (Schema::hasColumn($table, $column)) {
                    $references = $references->merge(DB::table($table)->whereNotNull($column)->pluck($column));
                }
            }
        }
        if (Schema::hasTable('settings')) {
            foreach (DB::table('settings')->where('group', 'brand')->whereIn('key', ['logo.crest', 'logo.horizontal', 'logo.mark', 'signature_image', 'stamp_image'])->pluck('value') as $storedValue) {
                $value = json_decode((string) $storedValue, true);
                if (is_string($value) && preg_match('/([0-9A-HJKMNP-TV-Z]{26})$/', $value, $matches) === 1) {
                    $references->push($matches[1]);
                }
            }
        }
        $orphans = DB::table('sync_uploads')->where('created_at', '<', now()->subDays($keepDays))
            ->when($references->isNotEmpty(), fn ($query) => $query->whereNotIn('id', $references->filter(fn ($value) => is_string($value) && strlen($value) === 26)->unique()->values()))
            ->get();
        $disk = Storage::disk('local');
        foreach ($orphans as $upload) {
            $paths = [$upload->path];
            $variants = json_decode((string) ($upload->image_variants ?? ''), true);
            if (is_array($variants)) {
                foreach (['webp', 'avif'] as $format) {
                    $paths = [...$paths, ...array_values($variants[$format] ?? [])];
                }
                if (isset($variants['lqip'])) {
                    $paths[] = $variants['lqip'];
                }
            }
            $disk->delete(array_values(array_filter($paths, 'is_string')));
            DB::table('sync_uploads')->where('id', $upload->id)->delete();
        }
        $this->info('Removed '.$orphans->count().' unlinked upload'.($orphans->count() === 1 ? '' : 's').'.');

        return self::SUCCESS;
    }
}
