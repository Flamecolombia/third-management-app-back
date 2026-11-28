<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * VALUES FOR STATUS:
     * R - REGISTRATED (REGISTRADO), I - INITIATED (INICIADO / SE ENVIÓ AL TERCERO),
     * PA - PENDING AUDIT (AUDITORIA PENDIENTE), O - OBSERVED (OBSERVADO),
     * A - APPROVED (APROBADO), C - CANCELED (CANCELADO)
     */
    public function up(): void
    {
        Schema::create('third_registrations', function (Blueprint $table) {
            $table->bigIncrements('id')->unsigned();
            $table->string('nit', 150)->collation('utf8mb4_unicode_ci');
            $table->string('email', 200)->collation('utf8mb4_unicode_ci');
            $table->string('status', 5)->default('R')->collation('utf8mb4_unicode_ci');
            $table->uuid('code')->unique();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('third_registrations');
    }
};
