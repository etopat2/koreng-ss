<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\School;
use App\Models\User;
use App\Support\Identity\Permissions;
use App\Support\Identity\PhoneNumber;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class PermissionSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        foreach (Permissions::all() as $permission) {
            Permission::query()->firstOrCreate(['name' => $permission, 'guard_name' => 'web']);
        }

        $rolePermissions = [
            'Platform Owner' => Permissions::all(),
            'System Administrator' => Permissions::all(),
            'Headteacher' => ['settings.view', 'audit.view', 'users.view', 'cms.view', 'cms.edit', 'cms.publish', 'students.view', 'staff.view', 'academics.view', 'marks.view', 'marks.approve', 'fees.view', 'reports.view', 'reports.export', 'admissions.view', 'admissions.review', 'admissions.approve'],
            'Deputy Headteacher' => ['settings.view', 'users.view', 'students.view', 'staff.view', 'academics.view', 'marks.view', 'marks.approve', 'reports.view'],
            'Director of Studies' => ['academics.view', 'academics.manage', 'students.view', 'marks.view', 'marks.enter', 'marks.approve', 'reports.view', 'reports.export'],
            'Class Teacher' => ['students.view', 'marks.view', 'marks.enter', 'reports.view'],
            'Teacher' => ['students.view', 'academics.view', 'marks.view', 'marks.enter', 'reports.view'],
            'Bursar/Accounts' => ['fees.view', 'fees.record', 'fees.manage', 'reports.view', 'reports.export'],
            'Registrar/Secretary' => ['users.view', 'students.view', 'students.manage', 'students.import', 'staff.view', 'staff.manage', 'cms.view', 'admissions.view', 'admissions.manage', 'admissions.review'],
            'Librarian' => ['students.view', 'library.manage'], 'Nurse/Matron' => ['students.view', 'health.manage', 'students.sensitive.view'],
            'Warden (boarding)' => ['students.view', 'boarding.manage'], 'BoG/PTA Viewer' => ['reports.view'],
            'Student' => ['reports.view'], 'Parent/Guardian' => ['reports.view', 'students.view'],
        ];
        foreach ($rolePermissions as $name => $permissions) {
            $role = Role::query()->firstOrCreate(['name' => $name, 'guard_name' => 'web']);
            $role->syncPermissions($permissions);
        }

        $schoolId = School::currentId();
        $adminPassword = (string) env('ADMIN_PASSWORD', '');
        if ($schoolId !== null && $adminPassword !== '') {
            $phone = env('ADMIN_PHONE') ? PhoneNumber::normalize((string) env('ADMIN_PHONE')) : null;
            $user = User::withoutGlobalScopes()->updateOrCreate(['username' => 'admin'], [
                'school_id' => $schoolId,
                'name' => env('ADMIN_NAME', 'School Administrator'),
                'email' => env('ADMIN_EMAIL'),
                'phone' => $phone,
                'password' => Hash::make($adminPassword),
                'status' => 'active',
                'must_change_password' => false,
            ]);
            $user->syncRoles(['System Administrator']);
        }

        if ($schoolId !== null && app()->environment(['local', 'staging'])) {
            foreach (array_keys($rolePermissions) as $name) {
                if ($name === 'Platform Owner' || $name === 'System Administrator') {
                    continue;
                }
                $username = 'demo_'.Str::slug($name, '_');
                $user = User::withoutGlobalScopes()->firstOrCreate(['username' => $username], [
                    'school_id' => $schoolId, 'name' => 'Demo '.$name, 'email' => null,
                    'password' => Hash::make(Str::random(48)), 'status' => 'active', 'must_change_password' => true,
                ]);
                $user->syncRoles([$name]);
            }
        }
    }
}
