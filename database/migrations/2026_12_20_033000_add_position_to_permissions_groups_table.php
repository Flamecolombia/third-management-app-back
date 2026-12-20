<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('permissions_groups', 'position')) {
            Schema::table('permissions_groups', function (Blueprint $table) {
                $table->unsignedInteger('position')->default(99)->after('menu');
            });
        }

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
            DB::table('permissions_groups')
                ->where('name', $name)
                ->update(['position' => $position]);
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('permissions_groups', 'position')) {
            Schema::table('permissions_groups', function (Blueprint $table) {
                $table->dropColumn('position');
            });
        }
    }
};
