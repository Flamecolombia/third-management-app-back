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
        Schema::create('forms_third_types', function (Blueprint $table) {
            $table->bigIncrements('id')->unsigned();
            $table->unsignedBigInteger('third_type');
            $table->unsignedBigInteger('form');
            $table->foreign('third_type')->references('id')->on('third_types');
            $table->foreign('form')->references('id')->on('forms');
            $table->unique(['third_type', 'form'], 'third_type_form');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('forms_third_types');
    }
};
