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
        Schema::create('third_types_third_registrations', function (Blueprint $table) {
            $table->bigIncrements('id')->unsigned();
            $table->unsignedBigInteger('third_type');
            $table->unsignedBigInteger('third_registration');
            $table->foreign('third_type')->references('id')->on('third_types');
            $table->foreign('third_registration')->references('id')->on('third_registrations');
            $table->unique(['third_type', 'third_registration'], 'third_type_third_registration');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('third_types_third_registrations');
    }
};
