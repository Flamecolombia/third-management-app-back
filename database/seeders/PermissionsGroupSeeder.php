<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\PermissionsGroup;
use App\Models\MenuGroup;

class PermissionsGroupSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        //menu groups
        $menuGroupConfigurations = MenuGroup::where('name', 'configuration')->value('id');
        $menuGroupAdministration = MenuGroup::where('name', 'administration')->value('id');
        $menuGroupThird = MenuGroup::where('name', 'third')->value('id');
        
        /*
            |--------------------------------------------------------------------------
            | Groups menu
            |--------------------------------------------------------------------------
        */
        PermissionsGroup::create([
            'name' => 'role',
            'route_name' => 'role',
            'route_path' => '/role',
            'caption' => 'Roles',
            'menu_group' => $menuGroupConfigurations,
            'menu' => 1,
        ]);

        PermissionsGroup::create([
            'name' => 'user',
            'route_name' => 'user',
            'route_path' => '/user',
            'caption' => 'Usuarios',
            'menu_group' => $menuGroupConfigurations,
            'menu' => 1,
        ]);

        PermissionsGroup::create([
            'name' => 'third',
            'route_name' => 'third',
            'route_path' => '/third',
            'caption' => 'Terceros',
            'menu_group' => $menuGroupAdministration,
            'menu' => 1,
        ]);

        PermissionsGroup::create([
            'name' => 'support',
            'route_name' => 'support',
            'route_path' => '/support',
            'caption' => 'Soportes',
            'menu_group' => $menuGroupConfigurations,
            'menu' => 1,
        ]);

        PermissionsGroup::create([
            'name' => 'thirdType',
            'route_name' => 'thirdType',
            'route_path' => '/thirdType',
            'caption' => 'Tipos de Tercero',
            'menu_group' => $menuGroupConfigurations,
            'menu' => 1,
        ]);

        PermissionsGroup::create([
            'name' => 'auditor',
            'route_name' => 'auditor',
            'route_path' => '/auditor',
            'caption' => 'Auditor',
            'menu_group' => $menuGroupConfigurations,
            'menu' => 1,
        ]);

        PermissionsGroup::create([
            'name' => 'form',
            'route_name' => 'form',
            'route_path' => '/form',
            'caption' => 'Formulario',
            'menu_group' => $menuGroupConfigurations,
            'menu' => 1,
        ]);

        PermissionsGroup::create([
            'name' => 'thirdRegistration',
            'route_name' => 'thirdRegistration',
            'route_path' => '/thirdRegistration',
            'caption' => 'Alta de Tercero',
            'menu_group' => $menuGroupAdministration,
            'menu' => 1,
        ]);

        PermissionsGroup::create([
            'name' => 'thirdCheck',
            'route_name' => 'thirdCheck',
            'route_path' => '/thirdCheck',
            'caption' => 'Chequeo de Tercero',
            'menu_group' => $menuGroupConfigurations,
            'menu' => 1,
        ]);

        PermissionsGroup::create([
            'name' => 'dynamicList',
            'route_name' => 'dynamicList',
            'route_path' => '/dynamicList',
            'caption' => 'Listas Dinámicas',
            'menu_group' => $menuGroupConfigurations,
            'menu' => 1,
        ]);

        PermissionsGroup::create([
            'name' => 'thirdDataEntryProcess',
            'route_name' => 'thirdDataEntryProcess',
            'route_path' => '/thirdDataEntryProcess',
            'caption' => 'Ingreso de datos de Tercero',
            'menu_group' => $menuGroupThird,
            'menu' => 1,
        ]);

        PermissionsGroup::create([
            'name' => 'thirdDataAudit',
            'route_name' => 'thirdDataAudit',
            'route_path' => '/thirdDataAudit',
            'caption' => 'Auditoria de Datos',
            'menu_group' => $menuGroupAdministration,
            'menu' => 1,
        ]);

        /*
            |--------------------------------------------------------------------------
            | Orden del menú (mismo orden que el flujo de uso)
            |--------------------------------------------------------------------------
        */
        $positions = [
            // Configuración (en orden de parametrización)
            'support' => 1,
            'form' => 2,
            'thirdCheck' => 3,
            'dynamicList' => 4,
            'thirdType' => 5,
            'role' => 6,
            'user' => 7,
            'auditor' => 8,

            // Administración (en orden operativo)
            'thirdRegistration' => 1,
            'thirdDataAudit' => 2,
            'third' => 3,

            // Tercero
            'thirdDataEntryProcess' => 1,
        ];

        foreach ($positions as $name => $position) {
            PermissionsGroup::where('name', $name)->update(['position' => $position]);
        }
    }
}
