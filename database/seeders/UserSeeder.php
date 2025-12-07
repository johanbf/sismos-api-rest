<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Crear usuario administrador por defecto
        User::create([
            'name' => 'Administrador',
            'email' => 'admin@sismos.com',
            'password' => Hash::make('admin123'),
            'email_verified_at' => now(),
        ]);

        // Crear usuario de prueba
        User::create([
            'name' => 'Usuario Prueba',
            'email' => 'usuario@prueba.com',
            'password' => Hash::make('password123'),
            'email_verified_at' => now(),
        ]);

        // Crear algunos usuarios adicionales para pruebas
        User::create([
            'name' => 'María García',
            'email' => 'maria@ejemplo.com',
            'password' => Hash::make('password123'),
        ]);

        User::create([
            'name' => 'Carlos López',
            'email' => 'carlos@ejemplo.com',
            'password' => Hash::make('password123'),
        ]);
    }
}