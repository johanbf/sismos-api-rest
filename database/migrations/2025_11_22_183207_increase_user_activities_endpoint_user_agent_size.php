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
        Schema::table('user_activities', function (Blueprint $table) {
            // Aumentar el tamaño del campo endpoint de 255 a 1000 caracteres
            $table->string('endpoint', 1000)->nullable()->change();
            // El campo user_agent ya tiene 500, pero lo mantenemos por seguridad
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('user_activities', function (Blueprint $table) {
            // Revertir el tamaño del campo endpoint a 255
            $table->string('endpoint', 255)->nullable()->change();
        });
    }
};
