<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->bigIncrements('id')->unsigned();
            $table->string('document_number', 50)->unique('unique_document_number')->collation('utf8mb4_unicode_ci');
            $table->string('name', 200)->collation('utf8mb4_unicode_ci');
            $table->string('phone', 50)->collation('utf8mb4_unicode_ci');
            $table->string('email', 200)->collation('utf8mb4_unicode_ci')->default('');
            $table->string('password', 255)->collation('utf8mb4_unicode_ci');
            $table->boolean('active')->default(1);
            $table->boolean('system')->default(0);
            $table->string('password_code', 100)->nullable()->default('')->collation('utf8mb4_unicode_ci');
            $table->dateTime('password_date')->nullable()->default(null);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('users');
    }
};
