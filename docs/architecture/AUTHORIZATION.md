# Authorization pattern

The API authenticates with Sanctum personal access tokens issued for one device. Every protected route uses `auth:sanctum`; device-managed routes also use `device.active`, which checks revocation and extends the token expiry to 30 days from the last request. Logout deletes only the current token. Admin device revocation marks the device revoked so the next request returns `401` with `code: device_revoked`.

Use the central permission registry in `App\Support\Identity\Permissions` as the source for the role editor and the seeded permission names. Controllers call `$this->authorize(...)`; model policies should express the action, and Form Request validation should handle request data. Never rely on hidden menus as authorization.

`BelongsToSchool` scopes school records and fills `school_id`. Identity and module queries must preserve that scope. `DataScope::apply($query, $user, $resource)` is the extension point for record-level restrictions. The first version limits the query to the user's school. When class assignments and guardian-child links are introduced, add teacher class/subject and parent linked-child filters there and cover them with policy/query tests.

User roles are editable through the authorized roles API. `Platform Owner` is reserved and cannot be assigned or edited through that API. `System Administrator` is seeded from environment credentials and should use an individual account; shared logins are not supported.

Authentication and account changes are written to the activity log with IP and device metadata. Login failures use the same message whether the account is unknown, inactive, or the password is wrong. Email reset requests also return the same response for known and unknown addresses.
