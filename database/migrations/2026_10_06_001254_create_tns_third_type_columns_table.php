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
        Schema::create('tns_third_type_columns', function (Blueprint $table) {
            $table->bigIncrements('id')->unsigned();
            $table->string('name', 40)->collation('utf8mb4_unicode_ci')->unique();
            $table->string('column', 50)->collation('utf8mb4_unicode_ci')->unique();
            $table->boolean('active')->default(1);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tns_third_type_columns');
    }
};
