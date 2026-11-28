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
        Schema::create('supports_third_checks', function (Blueprint $table) {
            $table->bigIncrements('id')->unsigned();
            $table->unsignedBigInteger('support');
            $table->unsignedBigInteger('third_check');
            $table->foreign('support')->references('id')->on('supports');
            $table->foreign('third_check')->references('id')->on('third_checks');
            $table->unique(['support', 'third_check'], 'support_third_check');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('supports_third_checks');
    }
};
