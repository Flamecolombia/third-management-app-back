<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Legacy table still referenced by third_management FKs.
     */
    public function up(): void
    {
        Schema::create('audit_groups', function (Blueprint $table) {
            $table->bigIncrements('id')->unsigned();
            $table->string('name', 150)->nullable()->collation('utf8mb4_unicode_ci');
            $table->text('observation')->nullable()->collation('utf8mb4_unicode_ci');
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
