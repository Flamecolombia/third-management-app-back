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
        Schema::create('filters_forms', function (Blueprint $table) {
            $table->bigIncrements('id')->unsigned();
            $table->unsignedBigInteger('dynamic_list_form');
            $table->unsignedBigInteger('filter');
            $table->string('element', 100)->collation('utf8mb4_unicode_ci');
            $table->foreign('dynamic_list_form')->references('id')->on('dynamic_lists_forms')->onDelete('cascade');
            $table->foreign('filter')->references('id')->on('database_tables_dynamic_lists');
            $table->timestamps();
        });
    }
    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('filters_forms');
    }
};
