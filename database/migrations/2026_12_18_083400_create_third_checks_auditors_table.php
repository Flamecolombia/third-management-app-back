<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('third_checks_auditors', function (Blueprint $table) {
            $table->bigIncrements('id')->unsigned();
            $table->unsignedBigInteger('third_check');
            $table->unsignedBigInteger('auditor');
            $table->foreign('third_check')->references('id')->on('third_checks');
            $table->foreign('auditor')->references('id')->on('auditors');
            $table->unique(['third_check', 'auditor'], 'third_check_auditor');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('third_checks_auditors');
    }
};
