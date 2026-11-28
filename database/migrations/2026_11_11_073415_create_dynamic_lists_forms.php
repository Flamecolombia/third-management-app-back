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
        Schema::create('dynamic_lists_forms', function (Blueprint $table) {
            $table->bigIncrements('id')->unsigned();
            $table->unsignedBigInteger('dynamic_list');
            $table->unsignedBigInteger('form');
            $table->string('element', 100)->collation('utf8mb4_unicode_ci');
            $table->foreign('form')->references('id')->on('forms')->onDelete('cascade');
            $table->foreign('dynamic_list')->references('id')->on('dynamic_lists');
            $table->timestamps();
        });
    }
    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('dynamic_lists_forms');
    }
};
