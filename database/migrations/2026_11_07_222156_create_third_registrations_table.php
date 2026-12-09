<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * VALUES FOR STATUS:
     * I - INITIATED,
     * PA - PENDING AUDIT (AUDITORIA PENDIENTE), O - OBSERVED (OBSERVADO),
     * A - APPROVED (APROBADO), C - CANCELED (CANCELADO)
     */
    public function up(): void
    {
        Schema::create('third_registrations', function (Blueprint $table) {
            $table->bigIncrements('id')->unsigned();
            $table->string('nit', 150)->collation('utf8mb4_unicode_ci');
            $table->string('email', 200)->collation('utf8mb4_unicode_ci');
            $table->string('status', 5)->default('I')->collation('utf8mb4_unicode_ci');
            $table->unsignedBigInteger('third');
            $table->unsignedBigInteger('user');
            $table->uuid('code')->unique();
            $table->foreign('third')->references('id')->on('thirds');
            $table->foreign('user')->references('id')->on('users');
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
