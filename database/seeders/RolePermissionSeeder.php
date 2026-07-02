<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

class RolePermissionSeeder extends Seeder
{
    /*
    |--------------------------------------------------------------------------
    | Modules & Actions
    |--------------------------------------------------------------------------
    */

    private const MODULE_ACTIONS = [

        // Company
        'company' => ['view', 'create', 'edit', 'delete'],
        'branch' => ['view', 'create', 'edit', 'delete'],
        'department' => ['view', 'create', 'edit', 'delete'],
        'role' => ['view', 'create', 'edit', 'delete'],
        'shift' => ['view', 'create', 'edit', 'delete'],
        'weekend' => ['view', 'create', 'edit', 'delete'],
        'holiday' => ['view', 'create', 'edit', 'delete'],

        // Employee
        'employee' => ['view', 'create', 'edit', 'delete', 'restore'],

        // Attendance
        'attendance' => ['view', 'create', 'edit', 'delete'],
        'attendance summary' => ['view'],
        'todays employee' => ['view'],
        'attendance process' => ['run'],

        // Leave
        'leave' => ['view', 'create', 'edit', 'delete', 'approve'],
        'leave policy' => ['view', 'create', 'edit', 'delete'],
        'leave balance' => ['view', 'create', 'edit', 'delete'],
        'leave approval hierarchy' => ['view', 'create', 'edit', 'delete'],

        // Payroll
        'payroll' => ['view', 'create', 'edit', 'delete', 'mark paid'],

        // Project
        'project' => ['view', 'create', 'edit', 'delete'],
        'project task' => ['view', 'create', 'edit', 'delete'],
        'project contributor' => ['view', 'create', 'edit', 'delete'],

        // Announcement
        'announcement' => ['view', 'create', 'edit', 'delete'],
        'notice' => ['view', 'create', 'edit', 'delete'],

        // Users
        'user' => ['view', 'create', 'edit', 'delete'],

        // Settings
        'settings' => ['view', 'edit'],

        // System
        'system' => ['view'],

        // Permissions
        'permission' => ['view', 'create', 'edit', 'delete'],
    ];

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        /*
        |--------------------------------------------------------------------------
        | Clear Permission Cache
        |--------------------------------------------------------------------------
        */

        app()[PermissionRegistrar::class]
            ->forgetCachedPermissions();

        /*
        |--------------------------------------------------------------------------
        | Create Permissions
        |--------------------------------------------------------------------------
        */

        $allPermissions = [];

        foreach (self::MODULE_ACTIONS as $module => $actions) {

            foreach ($actions as $action) {

                $permission = Permission::firstOrCreate([
                    'name' => "{$action} {$module}",
                    'guard_name' => 'sanctum',
                ]);

                $allPermissions[] = $permission->name;
            }
        }

        app()[PermissionRegistrar::class]
            ->forgetCachedPermissions();

        /*
        |--------------------------------------------------------------------------
        | Super Administrator
        |--------------------------------------------------------------------------
        */

        $superAdmin = Role::firstOrCreate([
            'name' => 'Super Administrator',
            'guard_name' => 'sanctum',
        ]);

        $superAdmin->syncPermissions($allPermissions);

        /*
        |--------------------------------------------------------------------------
        | Administrator
        |--------------------------------------------------------------------------
        */

        $administrator = Role::firstOrCreate([
            'name' => 'Administrator',
            'guard_name' => 'sanctum',
        ]);

        $administrator->syncPermissions($allPermissions);

        /*
        |--------------------------------------------------------------------------
        | HR Manager
        |--------------------------------------------------------------------------
        */

        $hrPermissions = [

            // Company
            'view company',
            'view branch',
            'view department',

            // Employee
            'view employee',
            'create employee',
            'edit employee',
            'restore employee',

            // Attendance
            'view attendance',
            'create attendance',
            'edit attendance',
            'view attendance summary',
            'view todays employee',

            // Leave
            'view leave',
            'create leave',
            'edit leave',
            'approve leave',

            // Payroll
            'view payroll',
            'create payroll',
            'mark paid payroll',

            // Project
            'view project',
            'view project task',

            // Announcements
            'view announcement',
        ];

        $hrManager = Role::firstOrCreate([
            'name' => 'HR Manager',
            'guard_name' => 'sanctum',
        ]);

        $hrManager->syncPermissions($hrPermissions);

        /*
        |--------------------------------------------------------------------------
        | Employee
        |--------------------------------------------------------------------------
        */

        $employeePermissions = [

            // Attendance
            'view attendance',
            'create attendance',

            // Leave
            'view leave',
            'create leave',

            // Project
            'view project',
            'view project task',

            // Announcements
            'view notice',
        ];

        $employee = Role::firstOrCreate([
            'name' => 'Employee',
            'guard_name' => 'sanctum',
        ]);

        $employee->syncPermissions($employeePermissions);

        /*
        |--------------------------------------------------------------------------
        | Clear Cache Again
        |--------------------------------------------------------------------------
        */

        app()[PermissionRegistrar::class]
            ->forgetCachedPermissions();

        $this->command->info(
            'Roles & Permissions seeded successfully.'
        );
    }
}