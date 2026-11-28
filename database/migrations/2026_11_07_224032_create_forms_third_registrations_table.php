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
        Schema::create('forms_third_registrations', function (Blueprint $table) {
            $table->bigIncrements('id')->unsigned();
            $table->unsignedBigInteger('form');
            $table->unsignedBigInteger('third_registration');
            $table->foreign('third_registration')->references('id')->on('third_registrations');
            $table->foreign('form')->references('id')->on('forms');
            $table->unique(['form', 'third_registration'], 'form_third_registration');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('forms_third_registrations');
    }
};
