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
        Schema::create('database_tables', function (Blueprint $table) {
            $table->bigIncrements('id')->unsigned();
            $table->string('table_name', 50)->collation('utf8mb4_unicode_ci');
            $table->string('connection', 50)->collation('utf8mb4_unicode_ci');
            $table->string('label', 50)->collation('utf8mb4_unicode_ci');
            $table->string('value', 50)->collation('utf8mb4_unicode_ci');
            $table->string('active_column', 50)->nullable()->collation('utf8mb4_unicode_ci');
            $table->string('active_type', 10)->nullable()->collation('utf8mb4_unicode_ci');
            $table->string('active_true_value', 10)->nullable()->collation('utf8mb4_unicode_ci');
            $table->string('active_false_value', 10)->nullable()->collation('utf8mb4_unicode_ci');
            $table->boolean('active');
            $table->timestamps();
        });
    }
    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('database_tables');
    }
};
