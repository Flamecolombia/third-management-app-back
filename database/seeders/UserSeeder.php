<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        User::create([
            "name" => "Root",
            "document_number" => "root",
            "phone" => "000000",
            "email" => "root",
            "system" => 1,
            "active" => 1,
            "password" => Hash::make('r00t')
        ]);
    }
}
