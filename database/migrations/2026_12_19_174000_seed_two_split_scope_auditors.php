<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    public function up(): void
    {
        $now = now();
        $auditorRoleId = DB::table('roles')
            ->where('name', 'Auditor')
            ->where('guard_name', 'api')
            ->value('id');

        $auditor1UserId = $this->upsertAuditorUser(
            documentNumber: '2001001001',
            name: 'Auditor Formularios y Chequeos',
            email: 'auditor.formularios@flamecol.cloud',
            password: 'Auditor1!',
            auditorRoleId: $auditorRoleId,
            now: $now
        );
        $auditor1Id = $this->upsertAuditor(
            userId: $auditor1UserId,
            observation: 'Auditor de prueba encargado de formularios y chequeos',
            now: $now
        );

        $auditor2UserId = $this->upsertAuditorUser(
            documentNumber: '2002002002',
            name: 'Auditor Soportes Documentales',
            email: 'auditor.soportes@flamecol.cloud',
            password: 'Auditor2!',
            auditorRoleId: $auditorRoleId,
            now: $now
        );
        $auditor2Id = $this->upsertAuditor(
            userId: $auditor2UserId,
            observation: 'Auditor de prueba encargado de soportes documentales',
            now: $now
        );

        // Auditor 1: todos los formularios y chequeos activos
        $formIds = DB::table('forms')->where('active', 1)->pluck('id');
        foreach ($formIds as $formId) {
            DB::table('forms_auditors')->insertOrIgnore([
                'form' => $formId,
                'auditor' => $auditor1Id,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        $checkIds = DB::table('third_checks')->where('active', 1)->pluck('id');
        foreach ($checkIds as $checkId) {
            DB::table('third_checks_auditors')->insertOrIgnore([
                'third_check' => $checkId,
                'auditor' => $auditor1Id,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        // Auditor 2: todos los soportes activos
        $supportIds = DB::table('supports')->where('active', 1)->pluck('id');
        foreach ($supportIds as $supportId) {
            DB::table('supports_auditors')->insertOrIgnore([
                'support' => $supportId,
                'auditor' => $auditor2Id,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        $documents = ['2001001001', '2002002002'];
        $userIds = DB::table('users')->whereIn('document_number', $documents)->pluck('id');
        if ($userIds->isEmpty()) {
            return;
        }

        $auditorIds = DB::table('auditors')->whereIn('user', $userIds)->pluck('id');
        if ($auditorIds->isNotEmpty()) {
            DB::table('forms_auditors')->whereIn('auditor', $auditorIds)->delete();
            DB::table('third_checks_auditors')->whereIn('auditor', $auditorIds)->delete();
            DB::table('supports_auditors')->whereIn('auditor', $auditorIds)->delete();
            DB::table('auditors_third_types')->whereIn('auditor', $auditorIds)->delete();
            DB::table('auditors_third_registrations')->whereIn('auditor', $auditorIds)->delete();
            DB::table('auditors')->whereIn('id', $auditorIds)->delete();
        }

        DB::table('model_has_roles')
            ->where('model_type', 'App\\Models\\User')
            ->whereIn('model_id', $userIds)
            ->delete();
        DB::table('users')->whereIn('id', $userIds)->delete();

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    private function upsertAuditorUser(
        string $documentNumber,
        string $name,
        string $email,
        string $password,
        ?int $auditorRoleId,
        $now
    ): int {
        $userId = DB::table('users')->where('document_number', $documentNumber)->value('id');
        if (!$userId) {
            $userId = DB::table('users')->insertGetId([
                'document_number' => $documentNumber,
                'name' => $name,
                'phone' => '3000000000',
                'email' => $email,
                'password' => Hash::make($password),
                'active' => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        if ($auditorRoleId) {
            $hasRole = DB::table('model_has_roles')
                ->where('role_id', $auditorRoleId)
                ->where('model_type', 'App\\Models\\User')
                ->where('model_id', $userId)
                ->exists();
            if (!$hasRole) {
                DB::table('model_has_roles')->insert([
                    'role_id' => $auditorRoleId,
                    'model_type' => 'App\\Models\\User',
                    'model_id' => $userId,
                ]);
            }
        }

        return $userId;
    }

    private function upsertAuditor(int $userId, string $observation, $now): int
    {
        $auditorId = DB::table('auditors')->where('user', $userId)->value('id');
        if (!$auditorId) {
            $auditorId = DB::table('auditors')->insertGetId([
                'user' => $userId,
                'observation' => $observation,
                'active' => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        return $auditorId;
    }
};
