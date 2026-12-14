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
        Schema::create('forms_auditors', function (Blueprint $table) {
            $table->bigIncrements('id')->unsigned();
            $table->unsignedBigInteger('form');
            $table->unsignedBigInteger('auditor');
            $table->foreign('form')->references('id')->on('forms');
            $table->foreign('auditor')->references('id')->on('auditors');
            $table->unique(['form', 'auditor'], 'form_auditor');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('forms_auditors');
    }
};
