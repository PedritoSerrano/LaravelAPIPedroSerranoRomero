<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Finca;
use App\Models\Evento;
use App\Models\Reserva;
use App\Models\Valoracion;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /** Cuentas y datos de ejemplo. Sus contraseñas son públicas: solo para desarrollo y demos. */
    public function run(): void
    {
        if (app()->isProduction() && ! config('app.demo')) {
            throw new \RuntimeException('Los datos de ejemplo no se cargan en producción.');
        }

        $admin = User::create([
            'name'     => 'Administrador',
            'email'    => 'admin@example.com',
            'password' => Hash::make('admin123'),
            'role'     => 'admin',
            'telefono' => '600000001',
        ]);

        $cazador = User::create([
            'name'     => 'Miguel Cazador',
            'email'    => 'cazador@example.com',
            'password' => Hash::make('cazador123'),
            'role'     => 'cazador',
            'telefono' => '611111111',
        ]);

        $propietario = User::create([
            'name'     => 'Carlos Propietario',
            'email'    => 'propietario@example.com',
            'password' => Hash::make('propietario123'),
            'role'     => 'propietario',
            'telefono' => '622222222',
            'nombre_comercial' => 'Monterías Los Quejigos',
            'whatsapp' => '34000000000', // No existe: la demo es pública y nadie debe recibir sus mensajes.
        ]);

        $visitante = User::create([
            'name'     => 'Ana Visitante',
            'email'    => 'visitante@example.com',
            'password' => Hash::make('visitante123'),
            'role'     => 'visitante',
            'telefono' => '633333333',
        ]);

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

        $propietaria2 = User::create([
            'name' => 'Elena Ruiz',
            'email' => 'elena.ruiz@example.com',
            'password' => Hash::make('password123'),
            'role' => 'propietario',
            'telefono' => '667890123',
            'nombre_comercial' => 'Recechos Sierra Morena',
        ]);

        $finca1 = Finca::create([
            'id_propietario' => $propietario->id,
            'nombre' => 'Finca El Robledal',
            'ubicacion' => 'Córdoba, Andalucía',
            'latitud' => 38.05,
            'longitud' => -4.9,
            'extension' => 250.50,
            'capacidad' => 10,
            'descripcion' => 'Finca de caza mayor con abundante presencia de jabalíes y ciervos.',
            'precio_base' => 350.00,
            'imagenes' => ['/ejemplo/encinas-al-sol.jpg', '/ejemplo/encina-con-nido.jpg'],
            'especies'  => ['Ciervo', 'Jabalí', 'Corzo'],
            'servicios' => ['Alojamiento', 'Guía de caza', 'Comidas incluidas'],
            'normas'    => "Licencia de caza obligatoria\nProhibido cazar en zonas señalizadas\nMáximo 10 cazadores por jornada",
            'estado' => 'activa',
        ]);

        $finca2 = Finca::create([
            'id_propietario' => $propietario->id,
            'nombre' => 'Dehesa Los Pinos',
            'ubicacion' => 'Cáceres, Extremadura',
            'latitud' => 39.6,
            'longitud' => -6.2,
            'extension' => 400.00,
            'capacidad' => 8,
            'descripcion' => 'Extensa dehesa con encinas y alcornoques, ideal para caza menor.',
            'precio_base' => 180.00,
            'imagenes' => ['/ejemplo/dehesa-en-invierno.jpg', '/ejemplo/entrada-dehesa.jpg'],
            'especies'  => ['Perdiz', 'Conejo', 'Liebre', 'Codorniz'],
            'servicios' => ['Guía de caza', 'Perros de caza', 'Transporte'],
            'normas'    => "Caza menor únicamente\nRespetar los acotados señalizados\nMáximo 8 cazadores",
            'estado' => 'activa',
        ]);

        $finca3 = Finca::create([
            'id_propietario' => $propietario->id,
            'nombre' => 'Monte Sierra Verde',
            'ubicacion' => 'Toledo, Castilla-La Mancha',
            'latitud' => 39.6,
            'longitud' => -4.35,
            'extension' => 180.75,
            'descripcion' => 'Monte bajo con perdices y conejos en abundancia.',
            'precio_base' => 120.00,
            'imagenes' => ['/ejemplo/monte-bajo.jpg', '/ejemplo/perdiz-roja.jpg'],
            'especies'  => ['Perdiz', 'Conejo', 'Liebre'],
            'servicios' => ['Guía de caza', 'Perros de caza'],
            'normas'    => "Licencia de caza menor obligatoria\nNo usar rehala sin autorización",
            'estado' => 'activa',
        ]);

        $finca4 = Finca::create([
            'id_propietario' => $propietario->id,
            'nombre' => 'Cortijo La Encina',
            'ubicacion' => 'Sevilla, Andalucía',
            'latitud' => 37.8,
            'longitud' => -5.75,
            'extension' => 320.00,
            'capacidad' => 12,
            'descripcion' => 'Cortijo tradicional rodeado de encinas centenarias, ideal para montería de ciervo y gamo.',
            'precio_base' => 420.00,
            'imagenes' => ['/ejemplo/encinas-y-estanque.jpg', '/ejemplo/encina-en-el-monte.jpg'],
            'especies'  => ['Ciervo', 'Gamo', 'Corzo', 'Jabalí'],
            'servicios' => ['Alojamiento', 'Guía de caza', 'Comidas incluidas', 'Procesado de piezas'],
            'normas'    => "Se requiere licencia nacional\nProhibido disparar desde vehículos\nRespetar todos los acotados\nMáximo 12 cazadores",
            'estado' => 'activa',
        ]);

        $finca5 = Finca::create([
            'id_propietario' => $propietaria2->id,
            'nombre' => 'Reserva Valdepeñas',
            'ubicacion' => 'Ciudad Real, Castilla-La Mancha',
            'latitud' => 38.75,
            'longitud' => -3.35,
            'extension' => 550.00,
            'descripcion' => 'Gran reserva de caza con amplia variedad de especies: jabalí, ciervo, corzo y perdiz.',
            'precio_base' => 650.00,
            'imagenes' => ['/ejemplo/llanura-con-encinas.jpg'],
            'especies'  => ['Ciervo', 'Jabalí', 'Corzo', 'Perdiz'],
            'servicios' => ['Alojamiento', 'Transporte', 'Guía de caza', 'Comidas incluidas', 'Procesado de piezas'],
            'normas'    => "Licencia nacional obligatoria\nExperiencia de caza mayor requerida\nEquipamiento propio obligatorio\nProhibido cazar sin guía",
            'estado' => 'activa',
        ]);

        $finca6 = Finca::create([
            'id_propietario' => $propietario->id,
            'nombre' => 'Finca Ribera del Tajo',
            'ubicacion' => 'Guadalajara, Castilla-La Mancha',
            'latitud' => 40.7,
            'longitud' => -2.35,
            'extension' => 210.30,
            'capacidad' => 6,
            'descripcion' => 'Finca junto al río Tajo, perfecta para caza de pato y caza menor en ribera.',
            'precio_base' => 210.00,
            'imagenes' => ['/ejemplo/arroyo.jpg'],
            'especies'  => ['Pato', 'Perdiz', 'Conejo', 'Ánade Real'],
            'servicios' => ['Guía de caza', 'Perros de caza', 'Transporte'],
            'normas'    => "Caza en ribera únicamente\nProhibido el uso de munición de plomo en zonas húmedas\nMáximo 6 cazadores",
            'estado' => 'activa',
        ]);

        $finca7 = Finca::create([
            'id_propietario' => $propietaria2->id,
            'nombre' => 'Hacienda Sierra Morena',
            'ubicacion' => 'Jaén, Andalucía',
            'latitud' => 38.24,
            'longitud' => -4.03,
            'extension' => 680.00,
            'capacidad' => 4,
            'descripcion' => 'Hacienda en plena Sierra Morena con abundante población de jabalí y ciervo ibérico.',
            'precio_base' => 780.00,
            'imagenes' => ['/ejemplo/ciervo.jpg', '/ejemplo/sierra-al-amanecer.jpg', '/ejemplo/valle-de-roca.jpg'],
            'especies'  => ['Ciervo', 'Jabalí', 'Corzo', 'Muflón'],
            'servicios' => ['Alojamiento', 'Guía de caza', 'Comidas incluidas', 'Procesado de piezas', 'Fotografía'],
            'normas'    => "Licencia de caza mayor obligatoria\nSolo rececho individual o en parejas\nReserva mínima de 2 días\nProhibido cazar hembras",
            'estado' => 'activa',
        ]);

        Finca::query()->update([
            'senal_porcentaje' => 30,
            'instrucciones_pago' => 'Bizum al 600 000 000 (de ejemplo) con tu nombre y la fecha.',
        ]);
        $finca5->update(['admite_peticiones' => false]);

        // Fechas relativas a hoy: siempre hay jornadas pasadas y futuras.
        $hoy = Carbon::today();
        $eventos = collect([
            // finca, tipo, título, días desde hoy, precio, plazas
            [$finca3, 'rececho', 'Rececho en Sierra Verde', -130, 120, 4],
            [$finca2, 'monteria', 'Montería en Los Pinos', -95, 180, 8],
            [$finca6, 'visita', 'Visita a la ribera del Tajo', -60, 210, 6],
            [$finca4, 'monteria', 'Montería de gamo', -32, 420, 12],
            [$finca1, 'monteria', 'Montería de jabalí', -12, 350, 10],
            [$finca7, 'rececho', 'Rececho en Sierra Morena', 9, 780, 4],
            [$finca1, 'monteria', 'Montería de invierno', 18, 350, 10],
            [$finca5, 'rececho', 'Rececho de corzo', 27, 650, 3],
            [$finca4, 'monteria', 'Montería de cierre', 41, 420, 12],
            [$finca2, 'monteria', 'Batida en Los Pinos', 6, 180, 8],
            [$finca3, 'rececho', 'Rececho de invierno', 14, 120, 4],
            [$finca6, 'visita', 'Visita a la ribera', 22, 210, 6],
            [$finca2, 'monteria', 'Montería de febrero', 36, 180, 8],
            [$finca7, 'rececho', 'Rececho de muflón', 33, 780, 4],
        ])->map(fn (array $e) => Evento::create([
            'id_finca' => $e[0]->id,
            'tipo' => $e[1],
            'titulo' => $e[2],
            'descripcion' => $e[2],
            'fecha_inicio' => $hoy->copy()->addDays($e[3]),
            'fecha_fin' => $hoy->copy()->addDays($e[3]),
            'precio' => $e[4],
            'plazas_max' => $e[5],
            'estado' => 'activo',
        ]));

        $mayor = ['terreno' => 'cercado', 'garantia' => 'Un venado tirado por puesto o se devuelve la mitad', 'incluye' => 'Desayuno, comida y traslado al puesto'];
        $menor = ['terreno' => 'abierto', 'incluye' => 'Desayuno y comida'];
        foreach ([
            5 => ['especies' => ['Ciervo'], 'cupo' => '1 ciervo', 'terreno' => 'abierto', 'incluye' => 'Guía y una noche de alojamiento', 'ultimo_resultado' => '3 ciervos en 4 salidas la temporada pasada'],
            6 => ['especies' => ['Ciervo', 'Jabalí'], 'cupo' => '2 venados, jabalí libre', 'ultimo_resultado' => '14 venados y 19 jabalíes con 10 puestos', 'descripcion' => "Junta a las 8:30 en el cortijo. Sorteo a las 9:15.\nCuatro rehalas."] + $mayor,
            7 => ['especies' => ['Corzo'], 'cupo' => '1 corzo', 'terreno' => 'abierto', 'incluye' => 'Guía'],
            8 => ['especies' => ['Ciervo', 'Gamo', 'Jabalí'], 'cupo' => '1 venado y 2 gamos, jabalí libre', 'ultimo_resultado' => '9 venados, 16 gamos y 11 jabalíes con 12 puestos', 'descripcion' => "Junta a las 8:00 en el cortijo.\nSe puede dormir la noche anterior."] + $mayor,
            9 => ['cupo' => '10 perdices por persona'] + $menor,
            12 => ['cupo' => '8 perdices por persona, conejo libre'] + $menor,
            13 => ['especies' => ['Muflón'], 'cupo' => '1 muflón', 'terreno' => 'cercado', 'incluye' => 'Guía y una noche de alojamiento'],
        ] as $n => $ficha) {
            $eventos[$n]->update($ficha);
        }

        $reservas = [
            // evento, usuario, personas, estado, nota, valoración y comentario
            [0, $cazador, 2, 'completada', null, 5, 'Guía muy atento y mucha perdiz.'],
            [0, $visitante2, 1, 'cancelada', null, null, null],
            [1, $cazador2, 4, 'completada', null, 4, 'Buena organización. El camino de entrada es mejorable.'],
            [1, $cazador, 3, 'completada', null, 5, 'Repetiremos el año que viene.'],
            [2, $visitante, 2, 'completada', null, 4, 'Un sitio precioso para ir en familia.'],
            [3, $cazador3, 5, 'completada', 'Llegamos la noche anterior.', 5, 'El alojamiento y la comida, de diez.'],
            [3, $cazador4, 4, 'completada', null, 3, 'Bien, aunque esperábamos más movimiento.'],
            [4, $cazador, 4, 'completada', null, 5, 'Montería muy bien llevada.'],
            [4, $cazador2, 3, 'completada', null, null, null],
            [5, $cazador, 1, 'confirmada', null, null, null],
            [5, $cazador3, 2, 'pendiente', '¿Se puede dormir en la finca?', null, null],
            [6, $cazador, 4, 'confirmada', 'Venimos con dos perros.', null, null],
            [6, $cazador4, 3, 'confirmada', null, null, null],
            [6, $visitante, 3, 'confirmada', null, null, null],
            [7, $cazador2, 2, 'pendiente', null, null, null],
            [8, $cazador3, 6, 'confirmada', null, null, null],
            [8, $visitante3, 2, 'pendiente', 'Somos principiantes.', null, null],
            [9, $cazador2, 5, 'confirmada', null, null, null],
            [9, $cazador4, 3, 'confirmada', null, null, null],
            [10, $cazador3, 1, 'confirmada', null, null, null],
            [11, $visitante, 4, 'confirmada', null, null, null],
            [13, $cazador4, 2, 'confirmada', null, null, null],
        ];

        foreach ($reservas as [$n, $usuario, $personas, $estado, $notas, $puntuacion, $comentario]) {
            $evento = $eventos[$n];
            $reserva = Reserva::create([
                'id_evento' => $evento->id,
                'id_usuario' => $usuario->id,
                'fecha_reserva' => $evento->fecha_inicio->copy()->subDays(20)->min($hoy),
                'estado' => $estado,
                'metodo_pago' => 'directo',
                'pagado' => 0,
                'tipo_reserva' => $evento->tipo,
                'numero_personas' => $personas,
                'notas' => $notas,
            ]);

            // Las celebradas están pagadas; de las confirmadas, la mitad ha enviado la señal.
            $reserva->update(['pagado' => match (true) {
                $estado === 'completada' => $reserva->precio_total,
                $estado === 'confirmada' && $n % 2 === 0 => $reserva->senal,
                default => 0,
            }]);

            if ($estado === 'confirmada' && $n === 6) {
                $reserva->update(['asistentes' => collect(range(1, $personas))->map(fn (int $i) => [
                    'nombre' => $i === 1 ? $usuario->name : "Acompañante {$i}",
                    'documento' => "0000000{$i}X",
                    'licencia' => $i < 3 ? "EJEMPLO-{$i}" : null,
                    'seguro' => $i < 3 ? 'Póliza de ejemplo' : null,
                ])->all()]);
            }

            if ($puntuacion) {
                Valoracion::create([
                    'id_reserva' => $reserva->id,
                    'id_usuario' => $usuario->id,
                    'puntuacion' => $puntuacion,
                    'comentario' => $comentario,
                    'fecha_valoracion' => $evento->fecha_inicio->copy()->addDays(2),
                ]);
            }
        }
    }
}
