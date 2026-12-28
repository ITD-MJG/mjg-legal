<?php

use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    public function up(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $drafting = RolesAndPermissionsSeeder::DRAFTING_PERMISSIONS;
        foreach ($drafting as $name) {
            Permission::findOrCreate($name, 'web');
        }

        foreach (['superadmin', 'admin'] as $role) {
            Role::where('name', $role)->where('guard_name', 'web')->first()?->givePermissionTo($drafting);
        }

        // On a fresh database the seeder creates this role.
        $user = Role::where('name', 'user')->where('guard_name', 'web')->first();
        if ($user) {
            Role::findOrCreate('drafting', 'web')
                ->givePermissionTo([...$user->permissions->pluck('name')->all(), ...$drafting]);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        Role::where('name', 'drafting')->where('guard_name', 'web')->first()?->delete();
        Permission::whereIn('name', RolesAndPermissionsSeeder::DRAFTING_PERMISSIONS)->get()->each->delete();

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
