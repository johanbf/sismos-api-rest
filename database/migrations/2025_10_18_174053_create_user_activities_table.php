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
        Schema::create('user_activities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->string('ip_address', 45)->nullable(); // IPv4 o IPv6
            $table->string('activity_type', 50); // 'earthquake_query', 'department_query', etc.
            $table->json('activity_data')->nullable(); // Datos del sismo consultado
            $table->string('endpoint', 255)->nullable(); // Endpoint consultado
            $table->string('user_agent', 500)->nullable(); // User agent del cliente
            $table->string('method', 10)->nullable(); // GET, POST, etc.
            $table->json('request_params')->nullable(); // Parámetros de la consulta
            $table->timestamp('activity_date')->useCurrent(); // Fecha y hora de la actividad
            $table->timestamps();
            
            // Índices para optimizar consultas
            $table->index(['user_id', 'activity_date']);
            $table->index(['activity_type', 'activity_date']);
            $table->index('ip_address');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('user_activities');
    }
};
