<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('third_checks_third_registrations_checkeds', function (Blueprint $table) {
            $table->bigIncrements('id')->unsigned();
            $table->unsignedBigInteger('third_check');
            $table->unsignedBigInteger('third_registration');
            $table->foreign('third_check', 'third_checks_foreign_fk')->references('id')->on('third_checks');
            $table->foreign('third_registration', 'third_registrations_fk')->references('id')->on('third_registrations');
            $table->unique(['third_check', 'third_registration'], 'third_check_third_registration');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('third_checks_third_registrations_checkeds');
    }
};
