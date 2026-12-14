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
        Schema::create('database_table_columns', function (Blueprint $table) {
            $table->bigIncrements('id')->unsigned();
            $table->string('column_name', 50)->collation('utf8mb4_unicode_ci');
            $table->string('table_name', 50)->collation('utf8mb4_unicode_ci');
            $table->string('third_key', 50)->collation('utf8mb4_unicode_ci');
            $table->string('connection', 50)->collation('utf8mb4_unicode_ci');
            $table->integer('insert_order');
            $table->string('default_on_null', 10)->collation('utf8mb4_unicode_ci');
            $table->boolean('active');
            $table->timestamps();
        });
    }
    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('database_table_columns');
    }
};
