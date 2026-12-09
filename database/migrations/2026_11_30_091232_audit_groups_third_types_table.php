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
        Schema::create('audit_groups_third_types', function (Blueprint $table) {
            $table->bigIncrements('id')->unsigned();
            $table->unsignedBigInteger('third_type');
            $table->unsignedBigInteger('audit_group');
            $table->foreign('third_type')->references('id')->on('third_types');
            $table->foreign('audit_group')->references('id')->on('audit_groups');
            $table->unique(['third_type', 'audit_group'], 'third_type_audit_group');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('audit_groups_third_types');
    }
};
