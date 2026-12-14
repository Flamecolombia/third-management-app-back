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
        Schema::create('forms', function (Blueprint $table) {
            $table->bigIncrements('id')->unsigned();
            $table->string('name', 150)->collation('utf8mb4_unicode_ci');
            $table->string('version', 10)->collation('utf8mb4_unicode_ci');
            $table->json('structure');
            $table->integer('order');
            $table->boolean('active')->default(1);
            $table->unique(['name', 'version'], 'name_version');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('forms');
    }
};
