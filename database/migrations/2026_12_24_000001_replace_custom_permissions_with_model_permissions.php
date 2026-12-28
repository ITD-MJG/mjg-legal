<?php

use App\Models\User;
use App\Support\ModelPermissions;
use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    private const ALL = ['view-any', 'view', 'create', 'edit', 'delete'];

    public function up(): void
    {
        $registrar = app(PermissionRegistrar::class);
        $registrar->forgetCachedPermissions();

        $replacements = $this->replacements();
        $old = Permission::query()->with(['roles', 'users'])
            ->where('guard_name', 'web')
            ->whereIn('name', array_keys($replacements))
            ->get();

        // Fresh install: the seeder creates and assigns the model permissions.
        if ($old->isEmpty()) {
            return;
        }

        foreach (ModelPermissions::names() as $name) {
            Permission::findOrCreate($name, 'web');
        }

        // Every holder of an old permission keeps the same access.
        foreach ($old as $permission) {
            foreach ([...$permission->roles, ...$permission->users] as $holder) {
                $holder->givePermissionTo($replacements[$permission->name]);
            }
        }

        Role::query()->where(['name' => 'superadmin', 'guard_name' => 'web'])->first()
            ?->givePermissionTo(ModelPermissions::names());

        // Access now comes from permissions, so every account needs its role.
        User::query()->doesntHave('roles')->get()->each(function (User $user): void {
            $role = Role::query()->where(['name' => strtolower(trim((string) $user->role)), 'guard_name' => 'web'])->first();

            if ($role) {
                $user->assignRole($role);
            }
        });

        $old->each->delete();
        $registrar->forgetCachedPermissions();
    }

    public function down(): void {}

    /**
     * @return array<string, list<string>>
     */
    private function replacements(): array
    {
        $for = fn (string $subject, array $actions = self::ALL): array => array_map(
            fn (string $action): string => "{$action}-{$subject}",
            $actions
        );

        return [
            'manage-agreements' => [
                ...$for('agreements'),
                ...$for('agreement-histories', ['view-any', 'view', 'create']),
            ],
            'import-agreements' => ['create-agreements'],
            'export-agreements' => ['view-any-agreements'],
            'view-notifications' => $for('email-notifications', ['view-any', 'view']),
            'run-notification-scan' => ['create-email-notifications'],
            'clear-all-notification-logs' => ['delete-email-notifications'],
            'manage-departments' => [...$for('companies'), ...$for('departments')],
            'manage-document-types' => $for('document-types'),
            // The feature is gone (mail is configured in .env).
            'manage-smtp-settings' => [],
            'manage-user-approvals' => $for('users'),
            // Role based now: isPrivileged() / User::allowedDocTypes().
            'fill-document-number' => [],
            'use-drafting-review-doc-type' => [],
            // The feature is gone (notification_recipients was dropped).
            'manage-notification-recipients' => [],
        ];
    }
};
