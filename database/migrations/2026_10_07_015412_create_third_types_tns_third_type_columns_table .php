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
        Schema::create('third_types_tns_third_type_columns', function (Blueprint $table) {
            $table->bigIncrements('id')->unsigned();
            $table->unsignedBigInteger('third_type');
            $table->unsignedBigInteger('tns_third_type_column');
            $table->foreign('third_type')->references('id')->on('third_types');
            $table->foreign('tns_third_type_column')->references('id')->on('tns_third_type_columns');
            $table->unique(['third_type', 'tns_third_type_column'], 'third_type_colums_unique');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('third_types_tns_third_type_columns');
    }
};
