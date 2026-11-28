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
        Schema::create('parametrizations', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150)->collation('utf8mb4_unicode_ci');
            $table->string('type', 1)->default('S')->collation('utf8mb4_unicode_ci'); //S - string OR J - JSON
            $table->string('string_value', 150)->nullable()->collation('utf8mb4_unicode_ci');
            $table->json('json_value')->nullable()->default(null);
            $table->text('observations')->collation('utf8mb4_unicode_ci');
            $table->unsignedBigInteger('last_user_update');
            $table->foreign('last_user_update')->references('id')->on('users');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('parametrizations');
    }
};