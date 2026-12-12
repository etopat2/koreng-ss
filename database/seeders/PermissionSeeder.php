<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class PermissionSeeder extends Seeder
{
    public function run(): void
    {
        foreach (['settings.view', 'settings.manage', 'audit.view'] as $permission) {
            Permission::query()->firstOrCreate(['name' => $permission, 'guard_name' => 'web']);
        }
        $admin = Role::query()->firstOrCreate(['name' => 'System Administrator', 'guard_name' => 'web']);
        $admin->givePermissionTo(Permission::query()->where('guard_name', 'web')->get());
        $headteacher = Role::query()->firstOrCreate(['name' => 'Headteacher', 'guard_name' => 'web']);
        $headteacher->givePermissionTo(['settings.view', 'audit.view']);
    }
}
