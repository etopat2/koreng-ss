<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\Identity\Permissions;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class RoleController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', User::class);
        $roles = Role::query()->with('permissions')->get()->map(fn (Role $role) => ['id' => $role->id, 'name' => $role->name, 'permissions' => $role->permissions->pluck('name')->values(), 'editable' => $role->name !== 'Platform Owner']);

        return response()->json(['data' => ['registry' => Permissions::registry(), 'roles' => $roles], 'meta' => []]);
    }

    public function store(Request $request): JsonResponse
    {
        $this->authorize('create', User::class);
        $data = $request->validate(['name' => ['required', 'string', 'max:100', 'unique:roles,name'], 'permissions' => ['array'], 'permissions.*' => ['string']]);
        $role = Role::create(['name' => $data['name'], 'guard_name' => 'web']);
        $role->syncPermissions($this->permissions($data['permissions'] ?? []));
        activity('identity')->event('role.created')->causedBy($request->user())->withProperties(['role_id' => $role->id, 'role' => $role->name, 'permissions' => $role->permissions->pluck('name')->values()])->log('Role created');

        return response()->json(['data' => $role->load('permissions'), 'meta' => []], 201);
    }

    public function update(Request $request, Role $role): JsonResponse
    {
        abort_unless($request->user()?->can('users.manage'), 403);
        abort_if($role->name === 'Platform Owner', 403, 'This role is reserved for platform support.');
        $data = $request->validate(['name' => ['sometimes', 'string', 'max:100', 'unique:roles,name,'.$role->id], 'permissions' => ['sometimes', 'array'], 'permissions.*' => ['string']]);
        $old = ['name' => $role->name, 'permissions' => $role->permissions->pluck('name')->values()];
        $role->fill(['name' => $data['name'] ?? $role->name])->save();
        if (isset($data['permissions'])) {
            $role->syncPermissions($this->permissions($data['permissions']));
        }
        activity('identity')->event('role.updated')->causedBy($request->user())->withProperties(['role_id' => $role->id, 'old' => $old, 'new' => ['name' => $role->name, 'permissions' => $role->permissions->pluck('name')->values()], 'ip' => $request->ip()])->log('Role permissions changed');

        return response()->json(['data' => $role->fresh()->load('permissions'), 'meta' => []]);
    }

    public function destroy(Request $request, Role $role): JsonResponse
    {
        abort_unless($request->user()?->can('users.manage'), 403);
        abort_if($role->name === 'Platform Owner' || $role->name === 'System Administrator', 403, 'This role is protected.');
        activity('identity')->event('role.deleted')->causedBy($request->user())->withProperties(['role_id' => $role->id, 'role' => $role->name])->log('Role removed');
        $role->delete();

        return response()->json(['data' => ['message' => 'The role has been removed.'], 'meta' => []]);
    }

    /** @param list<string> $names
     * @return list<Permission>
     */
    private function permissions(array $names): array
    {
        foreach ($names as $name) {
            abort_unless(in_array($name, Permissions::all(), true), 422, 'Choose permissions from the registry.');
        }

        return Permission::query()->where('guard_name', 'web')->whereIn('name', $names)->get()->all();
    }
}
