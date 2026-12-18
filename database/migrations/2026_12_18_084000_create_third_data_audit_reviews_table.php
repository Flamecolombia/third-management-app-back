<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('third_data_audit_reviews', function (Blueprint $table) {
            $table->bigIncrements('id')->unsigned();
            $table->unsignedBigInteger('third_registration');
            $table->string('item_type', 20);
            $table->unsignedBigInteger('item_id');
            $table->unsignedBigInteger('user');
            $table->string('decision', 2);
            $table->text('observation')->nullable();
            $table->foreign('third_registration')->references('id')->on('third_registrations');
            $table->foreign('user')->references('id')->on('users');
            $table->index(['third_registration', 'item_type', 'item_id'], 'audit_review_item');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('third_data_audit_reviews');
    }
};
