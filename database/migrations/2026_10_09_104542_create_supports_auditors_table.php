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
        Schema::create('supports_auditors', function (Blueprint $table) {
            $table->bigIncrements('id')->unsigned();
            $table->unsignedBigInteger('support');
            $table->unsignedBigInteger('auditor');
            $table->foreign('support')->references('id')->on('supports');
            $table->foreign('auditor')->references('id')->on('auditors');
            $table->unique(['support', 'auditor'], 'support_auditor');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('supports_auditors');
    }
};
