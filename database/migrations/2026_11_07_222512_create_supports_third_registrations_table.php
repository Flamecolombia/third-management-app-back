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
        Schema::create('supports_third_registrations', function (Blueprint $table) {
            $table->bigIncrements('id')->unsigned();
            $table->unsignedBigInteger('support');
            $table->unsignedBigInteger('third_registration');
            $table->foreign('support')->references('id')->on('supports');
            $table->foreign('third_registration')->references('id')->on('third_registrations');
            $table->unique(['support', 'third_registration'], 'support_third_registration');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('supports_third_registrations');
    }
};
