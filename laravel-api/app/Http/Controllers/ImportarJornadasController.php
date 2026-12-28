<?php

namespace App\Http\Controllers;

use App\Models\Evento;
use App\Models\Finca;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

/**
 * Publica de una vez la temporada que el organizador trae en su Excel. Con "comprobar" hace lo mismo y lo deshace:
 * así la revisión y la publicación nunca dan resultados distintos.
 */
class ImportarJornadasController extends Controller
{
    private const REGLAS = [
        'finca' => 'required|string|max:255',
        'ubicacion' => 'nullable|string|max:255',
        'fecha' => 'required|date_format:Y-m-d',
        'tipo' => 'required|in:monteria,rececho,visita',
        'precio' => 'required|numeric|min:0|max:99999',
        'plazas_max' => 'required|integer|min:1|max:500',
        'detalles' => 'nullable|string|max:2000',
    ] + EventoController::REGLAS_FICHA;

    private const MENSAJES = [
        'finca.required' => 'Falta el nombre de la finca.',
        'fecha.*' => 'Falta la fecha.',
        'tipo.*' => 'Elige montería, rececho o visita.',
        'precio.*' => 'Falta el precio.',
        'plazas_max.*' => 'Faltan los puestos (de 1 a 500).',
    ];

    /** Fincas del organizador por su nombre simplificado. */
    private Collection $fincas;

    public function __invoke(Request $request)
    {
        $datos = $request->validate([
            'comprobar' => 'sometimes|boolean',
            'jornadas' => 'required|array|min:1|max:200',
            'jornadas.*' => 'required|array',
        ]);

        DB::beginTransaction();
        try {
            // Dos envíos a la vez darían de alta la misma finca dos veces.
            $usuario = User::lockForUpdate()->findOrFail($request->user()->id);
            $this->fincas = $usuario->fincas()->orderByDesc('id')->lockForUpdate()->get()
                ->keyBy(fn (Finca $f) => self::clave($f->nombre));

            $filas = array_map(fn (array $fila) => $this->publicar($usuario, $fila), array_values($datos['jornadas']));
            $listas = count(array_filter($filas, fn (array $f) => $f['estado'] === 'lista'));

            $guardar = ! ($datos['comprobar'] ?? false) && $listas === count($filas);
            $guardar ? DB::commit() : DB::rollBack();
        } catch (\Throwable $e) {
            DB::rollBack();
            throw $e;
        }

        if ($guardar) {
            return response()->json(['publicadas' => $listas], 201);
        }

        return ($datos['comprobar'] ?? false)
            ? response()->json(['filas' => $filas])
            : response()->json(['message' => 'Hay jornadas por revisar. No se ha publicado ninguna.', 'filas' => $filas], 422);
    }

    /** @return array{estado: string, finca_nueva: bool, errores: list<string>} */
    private function publicar(User $usuario, array $fila): array
    {
        $validador = Validator::make($fila, self::REGLAS, self::MENSAJES);
        $errores = $validador->errors()->all();
        $finca = is_string($fila['finca'] ?? null) ? $this->fincas->get(self::clave($fila['finca'])) : null;

        if (! $finca && ! $validador->errors()->has('finca') && blank($fila['ubicacion'] ?? null)) {
            $errores[] = 'La finca es nueva: escribe su provincia.';
        }
        if ($finca && $finca->estado !== 'activa') {
            $errores[] = 'Esa finca está pausada. Actívala en Fincas.';
        }

        $nueva = ! $finca || $finca->wasRecentlyCreated;
        if (! $validador->errors()->has('fecha') && $fila['fecha'] < today()->toDateString()) {
            return ['estado' => 'pasada', 'finca_nueva' => false, 'errores' => []];
        }
        if ($errores) {
            return ['estado' => 'error', 'finca_nueva' => $nueva, 'errores' => $errores];
        }

        $datos = $validador->validated();
        if ($finca?->eventos()->whereDate('fecha_inicio', $datos['fecha'])->where('tipo', $datos['tipo'])->exists()) {
            return ['estado' => 'repetida', 'finca_nueva' => $nueva, 'errores' => []];
        }

        $finca ??= $this->nuevaFinca($usuario, $datos);
        if ($finca->wasRecentlyCreated && ! empty($datos['especies'])) {
            $finca->update(['especies' => array_values(array_unique([...$finca->especies ?? [], ...$datos['especies']]))]);
        }

        $titulo = Evento::NOMBRES[$datos['tipo']]." en {$finca->nombre}";
        $finca->eventos()->create([
            ...array_intersect_key($datos, EventoController::REGLAS_FICHA),
            'tipo' => $datos['tipo'],
            'titulo' => $titulo,
            'descripcion' => ($datos['detalles'] ?? null) ?: $titulo,
            'fecha_inicio' => $datos['fecha'],
            'fecha_fin' => $datos['fecha'],
            'precio' => $datos['precio'],
            'plazas_max' => $datos['plazas_max'],
            'estado' => 'activo',
        ]);

        return ['estado' => 'lista', 'finca_nueva' => $nueva, 'errores' => []];
    }

    /** Con la misma señal, cancelación y forma de pago que la última finca que dio de alta. */
    private function nuevaFinca(User $usuario, array $datos): Finca
    {
        $condiciones = $this->fincas->sortByDesc('id')->first()
            ?->only(['senal_porcentaje', 'dias_cancelacion', 'instrucciones_pago']) ?? [];

        $finca = $usuario->fincas()->create($condiciones + [
            'nombre' => $datos['finca'],
            'ubicacion' => $datos['ubicacion'],
            'precio_base' => $datos['precio'],
            'capacidad' => $datos['plazas_max'],
            'estado' => 'activa',
            // Quien trae un calendario cerrado no espera que le pidan otros días.
            'admite_peticiones' => false,
        ]);
        $this->fincas->put(self::clave($finca->nombre), $finca);

        return $finca;
    }

    /** «Peña  Escrita» y «PEÑA ESCRITA» son la misma finca. */
    private static function clave(string $nombre): string
    {
        return Str::of($nombre)->ascii()->lower()->squish()->toString();
    }
}
