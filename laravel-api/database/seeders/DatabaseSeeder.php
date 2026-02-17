<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Usuario administrador
        User::create([
            'name' => 'Administrador',
            'email' => 'admin@example.com',
            'password' => Hash::make('admin123'),
            'role' => 'admin',
        ]);

        // Usuario cazador
        User::create([
            'name' => 'Miguel Cazador',
            'email' => 'cazador@example.com',
            'password' => Hash::make('cazador123'),
            'role' => 'cazador',
        ]);

        // Usuario propietario
        User::create([
            'name' => 'Carlos Propietario',
            'email' => 'propietario@example.com',
            'password' => Hash::make('propietario123'),
            'role' => 'propietario',
        ]);

        // Usuario visitante
        User::create([
            'name' => 'Ana Visitante',
            'email' => 'visitante@example.com',
            'password' => Hash::make('visitante123'),
            'role' => 'visitante',
        ]);
    }
}
