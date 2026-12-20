<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('roles', 'home_url')) {
            Schema::table('roles', function (Blueprint $table) {
                $table->string('home_url', 150)->nullable()->after('active');
            });
        }

        $defaults = [
            'Tercero' => '/thirdDataEntryProcess',
            'Auditor' => '/thirdDataAudit',
            'Root' => '/thirdRegistration',
        ];

        foreach ($defaults as $roleName => $url) {
            DB::table('roles')
                ->where('name', $roleName)
                ->where(function ($q) {
                    $q->whereNull('home_url')->orWhere('home_url', '');
                })
                ->update(['home_url' => $url]);
        }

        // El grupo de menú 'third' tenía 'user' (no existe en Material Icons).
        DB::table('menu_groups')
            ->where('name', 'third')
            ->whereIn('icon', ['user', '', null])
            ->update(['icon' => 'person']);
    }

    public function down(): void
    {
        if (Schema::hasColumn('roles', 'home_url')) {
            Schema::table('roles', function (Blueprint $table) {
                $table->dropColumn('home_url');
            });
        }
    }
};
