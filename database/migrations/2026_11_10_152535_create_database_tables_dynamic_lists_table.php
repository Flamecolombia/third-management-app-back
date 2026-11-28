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
        Schema::create('database_tables_dynamic_lists', function (Blueprint $table) {
            $table->bigIncrements('id')->unsigned();
            $table->unsignedBigInteger('database_table');
            $table->unsignedBigInteger('dynamic_list');
            $table->string('column', 20)->collation('utf8mb4_unicode_ci')   ;
            $table->foreign('database_table')->references('id')->on('database_tables');
            $table->foreign('dynamic_list')->references('id')->on('dynamic_lists');
            $table->unique(['database_table', 'dynamic_list'], 'database_table_dynamic_list');
            $table->timestamps();
        });
    }
    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('database_tables_dynamic_lists');
    }
};
