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
        Schema::create('forms_third_checks', function (Blueprint $table) {
            $table->bigIncrements('id')->unsigned();
            $table->unsignedBigInteger('form');
            $table->unsignedBigInteger('third_check');
            $table->foreign('form')->references('id')->on('forms');
            $table->foreign('third_check')->references('id')->on('third_checks');
            $table->unique(['form', 'third_check'], 'form_third_check');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('forms_third_checks');
    }
};
