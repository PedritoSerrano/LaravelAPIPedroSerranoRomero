<?php

namespace App\Http\Controllers;

use App\Models\Finca;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;

class FincaController extends Controller
{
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

    public function index()
    {
        try {
            $fincas = $this->_withRatings(Finca::query())->paginate(15);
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
                'estado' => 'required|string|max:255'
            ]);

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
            $finca = $this->_withRatings(Finca::query())->findOrFail($id);
            return response()->json($finca);
        } catch (\Exception $e) {
            return response()->json(['error' => 'Finca no encontrada'], 404);
        }
    }

    /**
     * GET /api/fincas/{id}/resenas
     * Devuelve todas las reseñas de una finca específica.
     */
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
                'estado'         => 'sometimes|string|max:255',
            ]);

            $finca->update($validated);
            return response()->json($finca);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json(['errors' => $e->errors()], 422);
        } catch (\Exception $e) {
            return response()->json(['error' => 'Error al actualizar finca', 'detail' => $e->getMessage()], 500);
        }
    }

    public function destroy(string $id)
    {
        try {
            $finca = Finca::findOrFail($id);
            $finca->delete();
            return response()->json(['message' => 'Finca eliminada correctamente'], 200);
        } catch (\Exception $e) {
            return response()->json(['error' => 'Error al eliminar finca'], 500);
        }
    }

    /**
     * GET /api/mis-fincas
     * Devuelve las fincas del propietario autenticado.
     */
    public function misFincas(Request $request)
    {
        try {
            $fincas = Finca::where('id_propietario', $request->user()->id)
                ->withCount('eventos as total_eventos')
                ->get();
            return response()->json($fincas);
        } catch (\Exception $e) {
            return response()->json(['error' => 'Error al obtener mis fincas', 'detail' => $e->getMessage()], 500);
        }
    }

    /**
     * POST /api/mis-fincas
     * Crea una nueva finca para el propietario autenticado.
     * Acepta los campos que envía la app Flutter (superficie, precio_dia, etc.)
     * y los mapea a los campos reales de la base de datos.
     */
    public function storeMiFinca(Request $request)
    {
        try {
            $request->validate([
                'nombre'      => 'required|string|max:255',
                'descripcion' => 'nullable|string',
            ]);

            // Map Flutter field names to DB column names
            $ubicacion = $request->input('ubicacion')
                ?? trim(($request->input('localidad', '') . ', ' . $request->input('provincia', '')), ', ');

            $especiesRaw  = $request->input('especies');
            $serviciosRaw = $request->input('servicios');
            $normasRaw    = $request->input('normas', '');

            // Handle file uploads OR plain string/array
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
                'extension'      => $request->input('extension') ?? $request->input('superficie', 0),
                'descripcion'    => $request->input('descripcion', ''),
                'precio_base'    => $request->input('precio_base') ?? $request->input('precio_dia', 0),
                'imagenes'       => !empty($imagenUrls) ? $imagenUrls : null,
                'especies'       => $this->_processList($especiesRaw),
                'servicios'      => $this->_processList($serviciosRaw),
                'normas'         => $normasRaw,
                'estado'         => $request->input('estado', 'activa'),
            ]);

            return response()->json([
                'finca'   => $finca,
                'message' => 'Finca creada correctamente',
                // Debug: muestra exactamente lo que llegó al servidor
                '_debug_received' => [
                    'especies_raw'  => $especiesRaw,
                    'servicios_raw' => $serviciosRaw,
                    'normas_raw'    => $normasRaw,
                    'all_keys'      => array_keys($request->all()),
                ],
            ], 201);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json(['errors' => $e->errors()], 422);
        } catch (\Exception $e) {
            return response()->json(['error' => 'Error al crear la finca', 'detail' => $e->getMessage()], 500);
        }
    }

    /**
     * PATCH /api/mis-fincas/{id}
     * Actualiza los campos de una finca del propietario autenticado.
     * Útil para añadir especies/servicios/normas a fincas creadas antes de la migración.
     */
    public function updateMiFinca(Request $request, string $id)
    {
        try {
            $finca = Finca::where('id', $id)
                ->where('id_propietario', $request->user()->id)
                ->firstOrFail();

            $data = [];

            if ($request->has('nombre'))       $data['nombre']       = $request->input('nombre');
            if ($request->has('descripcion'))  $data['descripcion']  = $request->input('descripcion');
            if ($request->has('ubicacion'))    $data['ubicacion']    = $request->input('ubicacion');
            if ($request->has('extension') || $request->has('superficie')) {
                $data['extension'] = $request->input('extension') ?? $request->input('superficie');
            }
            if ($request->has('precio_base') || $request->has('precio_dia')) {
                $data['precio_base'] = $request->input('precio_base') ?? $request->input('precio_dia');
            }
            if ($request->has('especies'))     $data['especies']     = $this->_processList($request->input('especies'));
            if ($request->has('servicios'))    $data['servicios']    = $this->_processList($request->input('servicios'));
            if ($request->has('normas'))       $data['normas']       = $request->input('normas');
            if ($request->hasFile('imagenes')) {
                // APPEND new files to the existing imagenes array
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
            $finca->refresh();

            return response()->json(['finca' => $finca, 'message' => 'Finca actualizada correctamente']);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json(['error' => 'Finca no encontrada o no tienes permiso'], 404);
        } catch (\Exception $e) {
            return response()->json(['error' => 'Error al actualizar la finca', 'detail' => $e->getMessage()], 500);
        }
    }

    /**
     * DELETE /api/mis-fincas/{id}
     * Elimina una finca del propietario autenticado.
     */
    public function eliminarMiFinca(Request $request, string $id)
    {
        try {
            $finca = Finca::where('id', $id)
                ->where('id_propietario', $request->user()->id)
                ->firstOrFail();

            $finca->delete();

            return response()->json(['message' => 'Finca eliminada correctamente'], 200);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json(['error' => 'Finca no encontrada o no tienes permiso'], 404);
        } catch (\Exception $e) {
            return response()->json(['error' => 'Error al eliminar la finca', 'detail' => $e->getMessage()], 500);
        }
    }

    /** Normaliza el campo imagenes: acepta array, string CSV, o null. */
    private function _processImagenes($imagenes): ?array
    {
        if (is_array($imagenes)) return $imagenes;
        if (is_string($imagenes) && $imagenes !== '') {
            return array_map('trim', explode(',', $imagenes));
        }
        return null;
    }

    /**
     * PATCH /api/mis-fincas/{id}/estado
     * Cambia el estado (activa / pausada / inactiva) de una finca del propietario.
     */
    public function cambiarEstadoFinca(Request $request, string $id)
    {
        try {
            $finca = Finca::where('id', $id)
                ->where('id_propietario', $request->user()->id)
                ->firstOrFail();

            $estado = $request->input('estado', 'activa');
            $finca->update(['estado' => $estado]);
            $finca->refresh();

            return response()->json(['finca' => $finca, 'message' => 'Estado actualizado']);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException) {
            return response()->json(['error' => 'Finca no encontrada o no tienes permiso'], 404);
        } catch (\Exception $e) {
            return response()->json(['error' => 'Error al cambiar estado', 'detail' => $e->getMessage()], 500);
        }
    }

    /** Normaliza un campo lista (especies/servicios): acepta array, string CSV, o null. */
    private function _processList($value): ?array
    {
        if (is_array($value)) return array_filter(array_map('trim', $value));
        if (is_string($value) && $value !== '') {
            return array_values(array_filter(array_map('trim', explode(',', $value))));
        }
        return null;
    }
}
