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
        Schema::create('supports_audit_groups', function (Blueprint $table) {
            $table->bigIncrements('id')->unsigned();
            $table->unsignedBigInteger('support');
            $table->unsignedBigInteger('audit_group');
            $table->foreign('support')->references('id')->on('supports');
            $table->foreign('audit_group')->references('id')->on('audit_groups');
            $table->unique(['audit_group', 'support'], 'support_audit_group');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('supports_audit_groups');
    }
};
