<?php

namespace Database\Seeders;

use App\Models\Parametrization;
use App\Models\User;
use Illuminate\Database\Seeder;

use Illuminate\Support\Facades\Hash;

class ParametrizationSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $rootUser = User::where('document_number', 'root')->value('id');
        Parametrization::create([
            'name' => 'SupportExtensions',
            'type' => 'J',
            'string_value' => null,
            'json_value' => '["pdf", "docx", "xlsx", "csv", "png", "jpg", "txt", "xml"]',
            'observations' => 'Lista de extensiones de archivo soportados por los procesos de terceros',
            'last_user_update' => $rootUser
        ]);
    }
}
