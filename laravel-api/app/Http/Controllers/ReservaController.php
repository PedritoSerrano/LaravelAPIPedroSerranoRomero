<?php

namespace App\Http\Controllers;

use App\Models\Evento;
use App\Models\Finca;
use App\Models\Reserva;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ReservaController extends Controller
{
    private const PLAZAS_POR_DEFECTO = 30;

    private const ESTADOS = 'pendiente,confirmada,cancelada,completada';

    /** El dinero va del cliente a la finca: la plataforma no cobra ni guarda nada. */
    private const PAGO_DIRECTO = 'directo';

    /** Debe llamarse con el evento bloqueado, para que dos reservas simultáneas no ocupen la misma plaza. */
    private function comprobarPlazas(Evento $evento, int $personas, ?Reserva $sinContar = null): void
    {
        $libres = $evento->plazasLibres($sinContar);

        if ($personas <= $libres) {
            return;
        }

        throw ValidationException::withMessages(['numero_personas' => match ($libres) {
            0 => 'No quedan plazas para esta jornada.',
            1 => 'Solo queda 1 plaza para esta jornada.',
            default => "Solo quedan {$libres} plazas para esta jornada.",
        }]);
    }
    

    public function index(Request $request)
    {
        return response()->json(
            Reserva::de($request->user())->with(['evento.finca', 'usuario', 'comprobante', 'valoraciones'])->get()
        );
    }

    public function show(Request $request, string $id)
    {
        return response()->json(
            Reserva::de($request->user())->with(['evento.finca', 'usuario', 'comprobante', 'valoraciones'])->findOrFail($id)
        );
    }

    /** Apunta una reserva hecha por teléfono o WhatsApp. Solo el administrador puede ponerla a nombre de una cuenta. */
    public function store(Request $request)
    {
        $esAdmin = $request->user()->isAdmin();
        $datos = $request->validate([
            'id_evento' => 'required|integer',
            'id_usuario' => $esAdmin ? 'nullable|exists:users,id' : 'prohibited',
            'nombre_cliente' => 'required_without:id_usuario|nullable|string|max:255',
            'email_cliente' => 'nullable|email|max:255',
            'telefono_cliente' => 'nullable|string|max:30',
            'fecha_reserva' => 'sometimes|date',
            'estado' => 'sometimes|in:pendiente,confirmada',
            'metodo_pago' => 'sometimes|string|max:255',
            'numero_personas' => 'sometimes|integer|min:1|max:500',
            'notas' => 'nullable|string|max:500',
        ]);

        $reserva = DB::transaction(function () use ($request, $datos) {
            $evento = Evento::de($request->user())->lockForUpdate()->findOrFail($datos['id_evento']);
            if ($evento->estado !== 'activo') {
                throw ValidationException::withMessages(['id_evento' => 'Esta jornada no está disponible.']);
            }
            $this->comprobarPlazas($evento, $datos['numero_personas'] ?? 1);

            return Reserva::create($datos + [
                'fecha_reserva' => today(),
                'estado' => 'confirmada',
                'metodo_pago' => self::PAGO_DIRECTO,
                'tipo_reserva' => $evento->tipo,
            ]);
        });

        if ($reserva->estado === 'confirmada') {
            $reserva->avisar('confirmada');
        }

        return response()->json($reserva->load(['evento.finca', 'usuario']), 201);
    }

    public function update(Request $request, string $id)
    {
        $datos = $request->validate([
            'estado' => 'sometimes|in:' . self::ESTADOS,
            'numero_personas' => 'sometimes|integer|min:1|max:500',
            'pagado' => 'sometimes|numeric|min:0',
            'nombre_cliente' => 'sometimes|required|string|max:255',
            'email_cliente' => 'nullable|email|max:255',
            'telefono_cliente' => 'nullable|string|max:30',
            'metodo_pago' => 'sometimes|string|max:255',
        ]);

        [$reserva, $antes] = DB::transaction(function () use ($request, $id, $datos) {
            // La jornada se bloquea antes de leer la reserva, igual que al reservar y al cancelar.
            $idEvento = Reserva::de($request->user())->findOrFail($id)->id_evento;
            $evento = Evento::lockForUpdate()->findOrFail($idEvento);
            $reserva = Reserva::lockForUpdate()->findOrFail($id);

            $antes = $reserva->estado;
            $personasAntes = $reserva->numero_personas;
            $reserva->fill($datos);

            $this->comprobarCambioDeEstado($reserva, $antes, $evento);

            // Solo se comprueba si la reserva pasa a ocupar más plazas que antes.
            $ocupaMas = $antes === 'cancelada' || $reserva->numero_personas > $personasAntes;
            if ($reserva->estado !== 'cancelada' && $ocupaMas) {
                $this->comprobarPlazas($evento, $reserva->numero_personas, $reserva);
            }

            // Los puestos sorteados van por persona: si cambia el número, dejan de valer.
            if ($reserva->numero_personas !== $personasAntes || $reserva->estado === 'cancelada') {
                $reserva->puestos = null;
            }
            $reserva->asistentes = $reserva->asistentes ? array_slice($reserva->asistentes, 0, $reserva->numero_personas) : null;
            $reserva->save();

            if ((float) $reserva->pagado > (float) $reserva->precio_total) {
                throw ValidationException::withMessages(['pagado' => 'Lo pagado no puede superar el total de la reserva.']);
            }

            return [$reserva, $antes];
        });

        if ($reserva->estado !== $antes && in_array($reserva->estado, ['confirmada', 'cancelada'], true)) {
            $reserva->avisar($reserva->estado);
        }

        return response()->json($reserva);
    }

    private function comprobarCambioDeEstado(Reserva $reserva, string $antes, Evento $evento): void
    {
        if ($reserva->estado === $antes) {
            return;
        }
        $error = match (true) {
            $antes === 'cancelada' && $reserva->cancelada_por === 'cliente' => 'La canceló el cliente: tiene que volver a reservar.',
            $antes === 'cancelada' && $evento->estado !== 'activo' => 'La jornada está cancelada.',
            $reserva->estado === 'completada' && $evento->fecha_inicio->isAfter(today()) => 'La jornada todavía no se ha celebrado.',
            default => null,
        };
        if ($error) {
            throw ValidationException::withMessages(['estado' => $error]);
        }

        $cancelada = $reserva->estado === 'cancelada';
        $reserva->cancelada_por = $cancelada ? 'finca' : null;
        $reserva->cancelada_en = $cancelada ? now() : null;
    }

    /** Borrar no avisa a nadie y pierde el historial: el organizador cancela, solo el administrador borra. */
    public function destroy(Request $request, string $id)
    {
        abort_unless($request->user()->isAdmin(), 403, 'Cancela la reserva en lugar de eliminarla.');
        Reserva::findOrFail($id)->delete();

        return response()->json(['message' => 'Reserva eliminada']);
    }

    public function misReservas(Request $request)
    {
        $reservas = Reserva::with(['evento.finca.propietario'])
            ->withCount('valoraciones')
            ->where('id_usuario', $request->user()->id)
            ->orderBy('fecha_reserva', 'desc')
            ->orderBy('id', 'desc')
            ->get();

        return response()->json($reservas->map(fn (Reserva $r) => $this->paraSuCliente($r)));
    }

    /** Añade lo que solo puede ver quien ha reservado: sus asistentes, cómo pagar y el teléfono de la finca. */
    private function paraSuCliente(Reserva $reserva): array
    {
        $finca = $reserva->evento->finca;
        $aceptada = in_array($reserva->estado, ['confirmada', 'completada'], true);
        $datos = $reserva->makeVisible('asistentes')->toArray();
        unset($datos['evento']['finca']['propietario']);

        return $datos + [
            'instrucciones_pago' => $aceptada ? $finca->instrucciones_pago : null,
            'contacto' => $aceptada ? [
                'nombre' => $finca->propietario->nombrePublico(),
                'telefono' => $finca->propietario->telefono,
            ] : null,
        ];
    }

    private function miReservaViva(Request $request, string $id): Reserva
    {
        $reserva = Reserva::with('evento.finca.propietario')->where('id_usuario', $request->user()->id)->lockForUpdate()->findOrFail($id);

        if (! in_array($reserva->estado, ['pendiente', 'confirmada'], true) || $reserva->evento->fecha_inicio->isBefore(today())) {
            throw ValidationException::withMessages(['estado' => 'Esta reserva ya no se puede cambiar.']);
        }

        return $reserva;
    }

    public function cancelarMiReserva(Request $request, string $id)
    {
        $reserva = DB::transaction(function () use ($request, $id) {
            $reserva = $this->miReservaViva($request, $id);
            $reserva->cancelar('cliente');

            return $reserva;
        });
        $reserva->avisar('cancelada_por_cliente');

        return response()->json($this->paraSuCliente($reserva));
    }

    public function guardarMisAsistentes(Request $request, string $id)
    {
        $datos = $request->validate([
            'asistentes' => 'present|array',
            'asistentes.*.nombre' => 'required|string|max:120',
            'asistentes.*.documento' => 'nullable|string|max:30',
            'asistentes.*.licencia' => 'nullable|string|max:40',
            'asistentes.*.seguro' => 'nullable|string|max:80',
        ], ['asistentes.*.nombre.required' => 'Escribe el nombre de cada persona.']);

        $reserva = DB::transaction(function () use ($request, $id, $datos) {
            $reserva = $this->miReservaViva($request, $id);
            if (count($datos['asistentes']) > $reserva->numero_personas) {
                throw ValidationException::withMessages(['asistentes' => "La reserva es para {$reserva->numero_personas}."]);
            }
            $reserva->update(['asistentes' => array_values($datos['asistentes'])]);

            return $reserva;
        });

        return response()->json($this->paraSuCliente($reserva));
    }

    public function crearMiReserva(Request $request)
    {
        $request->validate([
            'finca_id'        => 'required|exists:fincas,id',
            'fecha'           => 'required|date|after_or_equal:today',
            'tipo_reserva'    => 'required|in:monteria,rececho,visita',
            'numero_personas' => 'required|integer|min:1|max:30',
            'notas'           => 'nullable|string|max:500',
        ]);

        $fecha    = $request->date('fecha')->toDateString();
        $tipo     = $request->input('tipo_reserva');
        $personas = $request->integer('numero_personas');

        $reserva = DB::transaction(function () use ($request, $fecha, $tipo, $personas) {
            // Bloquear la finca pone en cola las reservas simultáneas, también si el evento aún no existe.
            $finca = Finca::lockForUpdate()->findOrFail($request->input('finca_id'));

            if ($finca->estado !== 'activa') {
                throw ValidationException::withMessages(['finca_id' => 'Esta finca no admite reservas en este momento.']);
            }

            $evento = Evento::where('id_finca', $finca->id)
                ->whereDate('fecha_inicio', $fecha)
                ->where('tipo', $tipo)
                ->lockForUpdate()
                ->first();

            if (! $evento && ! $finca->admite_peticiones) {
                throw ValidationException::withMessages(['fecha' => 'Esta finca solo admite reservas en sus jornadas publicadas.']);
            }

            $evento ??= Evento::create([
                'id_finca'     => $finca->id,
                'tipo'         => $tipo,
                'titulo'       => Evento::NOMBRES[$tipo] . ' en ' . $finca->nombre,
                'descripcion'  => Evento::NOMBRES[$tipo] . ' en ' . $finca->nombre,
                'fecha_inicio' => $fecha,
                'fecha_fin'    => $fecha,
                'precio'       => $finca->precio_base ?? 0,
                'plazas_max'   => $finca->capacidad ?? self::PLAZAS_POR_DEFECTO,
                'estado'       => 'activo',
                'a_peticion'   => true,
            ]);

            if ($evento->estado !== 'activo') {
                throw ValidationException::withMessages(['fecha' => 'Esta jornada no está disponible.']);
            }

            $this->comprobarPlazas($evento, $personas);

            return Reserva::create([
                'id_evento'       => $evento->id,
                'id_usuario'      => $request->user()->id,
                'fecha_reserva'   => today(),
                'estado'          => 'pendiente',
                'metodo_pago'     => self::PAGO_DIRECTO,
                'tipo_reserva'    => $tipo,
                'numero_personas' => $personas,
                'notas'           => $request->input('notas'),
            ]);
        });

        $reserva->avisar('recibida');
        $reserva->avisar('solicitada');
        $reserva->load('evento.finca');

        return response()->json([
            'message' => 'Reserva creada correctamente',
            'reserva' => $reserva,
        ], 201);
    }
}
