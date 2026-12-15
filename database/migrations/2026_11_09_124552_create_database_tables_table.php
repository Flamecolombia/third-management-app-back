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
        Schema::create('database_tables', function (Blueprint $table) {
            $table->bigIncrements('id')->unsigned();
            $table->string('table_name', 50)->collation('utf8mb4_unicode_ci');
            $table->string('connection', 50)->collation('utf8mb4_unicode_ci');
            $table->string('label', 50)->collation('utf8mb4_unicode_ci');
            $table->string('value', 50)->collation('utf8mb4_unicode_ci');
            $table->string('active_column', 50)->nullable()->collation('utf8mb4_unicode_ci');
            $table->json('active_true_value')->nullable()->comment('en el primer lugar del array, debe ir el valor por defecto que toma el campo en caso de que el campo tenga un valor diferente a la condicional real');
            $table->json('active_false_value')->nullable();
            $table->boolean('active');
            $table->timestamps();
        });
    }
    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('database_tables');
    }
};
