<?php

namespace App\Http\Controllers;

use App\Models\Evento;
use App\Models\Finca;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;

class FincaController extends Controller
{
    // Se aceptan también los nombres antiguos; el modelo Finca los convierte.
    private const REGLA_ESTADO = 'in:activa,pausada,inactiva,activo,inactivo';

    private const CON_RESERVAS = 'Hay reservas por delante. Cancela antes esas jornadas o pausa la finca.';

    /** El punto del mapa va completo o no va: media coordenada no sirve. */
    private const REGLAS_COORDENADAS = [
        'latitud'  => 'nullable|required_with:longitud|numeric|between:-90,90',
        'longitud' => 'nullable|required_with:latitud|numeric|between:-180,180',
    ];

    /** Señal, cancelación y pago: las decide cada organizador. */
    private const REGLAS_CONDICIONES = [
        'senal_porcentaje'   => 'sometimes|required|integer|between:0,100',
        'dias_cancelacion'   => 'sometimes|required|integer|between:0,365',
        'instrucciones_pago' => 'nullable|string|max:500',
        'admite_peticiones'  => 'sometimes|required|boolean',
    ];

    private const REGLAS_MI_FINCA = self::REGLAS_COORDENADAS + [
        'nombre'      => 'sometimes|required|string|max:255',
        'descripcion' => 'nullable|string',
        'ubicacion'   => 'nullable|string|max:255',
        'extension'   => 'nullable|numeric|min:0',
        'superficie'  => 'nullable|numeric|min:0',
        'capacidad'   => 'nullable|integer|min:0|max:500',
        'precio_base' => 'nullable|numeric|min:0',
        'precio_dia'  => 'nullable|numeric|min:0',
        'normas'      => 'nullable|string',
        'estado'      => 'nullable|' . self::REGLA_ESTADO,
    ] + self::REGLAS_CONDICIONES;

    /** Comprueba el contenido real de cada archivo, no solo su extensión. */
    private function _validarImagenes(Request $request): void
    {
        if (! $request->hasFile('imagenes')) {
            return;
        }

        Validator::make(
            ['imagenes' => Arr::wrap($request->file('imagenes'))],
            [
                'imagenes'   => 'array|max:10',
                'imagenes.*' => 'image|mimes:jpg,jpeg,png,webp|max:8192',
            ],
            [
                'imagenes.max'     => 'Puedes subir como máximo 10 fotos a la vez.',
                'imagenes.*.image' => 'Las fotos deben ser JPG, PNG o WebP.',
                'imagenes.*.mimes' => 'Las fotos deben ser JPG, PNG o WebP.',
                'imagenes.*.max'   => 'Cada foto puede ocupar como máximo 8 MB.',
            ]
        )->validate();
    }

    private function _respuestaInvalida(\Illuminate\Validation\ValidationException $e)
    {
        return response()->json(['message' => $e->getMessage(), 'errors' => $e->errors()], 422);
    }

    /** Patrón LIKE en el que % y _ se buscan como texto normal. */
    private function _contiene(string $texto): string
    {
        return '%' . str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $texto) . '%';
    }

    private function _withRatings($query)
    {
        return $query->selectRaw("
            fincas.*,
            IFNULL((
                SELECT AVG(v.puntuacion)
                FROM valoracions v
                JOIN reservas r ON v.id_reserva = r.id
                JOIN eventos e  ON r.id_evento  = e.id
                WHERE e.id_finca = fincas.id
            ), 0) AS valoracion_avg,
            (
                SELECT COUNT(v.id)
                FROM valoracions v
                JOIN reservas r ON v.id_reserva = r.id
                JOIN eventos e  ON r.id_evento  = e.id
                WHERE e.id_finca = fincas.id
            ) AS valoracion_count
        ");
    }

    public function index(Request $request)
    {
        $filtros = $request->validate([
            'search'    => 'nullable|string|max:100',
            'provincia' => 'nullable|string|max:100',
            'per_page'  => 'nullable|integer|min:1|max:100',
        ]);

        try {
            // Los tipos con jornadas por delante permiten filtrar el catálogo por montería, rececho o visita.
            $consulta = $this->_withRatings(Finca::query())->selectRaw(
                "(SELECT GROUP_CONCAT(DISTINCT e.tipo) FROM eventos e
                  WHERE e.id_finca = fincas.id AND e.estado = 'activo' AND (e.a_peticion = 0 OR EXISTS (SELECT 1 FROM reservas rp WHERE rp.id_evento = e.id AND rp.estado = 'confirmada')) AND e.fecha_inicio >= ?) AS tipos_proximos",
                [today()->toDateString()]
            );

            // El catálogo público solo muestra fincas activas; el panel de administración, todas.
            if (! $request->user('sanctum')?->isAdmin()) {
                $consulta->where('estado', 'activa');
            }

            if ($texto = $filtros['search'] ?? null) {
                $consulta->where(fn ($q) => $q
                    ->whereRaw("nombre LIKE ? ESCAPE '!'", [$this->_contiene($texto)])
                    ->orWhereRaw("ubicacion LIKE ? ESCAPE '!'", [$this->_contiene($texto)]));
            }

            if ($provincia = $filtros['provincia'] ?? null) {
                $consulta->whereRaw("ubicacion LIKE ? ESCAPE '!'", [$this->_contiene($provincia)]);
            }

            $fincas = $consulta->orderBy('id')->paginate($filtros['per_page'] ?? 15)->withQueryString();

            if ($request->user('sanctum')?->isAdmin()) {
                $fincas->getCollection()->makeVisible('instrucciones_pago');
            }

            return response()->json($fincas);
        } catch (\Exception $e) {
            return response()->json(['error' => 'Error al obtener fincas'], 500);
        }
    }

    public function store(Request $request)
    {
        try {
            $validated = $request->validate([
                'id_propietario' => 'required|exists:users,id',
                'nombre' => 'required|string|max:255',
                'ubicacion' => 'required|string|max:255',
                'extension' => 'required|numeric',
                'descripcion' => 'required|string',
                'precio_base' => 'nullable|numeric|min:0',
                'imagenes' => 'nullable|string',
                'estado' => 'required|' . self::REGLA_ESTADO,
            ] + self::REGLAS_COORDENADAS + self::REGLAS_CONDICIONES);

            $finca = Finca::create($validated);
            return response()->json($finca, 201);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json(['errors' => $e->errors()], 422);
        } catch (\Exception $e) {
            return response()->json(['error' => 'Error al crear finca'], 500);
        }
    }

    public function show(string $id)
    {
        try {
            $finca = $this->_withRatings(Finca::query())->with('propietario')->findOrFail($id);
            $organizador = ['id' => $finca->propietario->id, 'nombre' => $finca->propietario->nombrePublico()];
            // Del dueño solo sale el nombre: el resto de su cuenta no es público.
            return response()->json($finca->unsetRelation('propietario')->toArray() + ['organizador' => $organizador]);
        } catch (\Exception $e) {
            return response()->json(['error' => 'Finca no encontrada'], 404);
        }
    }

    

    /** Jornadas abiertas de una finca, con las plazas que quedan. No expone quién ha reservado. */
    public function jornadasFinca(string $id)
    {
        $finca = Finca::where('estado', 'activa')->findOrFail($id);

        return response()->json(
            Evento::publicas()->with('finca')->where('id_finca', $finca->id)->get()->map(fn (Evento $e) => $e->resumen())
        );
    }

    public function resenasFinca(string $id)
    {
        try {
            $resenas = DB::table('valoracions as v')
                ->join('reservas as r', 'v.id_reserva', '=', 'r.id')
                ->join('eventos as e', 'r.id_evento', '=', 'e.id')
                ->join('users as u', 'v.id_usuario', '=', 'u.id')
                ->where('e.id_finca', $id)
                ->orderBy('v.created_at', 'desc')
                ->select(
                    'v.id',
                    'v.puntuacion',
                    'v.comentario',
                    'v.fecha_valoracion',
                    'v.created_at',
                    'u.name as usuario_nombre'
                )
                ->get();

            return response()->json($resenas);
        } catch (\Exception $e) {
            return response()->json(['error' => 'Error al obtener reseñas'], 500);
        }
    }

    public function update(Request $request, string $id)
    {
        try {
            $finca = Finca::findOrFail($id);

            $validated = $request->validate([
                'id_propietario' => 'sometimes|exists:users,id',
                'nombre'         => 'sometimes|string|max:255',
                'ubicacion'      => 'sometimes|string|max:255',
                'extension'      => 'sometimes|numeric',
                'descripcion'    => 'sometimes|string',
                'precio_base'    => 'sometimes|numeric|min:0',
                'imagenes'       => 'nullable',
                'estado'         => 'sometimes|' . self::REGLA_ESTADO,
            ] + self::REGLAS_COORDENADAS + self::REGLAS_CONDICIONES);

            $finca->update($validated);
            return response()->json($finca);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json(['errors' => $e->errors()], 422);
        } catch (\Exception $e) {
            report($e);
            return response()->json(['error' => 'Error al actualizar finca'], 500);
        }
    }

    public function destroy(string $id)
    {
        try {
            $finca = Finca::findOrFail($id);
            if ($finca->tieneReservasPorDelante()) {
                return response()->json(['message' => self::CON_RESERVAS], 422);
            }
            $finca->delete();
            return response()->json(['message' => 'Finca eliminada correctamente'], 200);
        } catch (\Exception $e) {
            return response()->json(['error' => 'Error al eliminar finca'], 500);
        }
    }

    

    public function misFincas(Request $request)
    {
        try {
            $fincas = $this->_withRatings(Finca::query())
                ->where('id_propietario', $request->user()->id)
                ->withCount('eventos as total_eventos')
                ->get()
                ->makeVisible('instrucciones_pago');
            return response()->json($fincas);
        } catch (\Exception $e) {
            report($e);
            return response()->json(['error' => 'Error al obtener mis fincas'], 500);
        }
    }

    

    public function storeMiFinca(Request $request)
    {
        try {
            $request->validate(['nombre' => 'required|string|max:255'] + self::REGLAS_MI_FINCA);
            $this->_validarImagenes($request);

            
            $ubicacion = $request->input('ubicacion')
                ?? trim(($request->input('localidad', '') . ', ' . $request->input('provincia', '')), ', ');

            $especiesRaw  = $request->input('especies');
            $serviciosRaw = $request->input('servicios');
            $normasRaw    = $request->input('normas', '');

            
            $imagenUrls = [];
            if ($request->hasFile('imagenes')) {
                foreach (Arr::wrap($request->file('imagenes')) as $file) {
                    $path = $file->store('fincas', 'public');
                    $imagenUrls[] = '/storage/' . $path;
                }
            } else {
                $imagenUrls = $this->_processImagenes($request->input('imagenes')) ?? [];
            }

            $finca = Finca::create([
                'id_propietario' => $request->user()->id,
                'nombre'         => $request->input('nombre'),
                'ubicacion'      => $ubicacion,
                'latitud'        => $request->input('latitud'),
                'longitud'       => $request->input('longitud'),
                'extension'      => $request->input('extension') ?? $request->input('superficie', 0),
                'capacidad'      => $request->integer('capacidad') ?: null,
                'descripcion'    => $request->input('descripcion', ''),
                'precio_base'    => $request->input('precio_base') ?? $request->input('precio_dia', 0),
                'imagenes'       => !empty($imagenUrls) ? $imagenUrls : null,
                'especies'       => $this->_processList($especiesRaw),
                'servicios'      => $this->_processList($serviciosRaw),
                'normas'         => $normasRaw,
                'estado'         => $request->input('estado', 'activa'),
            ] + $request->only(array_keys(self::REGLAS_CONDICIONES)));
            $finca->refresh()->makeVisible('instrucciones_pago');

            return response()->json([
                'finca'   => $finca,
                'message' => 'Finca creada correctamente',
            ], 201);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return $this->_respuestaInvalida($e);
        } catch (\Exception $e) {
            report($e);
            return response()->json(['error' => 'Error al crear la finca'], 500);
        }
    }

    

    public function updateMiFinca(Request $request, string $id)
    {
        try {
            $finca = Finca::where('id', $id)
                ->where('id_propietario', $request->user()->id)
                ->firstOrFail();

            $request->validate(self::REGLAS_MI_FINCA);
            $this->_validarImagenes($request);

            $data = $request->only(array_keys(self::REGLAS_CONDICIONES));

            if ($request->has('nombre'))       $data['nombre']       = $request->input('nombre');
            if ($request->has('descripcion'))  $data['descripcion']  = $request->input('descripcion');
            if ($request->has('ubicacion'))    $data['ubicacion']    = $request->input('ubicacion');
            if ($request->has(['latitud', 'longitud'])) {
                $data['latitud']  = $request->input('latitud');
                $data['longitud'] = $request->input('longitud');
            }
            if ($request->has('extension') || $request->has('superficie')) {
                $data['extension'] = $request->input('extension') ?? $request->input('superficie');
            }
            if ($request->has('capacidad'))    $data['capacidad']    = $request->integer('capacidad') ?: null;
            if ($request->has('precio_base') || $request->has('precio_dia')) {
                $data['precio_base'] = $request->input('precio_base') ?? $request->input('precio_dia');
            }
            if ($request->has('especies'))     $data['especies']     = $this->_processList($request->input('especies'));
            if ($request->has('servicios'))    $data['servicios']    = $this->_processList($request->input('servicios'));
            if ($request->has('normas'))       $data['normas']       = $request->input('normas');
            if ($request->hasFile('imagenes')) {
                
                $existing = is_array($finca->imagenes) ? $finca->imagenes : [];
                $urls = $existing;
                foreach (Arr::wrap($request->file('imagenes')) as $file) {
                    $path = $file->store('fincas', 'public');
                    $urls[] = '/storage/' . $path;
                }
                $data['imagenes'] = $urls;
            } elseif ($request->has('imagenes')) {
                $data['imagenes'] = $this->_processImagenes($request->input('imagenes'));
            }
            if ($request->has('estado'))       $data['estado']       = $request->input('estado');

            $finca->update($data);
            $finca->refresh()->makeVisible('instrucciones_pago');

            return response()->json(['finca' => $finca, 'message' => 'Finca actualizada correctamente']);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json(['error' => 'Finca no encontrada o no tienes permiso'], 404);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return $this->_respuestaInvalida($e);
        } catch (\Exception $e) {
            report($e);
            return response()->json(['error' => 'Error al actualizar la finca'], 500);
        }
    }

    

    public function eliminarMiFinca(Request $request, string $id)
    {
        try {
            $finca = Finca::where('id', $id)
                ->where('id_propietario', $request->user()->id)
                ->firstOrFail();

            if ($finca->tieneReservasPorDelante()) {
                return response()->json(['message' => self::CON_RESERVAS], 422);
            }
            $finca->delete();

            return response()->json(['message' => 'Finca eliminada correctamente'], 200);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json(['error' => 'Finca no encontrada o no tienes permiso'], 404);
        } catch (\Exception $e) {
            report($e);
            return response()->json(['error' => 'Error al eliminar la finca'], 500);
        }
    }

    
    private function _processImagenes($imagenes): ?array
    {
        if (is_array($imagenes)) return $imagenes;
        if (is_string($imagenes) && $imagenes !== '') {
            return array_map('trim', explode(',', $imagenes));
        }
        return null;
    }

    

    public function cambiarEstadoFinca(Request $request, string $id)
    {
        try {
            $finca = Finca::where('id', $id)
                ->where('id_propietario', $request->user()->id)
                ->firstOrFail();

            $request->validate(['estado' => self::REGLAS_MI_FINCA['estado']]);
            $estado = $request->input('estado') ?? 'activa';
            $finca->update(['estado' => $estado]);
            $finca->refresh();

            return response()->json(['finca' => $finca, 'message' => 'Estado actualizado']);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException) {
            return response()->json(['error' => 'Finca no encontrada o no tienes permiso'], 404);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return $this->_respuestaInvalida($e);
        } catch (\Exception $e) {
            report($e);
            return response()->json(['error' => 'Error al cambiar estado'], 500);
        }
    }

    
    private function _processList($value): ?array
    {
        if (is_array($value)) return array_filter(array_map('trim', $value));
        if (is_string($value) && $value !== '') {
            return array_values(array_filter(array_map('trim', explode(',', $value))));
        }
        return null;
    }
}
