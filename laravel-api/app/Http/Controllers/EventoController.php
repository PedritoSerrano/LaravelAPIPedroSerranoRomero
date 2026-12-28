<?php

namespace App\Http\Controllers;

use App\Models\Evento;
use App\Models\Finca;
use App\Models\Reserva;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Jornadas del panel. Todo pasa por el ámbito "de": cada organizador solo alcanza las de sus fincas. */
class EventoController extends Controller
{
    public const REGLAS_FICHA = [
        'especies' => 'nullable|array|max:30',
        'especies.*' => 'required|string|max:60|distinct',
        'cupo' => 'nullable|string|max:200',
        'terreno' => 'nullable|in:abierto,cercado',
        'garantia' => 'nullable|string|max:200',
        'incluye' => 'nullable|string|max:200',
        'ultimo_resultado' => 'nullable|string|max:200',
    ];

    private const REGLAS = [
        'id_finca' => 'required|integer|exists:fincas,id',
        'tipo' => 'required|in:monteria,rececho,visita',
        'titulo' => 'nullable|string|max:255',
        'descripcion' => 'nullable|string|max:2000',
        'fecha_inicio' => 'required|date|after_or_equal:today',
        'fecha_fin' => 'nullable|date|after_or_equal:fecha_inicio',
        'precio' => 'required|numeric|min:0|max:99999',
        'plazas_max' => 'required|integer|min:1|max:500',
        'estado' => 'sometimes|in:activo,cancelado',
    ] + self::REGLAS_FICHA;

    private const REPETIDA = 'Esa finca ya tiene una jornada de ese tipo ese día.';

    public function index(Request $request)
    {
        return response()->json(Evento::de($request->user())->with(['finca', 'reservas'])->get());
    }

    public function show(Request $request, string $id)
    {
        return response()->json(Evento::de($request->user())->with(['finca', 'reservas'])->findOrFail($id));
    }

    public function store(Request $request)
    {
        $datos = $request->validate(self::REGLAS);

        $evento = DB::transaction(function () use ($request, $datos) {
            $finca = $this->fincaPropia($request, $datos['id_finca']);
            $this->sinRepetir($finca->id, $datos['fecha_inicio'], $datos['tipo']);

            $titulo = ($datos['titulo'] ?? null) ?: Evento::NOMBRES[$datos['tipo']]." en {$finca->nombre}";

            return Evento::create([
                ...$datos,
                'titulo' => $titulo,
                'descripcion' => ($datos['descripcion'] ?? null) ?: $titulo,
                'fecha_fin' => $datos['fecha_fin'] ?? $datos['fecha_inicio'],
                'estado' => $datos['estado'] ?? 'activo',
            ]);
        });

        return response()->json($evento, 201);
    }

    public function update(Request $request, string $id)
    {
        $reglas = array_map(fn ($regla) => str_replace('required|', 'sometimes|required|', $regla), self::REGLAS);
        // La fecha de una jornada pasada se puede reenviar sin cambiarla.
        $reglas['fecha_inicio'] = 'sometimes|required|date';
        $enviado = $request->validate($reglas);
        // Los datos de la ficha se pueden dejar en blanco; en los demás, vacío es no cambiar nada.
        $ficha = array_intersect_key($enviado, array_flip([...Evento::CONDICIONES, 'ultimo_resultado']));
        $datos = $ficha + array_filter($enviado, fn ($valor) => $valor !== null);

        [$evento, $avisar] = DB::transaction(function () use ($request, $id, $datos, $enviado) {
            $evento = Evento::de($request->user())->lockForUpdate()->findOrFail($id);
            $dia = $evento->fecha_inicio->toDateString();
            $evento->fill($datos);
            if (array_key_exists('descripcion', $enviado) && $enviado['descripcion'] === null) {
                $evento->descripcion = $evento->titulo;
            }

            $cambiaDia = $evento->fecha_inicio->toDateString() !== $dia;
            $cambiaLoReservado = $cambiaDia || $evento->isDirty(['id_finca', 'tipo']);
            $ocupadas = $evento->plazasOcupadas();

            if ($cambiaLoReservado) {
                if ($ocupadas > 0) {
                    throw ValidationException::withMessages(['fecha_inicio' => 'Ya hay reservas: no se puede cambiar la finca, el día ni el tipo. Cancela la jornada y crea otra.']);
                }
                if ($cambiaDia && $evento->fecha_inicio->isBefore(today())) {
                    throw ValidationException::withMessages(['fecha_inicio' => 'La fecha no puede ser anterior a hoy.']);
                }
                $this->fincaPropia($request, $evento->id_finca);
                $this->sinRepetir($evento->id_finca, $evento->fecha_inicio, $evento->tipo, $evento->id);
                if (! isset($datos['fecha_fin'])) {
                    $evento->fecha_fin = $evento->fecha_inicio;
                }
            }

            if ($evento->plazas_max < $ocupadas) {
                throw ValidationException::withMessages(['plazas_max' => "Ya hay {$ocupadas} plazas reservadas."]);
            }
            if ($evento->isDirty('estado') && $evento->estado === 'cancelado' && $ocupadas > 0) {
                throw ValidationException::withMessages(['estado' => 'Hay reservas: usa "Cancelar jornada" para avisar a los clientes.']);
            }

            // Guardarla desde el panel es publicarla, aunque naciera de una petición.
            $evento->a_peticion = false;
            $cambian = $evento->isDirty(Evento::CONDICIONES) && ! $evento->fecha_inicio->isBefore(today());
            $evento->save();

            return [$evento, $cambian ? $evento->reservas()->whereIn('estado', ['pendiente', 'confirmada'])->get() : collect()];
        });
        $avisar->each->avisar('condiciones');

        return response()->json($evento);
    }

    /** Suspende la jornada, cancela sus reservas y avisa a cada cliente. */
    public function cancelar(Request $request, string $id)
    {
        [$evento, $reservas] = DB::transaction(function () use ($request, $id) {
            $evento = Evento::de($request->user())->lockForUpdate()->findOrFail($id);
            if ($evento->fecha_inicio->isBefore(today())) {
                throw ValidationException::withMessages(['estado' => 'Esa jornada ya se ha celebrado.']);
            }

            $evento->update(['estado' => 'cancelado']);
            $reservas = $evento->reservas()->whereIn('estado', ['pendiente', 'confirmada'])->get();
            $reservas->each->cancelar('finca');

            return [$evento, $reservas];
        });
        $reservas->each->avisar('cancelada');

        return response()->json(['evento' => $evento, 'reservas_canceladas' => $reservas->count()]);
    }

    /** Lista para el día de la jornada: quién viene, con qué documentación, qué debe y en qué puesto. */
    public function asistentes(Request $request, string $id)
    {
        $evento = Evento::de($request->user())->with('finca')->findOrFail($id);
        $reservas = $evento->reservas()->with('usuario')->whereIn('estado', ['confirmada', 'completada'])->orderBy('id')->get();

        return response()->json([
            'evento' => $evento,
            'reservas' => $reservas->map(fn (Reserva $r) => [
                'id' => $r->id,
                'cliente' => $r->nombreCliente(),
                'telefono' => $r->usuario?->telefono ?? $r->telefono_cliente,
                'personas' => $r->numero_personas,
                'precio_total' => $r->precio_total,
                'pagado' => $r->pagado,
                'asistentes' => $r->asistentes ?? [],
                'puestos' => $r->puestos ?? [],
            ]),
        ]);
    }

    /** Reparte los puestos al azar entre las personas con reserva confirmada. Repetirlo borra el sorteo anterior. */
    public function sortear(Request $request, string $id)
    {
        $datos = $request->validate([
            'puestos' => 'required|array|min:1|max:500',
            'puestos.*' => 'required|string|max:60|distinct',
        ]);

        DB::transaction(function () use ($request, $id, $datos) {
            $evento = Evento::de($request->user())->lockForUpdate()->findOrFail($id);
            $reservas = $evento->reservas()->where('estado', 'confirmada')->get();
            $personas = $reservas->sum('numero_personas');

            if ($personas === 0) {
                throw ValidationException::withMessages(['puestos' => 'Todavía no hay reservas confirmadas.']);
            }
            if (count($datos['puestos']) < $personas) {
                throw ValidationException::withMessages(['puestos' => "Hacen falta al menos {$personas} puestos, uno por persona."]);
            }

            $bolsa = collect($datos['puestos'])->shuffle();
            foreach ($reservas as $reserva) {
                $reserva->update(['puestos' => $bolsa->splice(0, $reserva->numero_personas)->values()->all()]);
            }
        });

        return $this->asistentes($request, $id);
    }

    public function destroy(Request $request, string $id)
    {
        DB::transaction(function () use ($request, $id) {
            $evento = Evento::de($request->user())->lockForUpdate()->findOrFail($id);

            // Borrarla se llevaría por delante el historial de los clientes.
            if ($evento->reservas()->exists()) {
                throw ValidationException::withMessages(['id' => 'Esta jornada tiene reservas: cancélala en lugar de eliminarla.']);
            }
            $evento->delete();
        });

        return response()->json(['message' => 'Jornada eliminada']);
    }

    /** Se bloquea la finca, igual que al reservar, para que no nazcan dos jornadas iguales a la vez. */
    private function fincaPropia(Request $request, int $id): Finca
    {
        $finca = Finca::lockForUpdate()->findOrFail($id);
        abort_unless($request->user()->isAdmin() || $finca->id_propietario === $request->user()->id, 403, 'Esa finca no es tuya.');

        return $finca;
    }

    private function sinRepetir(int $finca, mixed $fecha, string $tipo, ?int $salvo = null): void
    {
        $repetida = Evento::where('id_finca', $finca)->whereDate('fecha_inicio', $fecha)->where('tipo', $tipo)
            ->when($salvo, fn ($q) => $q->whereKeyNot($salvo))
            ->exists();

        if ($repetida) {
            throw ValidationException::withMessages(['fecha_inicio' => self::REPETIDA]);
        }
    }
}
