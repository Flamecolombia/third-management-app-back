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
        Schema::create('forms_database_table_columns', function (Blueprint $table) {
            $table->bigIncrements('id')->unsigned();
            $table->unsignedBigInteger('form');
            $table->unsignedBigInteger('database_table_column');
            $table->string('element', 200)->collation('utf8mb4_unicode_ci');
            $table->foreign('form')->references('id')->on('forms');
            $table->foreign('database_table_column')->references('id')->on('database_table_columns');
            $table->unique(['form', 'database_table_column'], 'form_database_table_column');
            $table->timestamps();
        });
    }
    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('forms_database_table_columns');
    }
};
