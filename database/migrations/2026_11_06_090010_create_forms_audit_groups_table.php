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
        Schema::create('forms_audit_groups', function (Blueprint $table) {
            $table->bigIncrements('id')->unsigned();
            $table->unsignedBigInteger('form');
            $table->unsignedBigInteger('audit_group');
            $table->foreign('form')->references('id')->on('forms');
            $table->foreign('audit_group')->references('id')->on('audit_groups');            
            $table->unique(['form', 'audit_group'], 'form_audit_group');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('forms_audit_groups');
    }
};
