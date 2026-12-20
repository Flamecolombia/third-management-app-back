<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Elimina las relaciones legadas de auditores por alta y por tipo de tercero.
 * El alcance de auditoría ahora se define solo por ítem (forms_auditors,
 * supports_auditors, third_checks_auditors). Estas tablas ya no se usan.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('auditors_third_registrations');
        Schema::dropIfExists('auditors_third_types');
    }

    public function down(): void
    {
        Schema::create('auditors_third_registrations', function (Blueprint $table) {
            $table->bigIncrements('id')->unsigned();
            $table->unsignedBigInteger('auditor');
            $table->unsignedBigInteger('third_registration');
            $table->foreign('auditor')->references('id')->on('auditors');
            $table->boolean('approved')->default(false);
            $table->dateTime('approval_date')->nullable();
            $table->foreign('third_registration')->references('id')->on('third_registrations');
            $table->unique(['auditor', 'third_registration'], 'auditor_third_registration');
            $table->timestamps();
        });

        Schema::create('auditors_third_types', function (Blueprint $table) {
            $table->bigIncrements('id')->unsigned();
            $table->unsignedBigInteger('auditor');
            $table->unsignedBigInteger('third_type');
            $table->foreign('auditor')->references('id')->on('auditors');
            $table->foreign('third_type')->references('id')->on('third_types');
            $table->unique(['auditor', 'third_type'], 'auditor_third_type');
            $table->timestamps();
        });
    }
};
