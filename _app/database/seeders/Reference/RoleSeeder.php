<?php

declare(strict_types=1);

namespace Database\Seeders\Reference;

use App\Authorization\CustomPermissions;
use App\Authorization\ResourcePermissions;
use App\Enums\StaffRole;
use App\Models\Role;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

/**
 * Seven roles and the custom permission matrix (docs/06-panels/roles-permissions.md). Idempotent: roles and permissions are
 * created when missing. A role created in this run receives its whole matrix; an existing role receives only the matrix
 * permissions created in this run, so a grant a manager removed on the role screen is never given back.
 * A permission that left both catalogues is deleted together with its role links, so a retired permission cannot linger
 * in production; a grant a manager added to a role by hand is kept (ADR 0080).
 */
final class RoleSeeder extends Seeder
{
    private const int CHUNK = 200;

    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $names = array_values(array_unique([...CustomPermissions::all(), ...ResourcePermissions::all()]));
        $existing = Permission::query()->where('guard_name', 'web')->pluck('name')->all();
        $now = now();

        $created = array_values(array_diff($names, $existing));

        // One insert per chunk instead of a lookup and an insert per permission: this seeder runs in a great many tests.
        foreach (array_chunk($created, self::CHUNK) as $chunk) {
            Permission::query()->insert(array_map(static fn (string $name): array => ['name' => $name, 'guard_name' => 'web', 'created_at' => $now, 'updated_at' => $now], $chunk));
        }

        Permission::query()->where('guard_name', 'web')->whereNotIn('name', $names)->get()->each->delete();

        $ids = Permission::query()->where('guard_name', 'web')->pluck('id', 'name');

        foreach (StaffRole::cases() as $staffRole) {
            $role = Role::findOrCreate($staffRole->value, 'web');
            $wanted = [...CustomPermissions::forRole($staffRole), ...ResourcePermissions::forRole($staffRole)];

            if (! $role->wasRecentlyCreated) {
                $wanted = array_intersect($wanted, $created);
            }

            $role->permissions()->syncWithoutDetaching($ids->only($wanted)->values()->all());
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
