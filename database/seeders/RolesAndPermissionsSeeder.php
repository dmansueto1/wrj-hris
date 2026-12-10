<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolesAndPermissionsSeeder extends Seeder
{
    /**
     * Permissions granted to each role (PRD section 3). `app.sign-in` (T-21) lets a user sign in
     * to the web app; workers do not have it and clock in at the kiosk only.
     *
     * @var array<string, list<string>>
     */
    public const ROLE_PERMISSIONS = [
        'admin' => [
            'app.sign-in',
            'attendance.clock',
            'attendance.view-own',
            'attendance.view-all',
            'attendance.correct',
            'users.manage',
            'projects.manage',
            'materials.manage',
            'material-entries.create',
            'expenses.view',
            'reports.export',
            'devices.manage',
            'settings.manage',
            'dashboard.overview',
            'audit.view',
        ],
        'staff' => [
            'app.sign-in',
            'attendance.clock',
            'attendance.view-own',
            'attendance.view-all',
            'materials.manage',
            'material-entries.create',
            'expenses.view',
            'reports.export',
        ],
        'worker' => [
            'attendance.clock',
            'attendance.view-own',
        ],
        // T-22: signs in, clocks in and out, sees own attendance and records material purchases.
        'warehouseman' => [
            'app.sign-in',
            'attendance.clock',
            'attendance.view-own',
            'material-entries.create',
        ],
    ];

    /**
     * Create the roles and permissions. Safe to run more than once.
     */
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (collect(self::ROLE_PERMISSIONS)->flatten()->unique() as $permission) {
            Permission::firstOrCreate(['name' => $permission, 'guard_name' => 'web']);
        }

        foreach (self::ROLE_PERMISSIONS as $role => $permissions) {
            Role::firstOrCreate(['name' => $role, 'guard_name' => 'web'])
                ->syncPermissions($permissions);
        }
    }
}
