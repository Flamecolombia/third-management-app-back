<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * 
     */
    public function up(): void
    {
        Schema::create('third_checks', function (Blueprint $table) {
            $table->bigIncrements('id')->unsigned();
            $table->string('name', 150)->collation('utf8mb4_unicode_ci');
            $table->string('version', 10)->collation('utf8mb4_unicode_ci');
            $table->string('caption', 200)->collation('utf8mb4_unicode_ci');
            $table->string('document', 200)->default('');
            $table->boolean('required')->default(1);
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
        Schema::dropIfExists('third_checks');
    }
};
