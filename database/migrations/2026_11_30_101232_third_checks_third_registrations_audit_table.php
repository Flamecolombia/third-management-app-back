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
        Schema::create('third_checks_third_registrations_audit', function (Blueprint $table) {
            $table->bigIncrements('id')->unsigned();
            $table->unsignedBigInteger('third_check');
            $table->unsignedBigInteger('third_registration');
            $table->string('ip', 50);
            $table->unsignedBigInteger('user');
            $table->foreign('third_check', 'third_check_foreign_key')->references('id')->on('third_checks');
            $table->foreign('third_registration', 'third_registration_foreign_key')->references('id')->on('third_registrations');
            $table->foreign('user')->references('id')->on('users');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('third_checks_third_registrations_audit');
    }
};
