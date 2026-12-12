<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Domain\Identity\Imports\UsersSpreadsheetImport;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\Identity\PhoneNumber;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Maatwebsite\Excel\Facades\Excel;
use Spatie\Permission\Models\Role;
use Symfony\Component\HttpFoundation\StreamedResponse;

class UserController extends Controller
{
    public function index(): JsonResponse
    {
        $this->authorize('viewAny', User::class);
        $users = User::query()->with('roles')->paginate(50);

        return response()->json(['data' => $users->items(), 'meta' => ['current_page' => $users->currentPage(), 'last_page' => $users->lastPage()]]);
    }

    public function store(Request $request): JsonResponse
    {
        $this->authorize('create', User::class);
        $data = $this->validatedUser($request, true);
        $roles = $this->validatedRoles($data['roles'] ?? []);
        unset($data['roles']);
        $data['phone'] = isset($data['phone']) ? PhoneNumber::normalize($data['phone']) : null;
        $temporaryPassword = $data['password'] ?? Str::password(20);
        $data['password'] = Hash::make($temporaryPassword);
        $data['must_change_password'] = true;
        $user = User::query()->create($data);
        $user->syncRoles($roles);
        activity('identity')->event('user.created')->causedBy($request->user())->performedOn($user)->log('User account created');

        return response()->json(['data' => ['user' => $user->load('roles'), 'temporary_password' => $temporaryPassword], 'meta' => []], 201);
    }

    public function show(User $user): JsonResponse
    {
        $this->authorize('view', $user);

        return response()->json(['data' => $user->load('roles'), 'meta' => []]);
    }

    public function update(Request $request, User $user): JsonResponse
    {
        $this->authorize('update', $user);
        $data = $this->validatedUser($request, false, $user);
        $roles = $this->validatedRoles($data['roles'] ?? null);
        unset($data['roles'], $data['password']);
        if (array_key_exists('phone', $data) && $data['phone'] !== null) {
            $data['phone'] = PhoneNumber::normalize($data['phone']);
        }
        $user->fill($data)->save();
        if ($roles !== null) {
            $user->syncRoles($roles);
        }
        activity('identity')->event('user.updated')->causedBy($request->user())->performedOn($user)->log('User account updated');

        return response()->json(['data' => $user->fresh()->load('roles'), 'meta' => []]);
    }

    public function destroy(Request $request, User $user): JsonResponse
    {
        $this->authorize('delete', $user);
        $user->forceFill(['status' => 'inactive'])->save();
        $user->tokens()->delete();
        activity('identity')->event('user.deactivated')->causedBy($request->user())->performedOn($user)->log('User account deactivated');

        return response()->json(['data' => ['message' => 'The account has been deactivated.'], 'meta' => []]);
    }

    public function resetPassword(Request $request, User $user): JsonResponse
    {
        $this->authorize('update', $user);
        $password = (string) Str::password(20);
        $user->forceFill(['password' => Hash::make($password), 'must_change_password' => true])->save();
        $user->tokens()->delete();
        activity('identity')->event('user.password_reset')->causedBy($request->user())->performedOn($user)->log('User password reset');

        return response()->json(['data' => ['temporary_password' => $password, 'must_change_password' => true], 'meta' => []]);
    }

    public function template(): StreamedResponse
    {
        $this->authorize('create', User::class);

        return response()->streamDownload(static function (): void {
            echo "name,username,phone,email,role\r\n";
        }, 'users-template.csv', ['Content-Type' => 'text/csv']);
    }

    public function previewImport(Request $request): JsonResponse
    {
        $this->authorize('create', User::class);
        $request->validate(['file' => ['required', 'file', 'mimes:csv,txt,xlsx,xls', 'max:10240']]);
        $sheets = Excel::toArray(new UsersSpreadsheetImport, $request->file('file'));
        $rows = $sheets[0] ?? [];
        $headings = array_map(fn ($heading) => Str::snake(trim((string) $heading)), array_shift($rows) ?? []);
        $preview = [];
        foreach (array_values($rows) as $index => $row) {
            $item = array_combine($headings, array_pad(array_slice($row, 0, count($headings)), count($headings), null)) ?: [];
            $validator = Validator::make($item, ['name' => ['required', 'string', 'max:190'], 'username' => ['required', 'alpha_dash', 'max:80', 'unique:users,username'], 'phone' => ['nullable', 'string', 'max:30'], 'email' => ['nullable', 'email'], 'role' => ['required', 'exists:roles,name']]);
            if ($validator->passes() && ! in_array($item['role'], ['Platform Owner'], true)) {
                try {
                    if (! empty($item['phone'])) {
                        PhoneNumber::normalize((string) $item['phone']);
                    }
                } catch (ValidationException $exception) {
                    $validator->errors()->add('phone', 'Enter a valid Uganda phone number.');
                }
            } elseif (($item['role'] ?? null) === 'Platform Owner') {
                $validator->errors()->add('role', 'Platform Owner cannot be assigned from a spreadsheet.');
            }
            $preview[] = ['row' => $index + 2, 'data' => $item, 'errors' => $validator->errors()->toArray()];
        }

        return response()->json(['data' => $preview, 'meta' => ['valid_rows' => count(array_filter($preview, fn ($row) => $row['errors'] === [])), 'invalid_rows' => count(array_filter($preview, fn ($row) => $row['errors'] !== [])), 'dry_run' => true]]);
    }

    public function import(Request $request): JsonResponse
    {
        $this->authorize('create', User::class);
        $request->validate(['file' => ['required', 'file', 'mimes:csv,txt,xlsx,xls', 'max:10240']]);
        $sheets = Excel::toArray(new UsersSpreadsheetImport, $request->file('file'));
        $rows = $sheets[0] ?? [];
        $headings = array_map(fn ($heading) => Str::snake(trim((string) $heading)), array_shift($rows) ?? []);
        $created = [];
        foreach ($rows as $row) {
            $item = array_combine($headings, array_pad(array_slice($row, 0, count($headings)), count($headings), null)) ?: [];
            Validator::make($item, ['name' => ['required', 'string', 'max:190'], 'username' => ['required', 'alpha_dash', 'max:80', 'unique:users,username'], 'phone' => ['nullable', 'string', 'max:30'], 'email' => ['nullable', 'email'], 'role' => ['required', 'exists:roles,name']])->validate();
            abort_if($item['role'] === 'Platform Owner', 422, 'Platform Owner cannot be assigned from a spreadsheet.');
            $temporaryPassword = Str::password(20);
            $user = User::query()->create(['name' => $item['name'], 'username' => $item['username'], 'phone' => empty($item['phone']) ? null : PhoneNumber::normalize((string) $item['phone']), 'email' => $item['email'] ?: null, 'password' => Hash::make($temporaryPassword), 'status' => 'active', 'must_change_password' => true]);
            $user->assignRole($item['role']);
            $created[] = ['id' => $user->id, 'name' => $user->name, 'username' => $user->username, 'temporary_password' => $temporaryPassword];
        }

        return response()->json(['data' => $created, 'meta' => ['created' => count($created)]], 201);
    }

    public function slips(Request $request): View
    {
        $this->authorize('viewAny', User::class);
        $credentials = $request->validate(['credentials' => ['required', 'array', 'max:100'], 'credentials.*.id' => ['required', 'string'], 'credentials.*.temporary_password' => ['required', 'string']])['credentials'];
        $users = User::query()->whereIn('id', array_column($credentials, 'id'))->with('roles')->get();
        $passwords = [];
        foreach ($credentials as $credential) {
            if (is_array($credential) && is_string($credential['id'] ?? null) && is_string($credential['temporary_password'] ?? null)) {
                $passwords[$credential['id']] = $credential['temporary_password'];
            }
        }

        return view('portal.credentials', ['users' => $users, 'passwords' => $passwords]);
    }

    /** @return array<string, mixed> */
    private function validatedUser(Request $request, bool $create, ?User $user = null): array
    {
        $required = $create ? 'required' : 'sometimes';

        return $request->validate([
            'name' => [$required, 'string', 'max:190'], 'username' => [$required, 'alpha_dash', 'max:80', 'unique:users,username'.($user ? ','.$user->id : '')],
            'phone' => ['sometimes', 'nullable', 'string', 'max:30', 'unique:users,phone'.($user ? ','.$user->id : '')],
            'email' => ['sometimes', 'nullable', 'email', 'max:190', 'unique:users,email'.($user ? ','.$user->id : '')],
            'status' => ['sometimes', 'in:active,inactive'], 'roles' => ['sometimes', 'array'], 'roles.*' => ['string'],
            'password' => [$create ? 'sometimes' : 'prohibited', 'string', 'min:'.setting('security.password_min_length', 12)],
        ]);
    }

    /** @param list<string>|null $roles
     * @return list<string>|null
     */
    private function validatedRoles(?array $roles): ?array
    {
        if ($roles === null) {
            return null;
        }
        if (in_array('Platform Owner', $roles, true)) {
            throw ValidationException::withMessages(['roles' => 'Platform Owner is reserved for platform support.']);
        }
        foreach ($roles as $name) {
            abort_unless(Role::query()->where('name', $name)->where('guard_name', 'web')->exists(), 422, 'Choose a role from the list.');
        }

        return $roles;
    }
}
