<?php

namespace Database\Seeders;

use App\Models\PermissionsGroup;
use App\Models\User;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;

class RoleSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $rootRole = Role::create(['name' => 'Root', 'system' => 1, 'active' => 1, 'guard_name' => 'api', 'home_url' => '/thirdRegistration']);
        $thirdRole = Role::create(['name' => 'Tercero', 'system' => 1, 'active' => 1, 'guard_name' => 'api', 'home_url' => '/thirdDataEntryProcess']);
        $auditorRole = Role::create(['name' => 'Auditor', 'system' => 1, 'active' => 1, 'guard_name' => 'api', 'home_url' => '/thirdDataAudit']);
        $rootUser = User::where('document_number', 'root')->first();
        $rootUser->assignRole($rootRole);
        //permission groups
        $permissionsGroupRole = PermissionsGroup::where('name', 'role')->value('id');
        $permissionsGroupUser = PermissionsGroup::where('name', 'user')->value('id');
        $permissionsGroupThird = PermissionsGroup::where('name', 'third')->value('id');
        $permissionsGroupSupport = PermissionsGroup::where('name', 'support')->value('id');
        $permissionsGroupThirdType = PermissionsGroup::where('name', 'thirdType')->value('id');
        $permissionsGroupAuditor = PermissionsGroup::where('name', 'auditor')->value('id');
        $permissionsGroupForm = PermissionsGroup::where('name', 'form')->value('id');
        $permissionsGroupThirdRegistration = PermissionsGroup::where('name', 'thirdRegistration')->value('id');
        $permissionsGroupThirdCheck = PermissionsGroup::where('name', 'thirdCheck')->value('id');
        $permissionsGroupDynamicList = PermissionsGroup::where('name', 'dynamicList')->value('id');
        $permissionsGroupsThirdDataEntryProcess = PermissionsGroup::where('name', 'thirdDataEntryProcess')->value('id');
        $permissionsGroupsThirdDataAudit = PermissionsGroup::where('name', 'thirdDataAudit')->value('id');
        


        /*
            |--------------------------------------------------------------------------
            | Role permissions
            |--------------------------------------------------------------------------
        */
        Permission::create([
            'name' => 'role.list',
            'caption' => 'Listar Roles',
            'permissions_group' => $permissionsGroupRole,
            'guard_name' => 'api'
        ])->syncRoles([$rootRole]);

        Permission::create([
            'name' => 'role.create',
            'caption' => 'Crear Rol',
            'permissions_group' => $permissionsGroupRole,
            'guard_name' => 'api'
        ])->syncRoles([$rootRole]);

        Permission::create([
            'name' => 'role.update',
            'caption' => 'Actualizar Rol',
            'permissions_group' => $permissionsGroupRole,
            'guard_name' => 'api'
        ])->syncRoles([$rootRole]);
        
        Permission::create([
            'name' => 'role.get',
            'caption' => 'Consultar Rol',
            'permissions_group' => $permissionsGroupRole,
            'guard_name' => 'api'
        ])->syncRoles([$rootRole]);

        Permission::create([
            'name' => 'role.delete',
            'caption' => 'Eliminar Rol',
            'permissions_group' => $permissionsGroupRole,
            'guard_name' => 'api'
        ])->syncRoles([$rootRole]);

        /*
            |--------------------------------------------------------------------------
            | User permissions
            |--------------------------------------------------------------------------
        */
        Permission::create([
            'name' => 'user.list',
            'caption' => 'Listar Usuarios',
            'permissions_group' => $permissionsGroupUser,
            'guard_name' => 'api'
        ])->syncRoles([$rootRole]);

        Permission::create([
            'name' => 'user.create',
            'caption' => 'Crear Usuario',
            'permissions_group' => $permissionsGroupUser,
            'guard_name' => 'api'
        ])->syncRoles([$rootRole]);

        Permission::create([
            'name' => 'user.update',
            'caption' => 'Actualizar Usuario',
            'permissions_group' => $permissionsGroupUser,
            'guard_name' => 'api'
        ])->syncRoles([$rootRole]);
        
        Permission::create([
            'name' => 'user.get',
            'caption' => 'Consultar Usuario',
            'permissions_group' => $permissionsGroupUser,
            'guard_name' => 'api'
        ])->syncRoles([$rootRole]);

        Permission::create([
            'name' => 'user.delete',
            'caption' => 'Eliminar Usuario',
            'permissions_group' => $permissionsGroupUser,
            'guard_name' => 'api'
        ])->syncRoles([$rootRole]);

        Permission::create([
            'name' => 'user.updateProfile',
            'caption' => 'Actualizar perfil',
            'permissions_group' => $permissionsGroupUser,
            'guard_name' => 'api'
        ])->syncRoles([$rootRole]);

        /*
            |--------------------------------------------------------------------------
            | Third permissions
            |--------------------------------------------------------------------------
        */
        Permission::create([
            'name' => 'third.list',
            'caption' => 'Listar Terceros',
            'permissions_group' => $permissionsGroupThird,
            'guard_name' => 'api'
        ])->syncRoles([$rootRole]);

        Permission::create([
            'name' => 'third.createInBatch',
            'caption' => 'Crear Terceros En Lote',
            'permissions_group' => $permissionsGroupThird,
            'guard_name' => 'api'
        ])->syncRoles([$rootRole]);

        Permission::create([
            'name' => 'third.create',
            'caption' => 'Crear Tercero',
            'permissions_group' => $permissionsGroupThird,
            'guard_name' => 'api'
        ])->syncRoles([$rootRole]);

        Permission::create([
            'name' => 'third.update',
            'caption' => 'Actualizar Tercero',
            'permissions_group' => $permissionsGroupThird,
            'guard_name' => 'api'
        ])->syncRoles([$rootRole]);
        
        Permission::create([
            'name' => 'third.get',
            'caption' => 'Consultar Tercero',
            'permissions_group' => $permissionsGroupThird,
            'guard_name' => 'api'
        ])->syncRoles([$rootRole]);

        Permission::create([
            'name' => 'third.delete',
            'caption' => 'Eliminar Tercero',
            'permissions_group' => $permissionsGroupThird,
            'guard_name' => 'api'
        ])->syncRoles([$rootRole]);

        /*
            |--------------------------------------------------------------------------
            | Supports permissions
            |--------------------------------------------------------------------------
        */
        Permission::create([
            'name' => 'support.list',
            'caption' => 'Listar Soportes',
            'permissions_group' => $permissionsGroupSupport,
            'guard_name' => 'api'
        ])->syncRoles([$rootRole]);

        Permission::create([
            'name' => 'support.create',
            'caption' => 'Crear Soporte',
            'permissions_group' => $permissionsGroupSupport,
            'guard_name' => 'api'
        ])->syncRoles([$rootRole]);

        Permission::create([
            'name' => 'support.update',
            'caption' => 'Actualizar Soporte',
            'permissions_group' => $permissionsGroupSupport,
            'guard_name' => 'api'
        ])->syncRoles([$rootRole]);
        
        Permission::create([
            'name' => 'support.get',
            'caption' => 'Consultar Soporte',
            'permissions_group' => $permissionsGroupSupport,
            'guard_name' => 'api'
        ])->syncRoles([$rootRole]);

        Permission::create([
            'name' => 'support.delete',
            'caption' => 'Eliminar Soporte',
            'permissions_group' => $permissionsGroupSupport,
            'guard_name' => 'api'
        ])->syncRoles([$rootRole]);

        /*
            |--------------------------------------------------------------------------
            | Third type permissions
            |--------------------------------------------------------------------------
        */
        Permission::create([
            'name' => 'thirdType.list',
            'caption' => 'Listar Tipos de Tercero',
            'permissions_group' => $permissionsGroupThirdType,
            'guard_name' => 'api'
        ])->syncRoles([$rootRole]);

        Permission::create([
            'name' => 'thirdType.create',
            'caption' => 'Crear Tipos de Tercero',
            'permissions_group' => $permissionsGroupThirdType,
            'guard_name' => 'api'
        ])->syncRoles([$rootRole]);

        Permission::create([
            'name' => 'thirdType.update',
            'caption' => 'Actualizar Tipo de Tercero',
            'permissions_group' => $permissionsGroupThirdType,
            'guard_name' => 'api'
        ])->syncRoles([$rootRole]);
        
        Permission::create([
            'name' => 'thirdType.get',
            'caption' => 'Consultar Tipo de Tercero',
            'permissions_group' => $permissionsGroupThirdType,
            'guard_name' => 'api'
        ])->syncRoles([$rootRole]);

        Permission::create([
            'name' => 'thirdType.delete',
            'caption' => 'Eliminar Tipo de Tercero',
            'permissions_group' => $permissionsGroupThirdType,
            'guard_name' => 'api'
        ])->syncRoles([$rootRole]);
        
        /*
            |--------------------------------------------------------------------------
            | Auditor permissions
            |--------------------------------------------------------------------------
        */
        Permission::create([
            'name' => 'auditor.list',
            'caption' => 'Listar Auditores',
            'permissions_group' => $permissionsGroupAuditor,
            'guard_name' => 'api'
        ])->syncRoles([$rootRole]);

        Permission::create([
            'name' => 'auditor.create',
            'caption' => 'Crear Auditores',
            'permissions_group' => $permissionsGroupAuditor,
            'guard_name' => 'api'
        ])->syncRoles([$rootRole]);

        Permission::create([
            'name' => 'auditor.update',
            'caption' => 'Actualizar Auditores',
            'permissions_group' => $permissionsGroupAuditor,
            'guard_name' => 'api'
        ])->syncRoles([$rootRole]);
        
        Permission::create([
            'name' => 'auditor.get',
            'caption' => 'Consultar Auditores',
            'permissions_group' => $permissionsGroupAuditor,
            'guard_name' => 'api'
        ])->syncRoles([$rootRole]);

        Permission::create([
            'name' => 'auditor.delete',
            'caption' => 'Eliminar Auditores',
            'permissions_group' => $permissionsGroupAuditor,
            'guard_name' => 'api'
        ])->syncRoles([$rootRole]);

        /*
            |--------------------------------------------------------------------------
            | Form permissions
            |--------------------------------------------------------------------------
        */
        Permission::create([
            'name' => 'form.list',
            'caption' => 'Listar Formularios',
            'permissions_group' => $permissionsGroupForm,
            'guard_name' => 'api'
        ])->syncRoles([$rootRole]);

        Permission::create([
            'name' => 'form.create',
            'caption' => 'Crear Formulario',
            'permissions_group' => $permissionsGroupForm,
            'guard_name' => 'api'
        ])->syncRoles([$rootRole]);

        Permission::create([
            'name' => 'form.update',
            'caption' => 'Actualizar Formulario',
            'permissions_group' => $permissionsGroupForm,
            'guard_name' => 'api'
        ])->syncRoles([$rootRole]);
        
        Permission::create([
            'name' => 'form.get',
            'caption' => 'Consultar Formulario',
            'permissions_group' => $permissionsGroupForm,
            'guard_name' => 'api',
            'menu' => 0,
        ])->syncRoles([$rootRole, $thirdRole]);

        Permission::create([
            'name' => 'form.delete',
            'caption' => 'Eliminar Formulario',
            'permissions_group' => $permissionsGroupForm,
            'guard_name' => 'api'
        ])->syncRoles([$rootRole]);

        /*
            |--------------------------------------------------------------------------
            | Third Registration permissions
            |--------------------------------------------------------------------------
        */
        Permission::create([
            'name' => 'thirdRegistration.list',
            'caption' => 'Listar Altas de Tercero',
            'permissions_group' => $permissionsGroupThirdRegistration,
            'guard_name' => 'api'
        ])->syncRoles([$rootRole]);

        Permission::create([
            'name' => 'thirdRegistration.create',
            'caption' => 'Crear Alta de Tercero',
            'permissions_group' => $permissionsGroupThirdRegistration,
            'guard_name' => 'api'
        ])->syncRoles([$rootRole]);

        Permission::create([
            'name' => 'thirdRegistration.update',
            'caption' => 'Actualizar Alta de Tercero',
            'permissions_group' => $permissionsGroupThirdRegistration,
            'guard_name' => 'api'
        ])->syncRoles([$rootRole]);
        
        Permission::create([
            'name' => 'thirdRegistration.get',
            'caption' => 'Consultar Alta de Tercero',
            'permissions_group' => $permissionsGroupThirdRegistration,
            'guard_name' => 'api'
        ])->syncRoles([$rootRole]);

        Permission::create([
            'name' => 'thirdRegistration.delete',
            'caption' => 'Eliminar Alta de Tercero',
            'permissions_group' => $permissionsGroupThirdRegistration,
            'guard_name' => 'api'
        ])->syncRoles([$rootRole]);

        Permission::create([
            'name' => 'thirdRegistration.cancel',
            'caption' => 'Anular Alta de Tercero',
            'permissions_group' => $permissionsGroupThirdRegistration,
            'guard_name' => 'api'
        ])->syncRoles([$rootRole]);

        Permission::create([
            'name' => 'thirdRegistration.sendEmail',
            'caption' => 'Reenviar correo',
            'permissions_group' => $permissionsGroupThirdRegistration,
            'guard_name' => 'api'
        ])->syncRoles([$rootRole]);

        /*
            |--------------------------------------------------------------------------
            | Third Check permissions
            |--------------------------------------------------------------------------
        */
        Permission::create([
            'name' => 'thirdCheck.list',
            'caption' => 'Listar Chequeos de Tercero',
            'permissions_group' => $permissionsGroupThirdCheck,
            'guard_name' => 'api'
        ])->syncRoles([$rootRole]);

        Permission::create([
            'name' => 'thirdCheck.create',
            'caption' => 'Crear Chequeo de Tercero',
            'permissions_group' => $permissionsGroupThirdCheck,
            'guard_name' => 'api'
        ])->syncRoles([$rootRole]);

        Permission::create([
            'name' => 'thirdCheck.update',
            'caption' => 'Actualizar Chequeo de Tercero',
            'permissions_group' => $permissionsGroupThirdCheck,
            'guard_name' => 'api'
        ])->syncRoles([$rootRole]);
        
        Permission::create([
            'name' => 'thirdCheck.get',
            'caption' => 'Consultar Chequeo de Tercero',
            'permissions_group' => $permissionsGroupThirdCheck,
            'guard_name' => 'api'
        ])->syncRoles([$rootRole]);

        Permission::create([
            'name' => 'thirdCheck.delete',
            'caption' => 'Eliminar Chequeo de Tercero',
            'permissions_group' => $permissionsGroupThirdCheck,
            'guard_name' => 'api'
        ])->syncRoles([$rootRole]);

        /*
            |--------------------------------------------------------------------------
            | Dynamic List permissions
            |--------------------------------------------------------------------------
        */
        Permission::create([
            'name' => 'dynamicList.list',
            'caption' => 'Listar listas dinámicas',
            'permissions_group' => $permissionsGroupDynamicList,
            'guard_name' => 'api'
        ])->syncRoles([$rootRole]);

        Permission::create([
            'name' => 'dynamicList.create',
            'caption' => 'Crear lista dinámica',
            'permissions_group' => $permissionsGroupDynamicList,
            'guard_name' => 'api'
        ])->syncRoles([$rootRole]);

        Permission::create([
            'name' => 'dynamicList.update',
            'caption' => 'Actualizar lista dinámica',
            'permissions_group' => $permissionsGroupDynamicList,
            'guard_name' => 'api'
        ])->syncRoles([$rootRole]);
        
        Permission::create([
            'name' => 'dynamicList.get',
            'caption' => 'Consultar lista dinámica',
            'permissions_group' => $permissionsGroupDynamicList,
            'guard_name' => 'api'
        ])->syncRoles([$rootRole]);

        Permission::create([
            'name' => 'dynamicList.delete',
            'caption' => 'Eliminar lista dinámica',
            'permissions_group' => $permissionsGroupDynamicList,
            'guard_name' => 'api'
        ])->syncRoles([$rootRole]);

        /*
            |--------------------------------------------------------------------------
            | Third Data Entry
            |--------------------------------------------------------------------------
        */
        Permission::create([
            'name' => 'thirdDataEntryProcess.list',
            'caption' => 'Listar actualizaciones de datos',
            'permissions_group' => $permissionsGroupsThirdDataEntryProcess,
            'guard_name' => 'api'
        ])->syncRoles([$thirdRole]);

        Permission::create([
            'name' => 'thirdDataEntryProcess.get',
            'caption' => 'Consultar actualización de datos',
            'permissions_group' => $permissionsGroupsThirdDataEntryProcess,
            'guard_name' => 'api'
        ])->syncRoles([$thirdRole]);

        Permission::create([
            'name' => 'thirdDataEntryProcess.update',
            'caption' => 'Ingresar actualización de datos',
            'permissions_group' => $permissionsGroupsThirdDataEntryProcess,
            'guard_name' => 'api'
        ])->syncRoles([$thirdRole]);

        /*
            |--------------------------------------------------------------------------
            | Third Data Audit
            |--------------------------------------------------------------------------
        */
        Permission::create([
            'name' => 'thirdDataAudit.list',
            'caption' => 'Listar auditoria de datos',
            'permissions_group' => $permissionsGroupsThirdDataAudit,
            'guard_name' => 'api'
        ])->syncRoles([$rootRole, $auditorRole]);

        Permission::create([
            'name' => 'thirdDataAudit.get',
            'caption' => 'Consultar auditoria de datos',
            'permissions_group' => $permissionsGroupsThirdDataAudit,
            'guard_name' => 'api'
        ])->syncRoles([$rootRole, $auditorRole]);

        Permission::create([
            'name' => 'thirdDataAudit.review',
            'caption' => 'Revisar auditoria de datos',
            'permissions_group' => $permissionsGroupsThirdDataAudit,
            'guard_name' => 'api'
        ])->syncRoles([$rootRole, $auditorRole]);

        Permission::create([
            'name' => 'thirdDataAudit.download',
            'caption' => 'Descargar soportes de auditoria',
            'permissions_group' => $permissionsGroupsThirdDataAudit,
            'guard_name' => 'api'
        ])->syncRoles([$rootRole, $auditorRole]);
    }
}
