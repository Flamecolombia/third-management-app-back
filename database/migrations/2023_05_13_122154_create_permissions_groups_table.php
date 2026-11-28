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
        Schema::create('permissions_groups', function (Blueprint $table) {
            $table->bigIncrements('id')->unsigned();
            $table->string('name', 150)->collation('utf8mb4_unicode_ci');
            $table->string('route_name', 150)->collation('utf8mb4_unicode_ci');
            $table->string('route_path', 150)->collation('utf8mb4_unicode_ci');
            $table->string('caption', 150)->collation('utf8mb4_unicode_ci');
            $table->unsignedBigInteger('menu_group')->nullable()->default(1);
            $table->foreign('menu_group')->references('id')->on('menu_groups');
            $table->boolean('menu')->default(1);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('permissions_groups');
    }
};
