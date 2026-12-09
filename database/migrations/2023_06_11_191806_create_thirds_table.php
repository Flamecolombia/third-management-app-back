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
        Schema::create('thirds', function (Blueprint $table) {
            $table->bigIncrements('id')->unsigned();
            $table->string('nit', 50)->unique('unique_nit')->collation('utf8mb4_unicode_ci');
            $table->string('name', 200)->collation('utf8mb4_unicode_ci');
            $table->unsignedBigInteger('tns_id')->unique()->nullable();
            $table->unsignedBigInteger('user')->unique()->nullable();
            $table->boolean('active')->default(1);
            $table->foreign('user')->references('id')->on('users');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('thirds');
    }
};
