<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * 
     */
    public function up(): void
    {
        Schema::create('supports', function (Blueprint $table) {
            $table->bigIncrements('id')->unsigned();
            $table->string('code', 20)->collation('utf8mb4_unicode_ci')->unique();
            $table->string('name', 200)->collation('utf8mb4_unicode_ci')->unique();
            $table->json('allowed_extensions');
            $table->integer('max_size');
            $table->boolean('has_issue_date')->default(0);
            $table->boolean('has_expiration_date')->default(0);
            $table->string('template', 200)->default('');
            $table->text('observation')->nullable()->collation('utf8mb4_unicode_ci')->default(null);
            $table->boolean('active')->default(1);
            $table->timestamps();
        });

        DB::statement("
            ALTER TABLE supports
            ADD CONSTRAINT chk_allowed_extensions_array
            CHECK (
                JSON_TYPE(allowed_extensions) = 'ARRAY'
            )
        ");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('supports');
    }
};
