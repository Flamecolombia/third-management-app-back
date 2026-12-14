<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{

    public function up(): void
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
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('auditors_third_registrations');
    }
};
