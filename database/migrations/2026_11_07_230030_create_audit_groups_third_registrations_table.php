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
        Schema::create('audit_groups_third_registrations', function (Blueprint $table) {
            $table->bigIncrements('id')->unsigned();
            $table->unsignedBigInteger('audit_group');
            $table->unsignedBigInteger('third_registration');
            $table->foreign('audit_group')->references('id')->on('audit_groups');
            $table->foreign('third_registration')->references('id')->on('third_registrations');
            $table->unique(['audit_group', 'third_registration'], 'audit_group_third_registration');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('audit_groups_third_registrations');
    }
};
