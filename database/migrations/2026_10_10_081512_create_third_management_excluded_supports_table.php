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
        Schema::create('third_management_excluded_supports', function (Blueprint $table) {
            $table->bigIncrements('id')->unsigned();
            $table->unsignedBigInteger('audit_group');
            $table->unsignedBigInteger('user');
            $table->foreign('audit_group')->references('id')->on('audit_groups');
            $table->foreign('user')->references('id')->on('users');
            $table->unique(['audit_group', 'user'], 'third_types_users');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('third_management_excluded_supports');
    }
};
