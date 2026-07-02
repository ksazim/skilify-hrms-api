<?php

namespace App\Http\Controllers\Api\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

class RolePermissionController extends Controller
{
    private const MODULE_ACTIONS = [
        // Organization
        'company'        => ['view', 'create', 'edit', 'delete'],
        'employee'       => ['view', 'create', 'edit', 'delete'],
        'department'     => ['view', 'create', 'edit', 'delete'],

        // Time & Leave
        'attendance'     => ['view', 'create', 'edit', 'delete'],
        'leave'          => ['view', 'create', 'edit', 'delete'],
        'holiday'        => ['view', 'create', 'edit', 'delete'],

        // Finance
        'payroll'        => ['view', 'create', 'edit', 'delete'],
        'salary'         => ['view', 'create', 'edit', 'delete'],

        // Access Control
        'users'          => ['view', 'create', 'edit', 'delete'],
        'roles'          => ['view', 'create', 'edit', 'delete'],

        // Talent
        'recruitment'    => ['view', 'create', 'edit', 'delete'],
        'training'       => ['view', 'create', 'edit', 'delete'],
        'performance'    => ['view', 'create', 'edit', 'delete'],

        // Communication
        'announcements'  => ['view', 'create', 'edit', 'delete'],

        // Insights & System
        'reports'        => ['view', 'create', 'edit', 'delete'],
        'setup'          => ['view', 'create', 'edit', 'delete'],
    ];

    // =========================================================================
    // LIST  GET /admin/roles
    // =========================================================================
    public function index(): JsonResponse
    {
        $roles = Role::with('permissions')->get()->map(fn ($role) => $this->formatRole($role));

        return response()->json([
            'success' => true,
            'data'    => $roles,
        ]);
    }

    // =========================================================================
    // SHOW  GET /admin/roles/{id}
    // =========================================================================
    public function show(int $id): JsonResponse
    {
        $role = Role::with('permissions')->findOrFail($id);

        return response()->json([
            'success' => true,
            'data'    => $this->formatRole($role),
        ]);
    }

    // =========================================================================
    // CREATE  POST /admin/roles
    //
    // FIX: Spatie's Role model only mass-assigns [name, guard_name].
    //      Custom columns (description, initials, color, protected) must be
    //      written via a direct DB update after the Spatie create call, or
    //      you must extend the Role model and add those columns to $fillable.
    //      Using DB::table() here keeps the controller self-contained without
    //      requiring a custom model class.
    // =========================================================================
    public function store(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'name'        => 'required|string|max:80|unique:roles,name',
            'description' => 'nullable|string|max:255',
            'initials'    => 'required|string|max:2',
            'color'       => 'nullable|string|max:20',
            'protected'   => 'nullable|boolean',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed.',
                'errors'  => $validator->errors(),
            ], 422);
        }

        DB::beginTransaction();

        try {
            // Spatie handles name + guard_name
            $role = Role::create([
                'name'       => $request->name,
                'guard_name' => 'web',
            ]);

            // FIX: write custom columns separately — Spatie's Role won't fill them
            DB::table('roles')->where('id', $role->id)->update([
                'description' => $request->description,
                'initials'    => strtoupper($request->initials),
                'color'       => $request->input('color', '#C9A96E'),
                'protected'   => $request->boolean('protected', false),
            ]);

            // FIX: clear Spatie permission cache after role creation so any
            //      middleware checks immediately reflect the new role
            app()[PermissionRegistrar::class]->forgetCachedPermissions();

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => "Role \"{$role->name}\" created successfully.",
                'data'    => $this->formatRole($role->fresh('permissions')),
            ], 201);

        } catch (\Throwable $e) {
            DB::rollBack();
            return $this->serverError($e);
        }
    }

    // =========================================================================
    // UPDATE  PUT /admin/roles/{id}
    // =========================================================================
    public function update(Request $request, int $id): JsonResponse
    {
        $role = Role::findOrFail($id);

        $validator = Validator::make($request->all(), [
            'name'        => "required|string|max:80|unique:roles,name,{$id}",
            'description' => 'nullable|string|max:255',
            'initials'    => 'required|string|max:2',
            'color'       => 'nullable|string|max:20',
            'protected'   => 'nullable|boolean',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed.',
                'errors'  => $validator->errors(),
            ], 422);
        }

        DB::beginTransaction();

        try {
            // Spatie's update() only reliably writes name/guard_name
            $role->name = $request->name;
            $role->save();

            // FIX: custom columns via direct DB update (same reason as store)
            DB::table('roles')->where('id', $role->id)->update([
                'description' => $request->description,
                'initials'    => strtoupper($request->initials),
                'color'       => $request->input('color', $role->color ?? '#C9A96E'),
                // FIX: cast to bool explicitly — DB column may return 0/1 as int
                'protected'   => $request->boolean('protected', (bool) ($role->protected ?? false)),
            ]);

            // FIX: clear Spatie permission cache after role update
            app()[PermissionRegistrar::class]->forgetCachedPermissions();

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => "Role \"{$role->name}\" updated successfully.",
                'data'    => $this->formatRole($role->fresh('permissions')),
            ]);

        } catch (\Throwable $e) {
            DB::rollBack();
            return $this->serverError($e);
        }
    }

    // =========================================================================
    // DELETE  DELETE /admin/roles/{id}
    //
    // FIX: $role->protected comes from the DB as a raw int (0/1) or string
    //      depending on the driver. Cast explicitly to bool before checking.
    // =========================================================================
    public function destroy(int $id): JsonResponse
    {
        $role = Role::findOrFail($id);

        // FIX: explicit (bool) cast — avoids truthy/falsy surprises from DB int
        if ((bool) ($role->protected ?? false)) {
            return response()->json([
                'success' => false,
                'message' => "The role \"{$role->name}\" is protected and cannot be deleted.",
            ], 403);
        }

        DB::beginTransaction();

        try {
            $role->syncPermissions([]);
            $role->delete();

            // FIX: clear Spatie cache after deleting role + stripping its permissions
            app()[PermissionRegistrar::class]->forgetCachedPermissions();

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Role deleted successfully.',
            ]);

        } catch (\Throwable $e) {
            DB::rollBack();
            return $this->serverError($e);
        }
    }

    // =========================================================================
    // SYNC PERMISSIONS  POST /admin/roles/{id}/permissions
    //
    // FIX: forgetCachedPermissions() is now called after syncPermissions() so
    //      any middleware using can() / hasPermission() immediately sees the
    //      updated grant set without waiting for the Spatie cache to expire.
    // =========================================================================
    public function syncPermissions(Request $request, int $id): JsonResponse
    {
        $role = Role::findOrFail($id);

        $validator = Validator::make($request->all(), [
            'permissions'          => 'required|array',
            'permissions.*'        => 'array',
            'permissions.*.view'   => 'nullable|boolean',
            'permissions.*.create' => 'nullable|boolean',
            'permissions.*.edit'   => 'nullable|boolean',
            'permissions.*.delete' => 'nullable|boolean',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed.',
                'errors'  => $validator->errors(),
            ], 422);
        }

        DB::beginTransaction();

        try {
            $toGrant = [];

            foreach ($request->permissions as $module => $actions) {
                if (!array_key_exists($module, self::MODULE_ACTIONS)) {
                    continue;
                }

                foreach (self::MODULE_ACTIONS[$module] as $action) {
                    if (!empty($actions[$action])) {
                        $permName = "{$action} {$module}";

                        Permission::firstOrCreate(
                            ['name' => $permName, 'guard_name' => 'web']
                        );

                        $toGrant[] = $permName;
                    }
                }
            }

            $role->syncPermissions($toGrant);

            // FIX: clear Spatie permission cache after every sync so that live
            //      middleware checks (can(), hasPermission()) immediately reflect
            //      the newly granted / revoked permissions without waiting for
            //      the cache TTL to expire.
            app()[PermissionRegistrar::class]->forgetCachedPermissions();

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => "Permissions for \"{$role->name}\" saved successfully.",
                'data'    => $this->formatRole($role->fresh('permissions')),
                'granted' => count($toGrant),
            ]);

        } catch (\Throwable $e) {
            DB::rollBack();
            return $this->serverError($e);
        }
    }

    // =========================================================================
    // GET ALL PERMISSIONS  GET /admin/permissions
    // =========================================================================
    public function allPermissions(): JsonResponse
    {
        $grouped = [];

        foreach (self::MODULE_ACTIONS as $module => $actions) {
            $grouped[$module] = [];
            foreach ($actions as $action) {
                $grouped[$module][$action] = Permission::where('name', "{$action} {$module}")
                    ->where('guard_name', 'web')
                    ->exists();
            }
        }

        return response()->json([
            'success' => true,
            'data'    => $grouped,
        ]);
    }

    // =========================================================================
    // SEED PERMISSIONS  POST /admin/permissions/seed
    // =========================================================================
    public function seedPermissions(): JsonResponse
    {
        DB::beginTransaction();

        try {
            $created = 0;

            foreach (self::MODULE_ACTIONS as $module => $actions) {
                foreach ($actions as $action) {
                    $perm = Permission::firstOrCreate(
                        ['name' => "{$action} {$module}", 'guard_name' => 'web']
                    );
                    if ($perm->wasRecentlyCreated) {
                        $created++;
                    }
                }
            }

            // FIX: clear cache after seeding so new permissions are immediately usable
            app()[PermissionRegistrar::class]->forgetCachedPermissions();

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => "{$created} new permission(s) created.",
            ]);

        } catch (\Throwable $e) {
            DB::rollBack();
            return $this->serverError($e);
        }
    }

    // =========================================================================
    // PRIVATE HELPERS
    // =========================================================================

    /**
     * Format a Role model into the shape the Vue component expects.
     *
     * FIX: Every module in MODULE_ACTIONS is always present in the returned
     *      permissions map, even if the role has no permissions at all.
     *      This guarantees the Vue component never receives undefined for a
     *      module key, which previously caused hasPermission() to return
     *      undefined and broke the toggle UI for fresh/empty roles.
     *
     * FIX: (bool) cast on `protected` so the JSON always sends true/false,
     *      never the raw DB integer 0/1 which confuses the Vue :disabled binding.
     */
    private function formatRole(Role $role): array
    {
        $granted = $role->permissions->pluck('name')->flip();

        $permissions = [];

        foreach (self::MODULE_ACTIONS as $module => $actions) {
            $permissions[$module] = [];
            foreach ($actions as $action) {
                // FIX: explicitly cast to bool so JSON never emits null/1/0
                $permissions[$module][$action] = (bool) isset($granted["{$action} {$module}"]);
            }
        }

        return [
            'id'          => $role->id,
            'name'        => $role->name,
            'description' => $role->description ?? '',
            'initials'    => $role->initials ?? strtoupper(substr($role->name, 0, 2)),
            'color'       => $role->color ?? '#C9A96E',
            // FIX: always emit a proper JSON boolean, never a DB integer
            'protected'   => (bool) ($role->protected ?? false),
            'permissions' => $permissions,
        ];
    }

    private function serverError(\Throwable $e): JsonResponse
    {
        report($e);

        return response()->json([
            'success' => false,
            'message' => 'An unexpected error occurred. Please try again.',
            'debug'   => config('app.debug') ? $e->getMessage() : null,
        ], 500);
    }
}