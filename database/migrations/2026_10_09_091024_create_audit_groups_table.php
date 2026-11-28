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
        Schema::create('audit_groups', function (Blueprint $table) {
            $table->bigIncrements('id')->unsigned();
            $table->string('name', 100)->collation('utf8mb4_unicode_ci')->unique();
            $table->string('criterion', 2)->collation('utf8mb4_unicode_ci'); // T-todos, AL - al menos x cantidad
            $table->unsignedInteger('at_least')->nullable()->default(null);
            $table->longText('observation')->default('');
             $table->boolean('active')->default(1);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('audit_groups');
    }
};
