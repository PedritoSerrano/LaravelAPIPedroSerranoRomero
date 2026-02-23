<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Finca;
use App\Models\Evento;
use App\Models\Reserva;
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
        $admin = User::create([
            'name' => 'Administrador',
            'email' => 'admin@example.com',
            'password' => Hash::make('admin123'),
            'role' => 'admin',
        ]);

        // Usuario cazador
        $cazador = User::create([
            'name' => 'Miguel Cazador',
            'email' => 'cazador@example.com',
            'password' => Hash::make('cazador123'),
            'role' => 'cazador',
        ]);

        // Usuario propietario
        $propietario = User::create([
            'name' => 'Carlos Propietario',
            'email' => 'propietario@example.com',
            'password' => Hash::make('propietario123'),
            'role' => 'propietario',
        ]);

        // Usuario visitante
        $visitante = User::create([
            'name' => 'Ana Visitante',
            'email' => 'visitante@example.com',
            'password' => Hash::make('visitante123'),
            'role' => 'visitante',
        ]);

        // --- FINCAS ---
        $finca1 = Finca::create([
            'id_propietario' => $propietario->id,
            'nombre' => 'Finca El Robledal',
            'ubicacion' => 'Córdoba, Andalucía',
            'extension' => 250.50,
            'descripcion' => 'Finca de caza mayor con abundante presencia de jabalíes y ciervos.',
            'imagenes' => [],
            'estado' => 'activa',
        ]);

        $finca2 = Finca::create([
            'id_propietario' => $propietario->id,
            'nombre' => 'Dehesa Los Pinos',
            'ubicacion' => 'Extremadura, Cáceres',
            'extension' => 400.00,
            'descripcion' => 'Extensa dehesa con encinas y alcornoques, ideal para caza menor.',
            'imagenes' => [],
            'estado' => 'activa',
        ]);

        $finca3 = Finca::create([
            'id_propietario' => $propietario->id,
            'nombre' => 'Monte Sierra Verde',
            'ubicacion' => 'Toledo, Castilla-La Mancha',
            'extension' => 180.75,
            'descripcion' => 'Monte bajo con perdices y conejos en abundancia.',
            'imagenes' => [],
            'estado' => 'activa',
        ]);

        // --- EVENTOS ---
        $evento1 = Evento::create([
            'id_finca' => $finca1->id,
            'tipo' => 'monteria',
            'titulo' => 'Monteria de jabali - Primavera',
            'descripcion' => 'Jornada de caza mayor de jabali con recechos incluidos.',
            'fecha_inicio' => '2026-03-15',
            'fecha_fin' => '2026-03-15',
            'precio' => 350.00,
            'plazas_max' => 10,
            'estado' => 'activo',
        ]);

        $evento2 = Evento::create([
            'id_finca' => $finca2->id,
            'tipo' => 'ojeo',
            'titulo' => 'Ojeo de perdiz roja',
            'descripcion' => 'Caza menor en batida con perdices rojas.',
            'fecha_inicio' => '2026-04-05',
            'fecha_fin' => '2026-04-05',
            'precio' => 180.00,
            'plazas_max' => 8,
            'estado' => 'activo',
        ]);

        $evento3 = Evento::create([
            'id_finca' => $finca3->id,
            'tipo' => 'rececho',
            'titulo' => 'Rececho de ciervo',
            'descripcion' => 'Rececho individual de ciervo en monte sierra.',
            'fecha_inicio' => '2026-05-10',
            'fecha_fin' => '2026-05-10',
            'precio' => 500.00,
            'plazas_max' => 4,
            'estado' => 'activo',
        ]);

        $evento4 = Evento::create([
            'id_finca' => $finca1->id,
            'tipo' => 'batida',
            'titulo' => 'Batida de conejos',
            'descripcion' => 'Batida de caza menor de conejos con perros.',
            'fecha_inicio' => '2026-06-20',
            'fecha_fin' => '2026-06-20',
            'precio' => 90.00,
            'plazas_max' => 12,
            'estado' => 'activo',
        ]);

        // --- RESERVAS ---
        Reserva::create([
            'id_evento' => $evento1->id,
            'id_usuario' => $cazador->id,
            'fecha_reserva' => '2026-03-01',
            'estado' => 'confirmada',
            'metodo_pago' => 'tarjeta',
        ]);

        Reserva::create([
            'id_evento' => $evento2->id,
            'id_usuario' => $cazador->id,
            'fecha_reserva' => '2026-03-20',
            'estado' => 'pendiente',
            'metodo_pago' => 'transferencia',
        ]);

        Reserva::create([
            'id_evento' => $evento3->id,
            'id_usuario' => $visitante->id,
            'fecha_reserva' => '2026-04-15',
            'estado' => 'confirmada',
            'metodo_pago' => 'efectivo',
        ]);

        Reserva::create([
            'id_evento' => $evento4->id,
            'id_usuario' => $cazador->id,
            'fecha_reserva' => '2026-05-30',
            'estado' => 'pendiente',
            'metodo_pago' => 'tarjeta',
        ]);
    }
}
