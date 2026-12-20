<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolesAndPermissionsSeeder extends Seeder
{
    public const ROLES = ['superadmin', 'admin', 'user'];

    public const PERMISSIONS = [
        'manage-agreements',
        'import-agreements',
        'export-agreements',
        'view-notifications',
        'manage-notification-recipients',
        'use-drafting-review-doc-type',
        'fill-document-number',
        'manage-departments',
        'manage-document-types',
        'manage-user-approvals',
        'manage-smtp-settings',
        'run-notification-scan',
        'clear-all-notification-logs',
    ];

    public const USER_PERMISSIONS = [
        'manage-agreements',
        'import-agreements',
        'export-agreements',
        'view-notifications',
        'manage-notification-recipients',
    ];

    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (self::PERMISSIONS as $permissionName) {
            Permission::findOrCreate($permissionName, 'web');
        }

        $superadmin = Role::findOrCreate('superadmin', 'web');
        $admin = Role::findOrCreate('admin', 'web');
        $user = Role::findOrCreate('user', 'web');

        $superadmin->syncPermissions(self::PERMISSIONS);

        $adminPermissions = array_values(array_diff(self::PERMISSIONS, ['manage-user-approvals']));
        $admin->syncPermissions($adminPermissions);

        $user->syncPermissions(self::USER_PERMISSIONS);

        User::query()->each(function (User $model): void {
            $legacyRole = strtolower(trim((string) $model->role));
            $role = in_array($legacyRole, self::ROLES, true) ? $legacyRole : 'user';
            $model->syncRoles([$role]);
        });

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
