<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $now = now();
        $permissions = [
            'review-reports',
            'moderate-posts',
            'classify-posts',
            'suspend-users',
            'manage-users',
            'manage-catalog',
            'manage-badges',
            'manage-roles',
            'pin-posts',
            'delete-posts',
        ];

        DB::table('permissions')->insertOrIgnore(array_map(
            fn (string $name): array => ['name' => $name, 'guard_name' => 'web', 'created_at' => $now, 'updated_at' => $now],
            $permissions,
        ));

        $roleIds = DB::table('roles')->whereIn('name', ['moderator', 'administrator'])->pluck('id', 'name');
        $permissionIds = DB::table('permissions')->whereIn('name', $permissions)->pluck('id', 'name');
        $assignments = [
            'moderator' => ['review-reports', 'moderate-posts', 'classify-posts', 'suspend-users'],
            'administrator' => $permissions,
        ];

        foreach ($assignments as $role => $rolePermissions) {
            foreach ($rolePermissions as $permission) {
                DB::table('role_has_permissions')->insertOrIgnore([
                    'role_id' => $roleIds[$role],
                    'permission_id' => $permissionIds[$permission],
                ]);
            }
        }
    }

    public function down(): void
    {
        $permissionIds = DB::table('permissions')->whereIn('name', [
            'review-reports',
            'moderate-posts',
            'classify-posts',
            'suspend-users',
            'manage-users',
            'manage-catalog',
            'manage-badges',
            'manage-roles',
            'pin-posts',
            'delete-posts',
        ])->pluck('id');

        DB::table('role_has_permissions')->whereIn('permission_id', $permissionIds)->delete();
        DB::table('permissions')->whereIn('id', $permissionIds)->delete();
    }
};
