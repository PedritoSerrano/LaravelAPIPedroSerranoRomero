<?php

namespace Database\Seeders;

use App\Models\Evento;
use App\Models\Finca;
use App\Models\Reserva;
use App\Models\User;
use Illuminate\Database\Seeder;

class ReservasPasadasSeeder extends Seeder
{
    public function run(): void
    {
        // Recuperar fincas existentes (creadas por DatabaseSeeder)
        $fincas = Finca::all();
        if ($fincas->isEmpty()) {
            $this->command->error('No hay fincas en la BD. Ejecuta primero DatabaseSeeder.');
            return;
        }

        $f1 = $fincas->get(0);
        $f2 = $fincas->get(1);
        $f3 = $fincas->get(2) ?? $f1;
        $f4 = $fincas->get(3) ?? $f2;

        // ─── Eventos pasados ───────────────────────────────────────
        $eventoPasado1 = Evento::create([
            'id_finca'    => $f1->id,
            'tipo'        => 'monteria',
            'titulo'      => 'Montería de invierno - Enero 2026',
            'descripcion' => 'Montería especial de jabalí y ciervo a comienzos de año.',
            'fecha_inicio' => '2026-01-10',
            'fecha_fin'    => '2026-01-10',
            'precio'       => 350.00,
            'plazas_max'   => 12,
            'estado'       => 'finalizado',
        ]);

        $eventoPasado2 = Evento::create([
            'id_finca'    => $f2->id,
            'tipo'        => 'rececho',
            'titulo'      => 'Rececho de corzo - Febrero 2026',
            'descripcion' => 'Rececho individual de corzo al amanecer con guía.',
            'fecha_inicio' => '2026-02-05',
            'fecha_fin'    => '2026-02-05',
            'precio'       => 480.00,
            'plazas_max'   => 6,
            'estado'       => 'finalizado',
        ]);

        $eventoPasado3 = Evento::create([
            'id_finca'    => $f3->id,
            'tipo'        => 'visita',
            'titulo'      => 'Visita guiada - Enero 2026',
            'descripcion' => 'Visita de reconocimiento a la finca.',
            'fecha_inicio' => '2026-01-20',
            'fecha_fin'    => '2026-01-20',
            'precio'       => 80.00,
            'plazas_max'   => 15,
            'estado'       => 'finalizado',
        ]);

        $eventoPasado4 = Evento::create([
            'id_finca'    => $f4->id,
            'tipo'        => 'monteria',
            'titulo'      => 'Batida de perdiz - Febrero 2026',
            'descripcion' => 'Jornada de caza menor con perros de muestra.',
            'fecha_inicio' => '2026-02-14',
            'fecha_fin'    => '2026-02-14',
            'precio'       => 160.00,
            'plazas_max'   => 8,
            'estado'       => 'finalizado',
        ]);

        // ─── Usuarios ──────────────────────────────────────────────
        $usuarios = User::where('role', '!=', 'admin')
            ->where('role', '!=', 'propietario')
            ->get();

        if ($usuarios->isEmpty()) {
            $this->command->error('No hay usuarios cazadores/visitantes. Ejecuta primero DatabaseSeeder.');
            return;
        }

        // Eventos en rotación para repartir variedad
        $eventos = [$eventoPasado1, $eventoPasado2, $eventoPasado3, $eventoPasado4];
        $metodos = ['tarjeta', 'transferencia', 'efectivo'];

        foreach ($usuarios as $idx => $usuario) {
            // Reserva 1: primer evento asignado al usuario
            Reserva::create([
                'id_evento'       => $eventos[$idx % 4]->id,
                'id_usuario'      => $usuario->id,
                'fecha_reserva'   => '2026-01-05',
                'estado'          => 'completada',
                'metodo_pago'     => $metodos[$idx % 3],
                'tipo_reserva'    => $eventos[$idx % 4]->tipo,
                'numero_personas' => 1,
            ]);

            // Reserva 2: segundo evento (rotado)
            Reserva::create([
                'id_evento'       => $eventos[($idx + 2) % 4]->id,
                'id_usuario'      => $usuario->id,
                'fecha_reserva'   => '2026-02-01',
                'estado'          => 'completada',
                'metodo_pago'     => $metodos[($idx + 1) % 3],
                'tipo_reserva'    => $eventos[($idx + 2) % 4]->tipo,
                'numero_personas' => rand(1, 3),
            ]);
        }

        $total = $usuarios->count() * 2;
        $this->command->info("✓ Creadas {$total} reservas pasadas para {$usuarios->count()} usuarios.");
    }
}
