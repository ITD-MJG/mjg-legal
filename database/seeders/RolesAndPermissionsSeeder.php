<?php

namespace Database\Seeders;

use App\Models\User;
use App\Support\ModelPermissions;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolesAndPermissionsSeeder extends Seeder
{
    public const ROLES = ['superadmin', 'admin', 'user'];

    /** Added to the "user" permissions to form the "drafting" role. */
    public const DRAFTING_PERMISSIONS = [
        'view-any-drafting-reviews',
        'view-drafting-reviews',
        'create-drafting-reviews',
        'edit-drafting-reviews',
        'delete-drafting-reviews',
    ];

    /**
     * Permissions of the plain "user" role. Superadmin gets every model
     * permission, admin everything except user management.
     */
    public const USER_PERMISSIONS = [
        'view-any-agreements',
        'view-agreements',
        'create-agreements',
        'edit-agreements',
        'delete-agreements',
        'view-any-agreement-histories',
        'view-agreement-histories',
        'create-agreement-histories',
        'view-any-email-notifications',
        'view-email-notifications',
    ];

    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $permissions = ModelPermissions::names();

        foreach ($permissions as $permissionName) {
            Permission::findOrCreate($permissionName, 'web');
        }

        $superadmin = Role::findOrCreate('superadmin', 'web');
        $admin = Role::findOrCreate('admin', 'web');
        $user = Role::findOrCreate('user', 'web');

        $superadmin->syncPermissions($permissions);

        $admin->syncPermissions(array_values(array_filter(
            $permissions,
            fn (string $name): bool => ! str_ends_with($name, '-users')
        )));

        $user->syncPermissions(self::USER_PERMISSIONS);

        Role::findOrCreate('drafting', 'web')
            ->syncPermissions([...self::USER_PERMISSIONS, ...self::DRAFTING_PERMISSIONS]);

        User::query()->each(function (User $model): void {
            // Drafting access is granted by hand; re-seeding must not take it back.
            if ($model->hasRole('drafting')) {
                return;
            }

            $legacyRole = strtolower(trim((string) $model->role));
            $role = in_array($legacyRole, self::ROLES, true) ? $legacyRole : 'user';
            $model->syncRoles([$role]);
        });

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
