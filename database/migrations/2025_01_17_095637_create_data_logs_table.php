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
        Schema::create('data_logs', function (Blueprint $table) {
            $table->id(); // ID de la tabla
            $table->foreignId('user_id')->constrained()->onDelete('cascade'); // Relación con el usuario
            $table->string('model_name')->collation('utf8mb4_unicode_ci'); // Nombre del modelo (por ejemplo, 'User', 'Product', etc.)
            $table->string('action')->collation('utf8mb4_unicode_ci'); // Acción realizada: 'create', 'update', 'delete'
            $table->text('message')->collation('utf8mb4_unicode_ci'); // Mensaje descriptivo (puede ser el mensaje de log)
            $table->json('old_data')->nullable(); // Datos anteriores en caso de actualización
            $table->json('new_data')->nullable(); // Datos nuevos después de la actualización
            $table->timestamps(); // Timestamps para saber cuándo fue creado y actualizado el registro
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('data_logs');
    }
};
