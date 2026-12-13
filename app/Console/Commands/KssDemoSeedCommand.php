<?php

declare(strict_types=1);

namespace App\Console\Commands;

use Database\Seeders\DemoDataSeeder;
use Illuminate\Console\Command;

class KssDemoSeedCommand extends Command
{
    protected $signature = 'kss:demo-seed';

    protected $description = 'Create editable sample classes, staff, news and albums in local or staging';

    public function handle(): int
    {
        if (! app()->environment(['local', 'staging'])) {
            $this->error('Demo data is allowed only in local and staging environments.');

            return self::FAILURE;
        }
        $this->call('db:seed', ['--class' => DemoDataSeeder::class]);
        $this->info('Sample classes, staff accounts, news and a private album are ready.');

        return self::SUCCESS;
    }
}
