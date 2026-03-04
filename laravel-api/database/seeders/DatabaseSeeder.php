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
            'name'     => 'Administrador',
            'email'    => 'admin@example.com',
            'password' => Hash::make('admin123'),
            'role'     => 'admin',
            'telefono' => '600000001',
        ]);

        // Usuario cazador
        $cazador = User::create([
            'name'     => 'Miguel Cazador',
            'email'    => 'cazador@example.com',
            'password' => Hash::make('cazador123'),
            'role'     => 'cazador',
            'telefono' => '611111111',
        ]);

        // Usuario propietario
        $propietario = User::create([
            'name'     => 'Carlos Propietario',
            'email'    => 'propietario@example.com',
            'password' => Hash::make('propietario123'),
            'role'     => 'propietario',
            'telefono' => '622222222',
        ]);

        // Usuario visitante
        $visitante = User::create([
            'name'     => 'Ana Visitante',
            'email'    => 'visitante@example.com',
            'password' => Hash::make('visitante123'),
            'role'     => 'visitante',
            'telefono' => '633333333',
        ]);

        // Usuarios adicionales cazadores
        $cazador2 = User::create([
            'name' => 'Javier Morales',
            'email' => 'javier.morales@example.com',
            'password' => Hash::make('password123'),
            'role' => 'cazador',
            'telefono' => '612345678',
        ]);

        $cazador3 = User::create([
            'name' => 'Rubén Sánchez',
            'email' => 'ruben.sanchez@example.com',
            'password' => Hash::make('password123'),
            'role' => 'cazador',
            'telefono' => '623456789',
        ]);

        $cazador4 = User::create([
            'name' => 'Fernando López',
            'email' => 'fernando.lopez@example.com',
            'password' => Hash::make('password123'),
            'role' => 'cazador',
            'telefono' => '634567890',
        ]);

        // Usuarios adicionales visitantes
        $visitante2 = User::create([
            'name' => 'Laura Gómez',
            'email' => 'laura.gomez@example.com',
            'password' => Hash::make('password123'),
            'role' => 'visitante',
            'telefono' => '645678901',
        ]);

        $visitante3 = User::create([
            'name' => 'Diego Fernández',
            'email' => 'diego.fernandez@example.com',
            'password' => Hash::make('password123'),
            'role' => 'visitante',
            'telefono' => '656789012',
        ]);

        // --- FINCAS ---
        $finca1 = Finca::create([
            'id_propietario' => $propietario->id,
            'nombre' => 'Finca El Robledal',
            'ubicacion' => 'Córdoba, Andalucía',
            'extension' => 250.50,
            'descripcion' => 'Finca de caza mayor con abundante presencia de jabalíes y ciervos.',
            'precio_base' => 350.00,
            'imagenes' => [],
            'especies'  => ['Ciervo', 'Jabalí', 'Corzo'],
            'servicios' => ['Alojamiento', 'Guía de caza', 'Comidas incluidas'],
            'normas'    => "Licencia de caza obligatoria\nProhibido cazar en zonas señalizadas\nMáximo 10 cazadores por jornada",
            'estado' => 'activo',
        ]);

        $finca2 = Finca::create([
            'id_propietario' => $propietario->id,
            'nombre' => 'Dehesa Los Pinos',
            'ubicacion' => 'Extremadura, Cáceres',
            'extension' => 400.00,
            'descripcion' => 'Extensa dehesa con encinas y alcornoques, ideal para caza menor.',
            'precio_base' => 180.00,
            'imagenes' => [],
            'especies'  => ['Perdiz', 'Conejo', 'Liebre', 'Codorniz'],
            'servicios' => ['Guía de caza', 'Perros de caza', 'Transporte'],
            'normas'    => "Caza menor únicamente\nRespetar los acotados señalizados\nMáximo 8 cazadores",
            'estado' => 'activo',
        ]);

        $finca3 = Finca::create([
            'id_propietario' => $propietario->id,
            'nombre' => 'Monte Sierra Verde',
            'ubicacion' => 'Toledo, Castilla-La Mancha',
            'extension' => 180.75,
            'descripcion' => 'Monte bajo con perdices y conejos en abundancia.',
            'precio_base' => 120.00,
            'imagenes' => [],
            'especies'  => ['Perdiz', 'Conejo', 'Liebre'],
            'servicios' => ['Guía de caza', 'Perros de caza'],
            'normas'    => "Licencia de caza menor obligatoria\nNo usar rehala sin autorización",
            'estado' => 'activo',
        ]);

        $finca4 = Finca::create([
            'id_propietario' => $propietario->id,
            'nombre' => 'Cortijo La Encina',
            'ubicacion' => 'Sevilla, Andalucía',
            'extension' => 320.00,
            'descripcion' => 'Cortijo tradicional rodeado de encinas centenarias, ideal para montería de ciervo y gamo.',
            'precio_base' => 420.00,
            'imagenes' => [],
            'especies'  => ['Ciervo', 'Gamo', 'Corzo', 'Jabalí'],
            'servicios' => ['Alojamiento', 'Guía de caza', 'Comidas incluidas', 'Procesado de piezas'],
            'normas'    => "Se requiere licencia nacional\nProhibido disparar desde vehículos\nRespetar todos los acotados\nMáximo 12 cazadores",
            'estado' => 'activo',
        ]);

        $finca5 = Finca::create([
            'id_propietario' => $propietario->id,
            'nombre' => 'Reserva Valdepeñas',
            'ubicacion' => 'Ciudad Real, Castilla-La Mancha',
            'extension' => 550.00,
            'descripcion' => 'Gran reserva de caza con amplia variedad de especies: jabalí, ciervo, corzo y perdiz.',
            'precio_base' => 650.00,
            'imagenes' => [],
            'especies'  => ['Ciervo', 'Jabalí', 'Corzo', 'Perdiz'],
            'servicios' => ['Alojamiento', 'Transporte', 'Guía de caza', 'Comidas incluidas', 'Procesado de piezas'],
            'normas'    => "Licencia nacional obligatoria\nExperiencia de caza mayor requerida\nEquipamiento propio obligatorio\nProhibido cazar sin guía",
            'estado' => 'activo',
        ]);

        $finca6 = Finca::create([
            'id_propietario' => $propietario->id,
            'nombre' => 'Finca Ribera del Tajo',
            'ubicacion' => 'Guadalajara, Castilla-La Mancha',
            'extension' => 210.30,
            'descripcion' => 'Finca junto al río Tajo, perfecta para caza de pato y caza menor en ribera.',
            'precio_base' => 210.00,
            'imagenes' => [],
            'especies'  => ['Pato', 'Perdiz', 'Conejo', 'Ánade Real'],
            'servicios' => ['Guía de caza', 'Perros de caza', 'Transporte'],
            'normas'    => "Caza en ribera únicamente\nProhibido el uso de munición de plomo en zonas húmedas\nMáximo 6 cazadores",
            'estado' => 'activo',
        ]);

        $finca7 = Finca::create([
            'id_propietario' => $propietario->id,
            'nombre' => 'Hacienda Sierra Morena',
            'ubicacion' => 'Jaén, Andalucía',
            'extension' => 680.00,
            'descripcion' => 'Hacienda en plena Sierra Morena con abundante población de jabalí y ciervo ibérico.',
            'precio_base' => 780.00,
            'imagenes' => [],
            'especies'  => ['Ciervo', 'Jabalí', 'Corzo', 'Muflón'],
            'servicios' => ['Alojamiento', 'Guía de caza', 'Comidas incluidas', 'Procesado de piezas', 'Fotografía'],
            'normas'    => "Licencia de caza mayor obligatoria\nSolo rececho individual o en parejas\nReserva mínima de 2 días\nProhibido cazar hembras",
            'estado' => 'activo',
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

        $evento5 = Evento::create([
            'id_finca' => $finca4->id,
            'tipo' => 'monteria',
            'titulo' => 'Gran Montería de Gamo - Otoño',
            'descripcion' => 'Espectacular montería de gamo en las encinas del cortijo con cupo limitado.',
            'fecha_inicio' => '2026-10-03',
            'fecha_fin' => '2026-10-03',
            'precio' => 420.00,
            'plazas_max' => 15,
            'estado' => 'activo',
        ]);

        $evento6 = Evento::create([
            'id_finca' => $finca5->id,
            'tipo' => 'rececho',
            'titulo' => 'Rececho de corzo primaveral',
            'descripcion' => 'Rececho individual de corzo al amanecer con guía experto.',
            'fecha_inicio' => '2026-04-20',
            'fecha_fin' => '2026-04-21',
            'precio' => 650.00,
            'plazas_max' => 3,
            'estado' => 'activo',
        ]);

        $evento7 = Evento::create([
            'id_finca' => $finca6->id,
            'tipo' => 'ojeo',
            'titulo' => 'Jornada de pato en ribera',
            'descripcion' => 'Caza de pato en los humedales del Tajo, madrugada y tarde.',
            'fecha_inicio' => '2026-11-15',
            'fecha_fin' => '2026-11-15',
            'precio' => 210.00,
            'plazas_max' => 6,
            'estado' => 'activo',
        ]);

        $evento8 = Evento::create([
            'id_finca' => $finca7->id,
            'tipo' => 'monteria',
            'titulo' => 'Montería Sierra Morena - Jabalí y Ciervo',
            'descripcion' => 'Montería mixta de jabalí y ciervo ibérico en plena Sierra Morena.',
            'fecha_inicio' => '2026-12-05',
            'fecha_fin' => '2026-12-06',
            'precio' => 780.00,
            'plazas_max' => 20,
            'estado' => 'activo',
        ]);

        // --- RESERVAS ---
        // Evento 1 - Montería jabalí (finca1)
        Reserva::create(['id_evento' => $evento1->id, 'id_usuario' => $cazador->id,    'fecha_reserva' => '2026-03-01', 'estado' => 'confirmada', 'metodo_pago' => 'tarjeta']);
        Reserva::create(['id_evento' => $evento1->id, 'id_usuario' => $cazador2->id,   'fecha_reserva' => '2026-03-02', 'estado' => 'confirmada', 'metodo_pago' => 'transferencia']);
        Reserva::create(['id_evento' => $evento1->id, 'id_usuario' => $cazador3->id,   'fecha_reserva' => '2026-03-03', 'estado' => 'pendiente',  'metodo_pago' => 'tarjeta']);

        // Evento 2 - Ojeo perdiz (finca2)
        Reserva::create(['id_evento' => $evento2->id, 'id_usuario' => $cazador->id,    'fecha_reserva' => '2026-03-20', 'estado' => 'pendiente',  'metodo_pago' => 'transferencia']);
        Reserva::create(['id_evento' => $evento2->id, 'id_usuario' => $cazador4->id,   'fecha_reserva' => '2026-03-21', 'estado' => 'confirmada', 'metodo_pago' => 'tarjeta']);
        Reserva::create(['id_evento' => $evento2->id, 'id_usuario' => $visitante->id,  'fecha_reserva' => '2026-03-22', 'estado' => 'confirmada', 'metodo_pago' => 'efectivo']);

        // Evento 3 - Rececho ciervo (finca3)
        Reserva::create(['id_evento' => $evento3->id, 'id_usuario' => $visitante->id,  'fecha_reserva' => '2026-04-15', 'estado' => 'confirmada', 'metodo_pago' => 'efectivo']);
        Reserva::create(['id_evento' => $evento3->id, 'id_usuario' => $cazador2->id,   'fecha_reserva' => '2026-04-16', 'estado' => 'confirmada', 'metodo_pago' => 'tarjeta']);

        // Evento 4 - Batida conejos (finca1)
        Reserva::create(['id_evento' => $evento4->id, 'id_usuario' => $cazador->id,    'fecha_reserva' => '2026-05-30', 'estado' => 'pendiente',  'metodo_pago' => 'tarjeta']);
        Reserva::create(['id_evento' => $evento4->id, 'id_usuario' => $cazador3->id,   'fecha_reserva' => '2026-05-31', 'estado' => 'confirmada', 'metodo_pago' => 'efectivo']);
        Reserva::create(['id_evento' => $evento4->id, 'id_usuario' => $visitante2->id, 'fecha_reserva' => '2026-06-01', 'estado' => 'pendiente',  'metodo_pago' => 'transferencia']);

        // Evento 5 - Gran Montería Gamo (finca4)
        Reserva::create(['id_evento' => $evento5->id, 'id_usuario' => $cazador->id,    'fecha_reserva' => '2026-09-10', 'estado' => 'confirmada', 'metodo_pago' => 'tarjeta']);
        Reserva::create(['id_evento' => $evento5->id, 'id_usuario' => $visitante->id,  'fecha_reserva' => '2026-09-12', 'estado' => 'confirmada', 'metodo_pago' => 'transferencia']);
        Reserva::create(['id_evento' => $evento5->id, 'id_usuario' => $cazador4->id,   'fecha_reserva' => '2026-09-13', 'estado' => 'confirmada', 'metodo_pago' => 'tarjeta']);
        Reserva::create(['id_evento' => $evento5->id, 'id_usuario' => $visitante3->id, 'fecha_reserva' => '2026-09-14', 'estado' => 'pendiente',  'metodo_pago' => 'efectivo']);

        // Evento 6 - Rececho corzo (finca5)
        Reserva::create(['id_evento' => $evento6->id, 'id_usuario' => $cazador->id,    'fecha_reserva' => '2026-04-01', 'estado' => 'confirmada', 'metodo_pago' => 'tarjeta']);
        Reserva::create(['id_evento' => $evento6->id, 'id_usuario' => $cazador2->id,   'fecha_reserva' => '2026-04-02', 'estado' => 'confirmada', 'metodo_pago' => 'transferencia']);

        // Evento 7 - Jornada pato (finca6)
        Reserva::create(['id_evento' => $evento7->id, 'id_usuario' => $visitante->id,  'fecha_reserva' => '2026-11-01', 'estado' => 'pendiente',  'metodo_pago' => 'efectivo']);
        Reserva::create(['id_evento' => $evento7->id, 'id_usuario' => $visitante2->id, 'fecha_reserva' => '2026-11-02', 'estado' => 'confirmada', 'metodo_pago' => 'tarjeta']);
        Reserva::create(['id_evento' => $evento7->id, 'id_usuario' => $cazador3->id,   'fecha_reserva' => '2026-11-03', 'estado' => 'confirmada', 'metodo_pago' => 'transferencia']);

        // Evento 8 - Montería Sierra Morena (finca7)
        Reserva::create(['id_evento' => $evento8->id, 'id_usuario' => $cazador->id,    'fecha_reserva' => '2026-11-20', 'estado' => 'confirmada', 'metodo_pago' => 'transferencia']);
        Reserva::create(['id_evento' => $evento8->id, 'id_usuario' => $visitante->id,  'fecha_reserva' => '2026-11-22', 'estado' => 'pendiente',  'metodo_pago' => 'tarjeta']);
        Reserva::create(['id_evento' => $evento8->id, 'id_usuario' => $cazador4->id,   'fecha_reserva' => '2026-11-23', 'estado' => 'confirmada', 'metodo_pago' => 'tarjeta']);
        Reserva::create(['id_evento' => $evento8->id, 'id_usuario' => $visitante3->id, 'fecha_reserva' => '2026-11-24', 'estado' => 'confirmada', 'metodo_pago' => 'efectivo']);
        Reserva::create(['id_evento' => $evento8->id, 'id_usuario' => $cazador2->id,   'fecha_reserva' => '2026-11-25', 'estado' => 'pendiente',  'metodo_pago' => 'transferencia']);
    }
}
