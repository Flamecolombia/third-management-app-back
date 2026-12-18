<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    public function up(): void
    {
        if (!DB::table('permissions_groups')->where('name', 'thirdDataAudit')->exists()) {
            return;
        }

        $now = now();
        $auditorRoleId = DB::table('roles')->where('name', 'Auditor')->where('guard_name', 'api')->value('id');
        if (!$auditorRoleId) {
            $auditorRoleId = DB::table('roles')->insertGetId([
                'name' => 'Auditor',
                'guard_name' => 'api',
                'system' => 1,
                'active' => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        $permissionsGroupId = DB::table('permissions_groups')->where('name', 'thirdDataAudit')->value('id');
        $permissions = [
            ['name' => 'thirdDataAudit.list', 'caption' => 'Listar auditoria de datos'],
            ['name' => 'thirdDataAudit.get', 'caption' => 'Consultar auditoria de datos'],
            ['name' => 'thirdDataAudit.review', 'caption' => 'Revisar auditoria de datos'],
            ['name' => 'thirdDataAudit.download', 'caption' => 'Descargar soportes de auditoria'],
        ];

        $rootRoleId = DB::table('roles')->where('name', 'Root')->where('guard_name', 'api')->value('id');
        foreach ($permissions as $permission) {
            $permissionId = DB::table('permissions')
                ->where('name', $permission['name'])
                ->where('guard_name', 'api')
                ->value('id');
            if (!$permissionId) {
                $permissionId = DB::table('permissions')->insertGetId([
                    'name' => $permission['name'],
                    'guard_name' => 'api',
                    'caption' => $permission['caption'],
                    'menu' => 1,
                    'permissions_group' => $permissionsGroupId,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
            foreach (array_filter([$rootRoleId, $auditorRoleId]) as $roleId) {
                $exists = DB::table('role_has_permissions')
                    ->where('permission_id', $permissionId)
                    ->where('role_id', $roleId)
                    ->exists();
                if (!$exists) {
                    DB::table('role_has_permissions')->insert([
                        'permission_id' => $permissionId,
                        'role_id' => $roleId,
                    ]);
                }
            }
        }

        $auditorUsers = DB::table('auditors')->pluck('user');
        foreach ($auditorUsers as $userId) {
            $exists = DB::table('model_has_roles')
                ->where('role_id', $auditorRoleId)
                ->where('model_id', $userId)
                ->where('model_type', 'App\\Models\\User')
                ->exists();
            if (!$exists) {
                DB::table('model_has_roles')->insert([
                    'role_id' => $auditorRoleId,
                    'model_type' => 'App\\Models\\User',
                    'model_id' => $userId,
                ]);
            }
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        // Role and permissions remain because they may already be in use.
    }
};
