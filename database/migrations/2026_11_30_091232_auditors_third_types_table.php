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
        Schema::create('auditors_third_types', function (Blueprint $table) {
            $table->bigIncrements('id')->unsigned();
            $table->unsignedBigInteger('auditor');
            $table->unsignedBigInteger('third_type');
            $table->foreign('auditor')->references('id')->on('auditors');
            $table->foreign('third_type')->references('id')->on('third_types');
            $table->unique(['auditor', 'third_type'], 'auditor_third_type');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('auditors_third_types');
    }
};
