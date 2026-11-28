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
        Schema::create('supports_third_types', function (Blueprint $table) {
            $table->bigIncrements('id')->unsigned();
            $table->unsignedBigInteger('third_type');
            $table->unsignedBigInteger('support');
            $table->foreign('third_type')->references('id')->on('third_types');
            $table->foreign('support')->references('id')->on('supports');
            $table->unique(['third_type', 'support'], 'third_type_support');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('supports_third_types');
    }
};
