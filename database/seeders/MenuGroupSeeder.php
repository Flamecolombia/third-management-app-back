<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\MenuGroup;

class MenuGroupSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        
        /*
            |--------------------------------------------------------------------------
            | Groups menu
            |--------------------------------------------------------------------------
        */
        MenuGroup::create([
            'name' => 'configuration',
            'icon' => 'settings',
            'caption' => 'Configuración',
            'position' => '1',
        ]);

        MenuGroup::create([
            'name' => 'administration',
            'icon' => 'work',
            'caption' => 'Administración',
            'position' => '2',
        ]);

        MenuGroup::create([
            'name' => 'third',
            'icon' => 'person',
            'caption' => 'Tercero',
            'position' => '3',
        ]);
    }
}
