<?php

namespace App\Http\Controllers;

use App\Models\Evento;
use Illuminate\Http\Request;

class EventoController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        try {
            $eventos = Evento::paginate(15);
            return response()->json($eventos, 200);
        } catch (\Exception $e) {
            return response()->json(['error' => 'Error al obtener eventos', 'message' => $e->getMessage()], 500);
        }
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        try {
            $validated = $request->validate([
                'id_finca' => 'required|exists:fincas,id',
                'tipo' => 'required|string|max:255',
                'título' => 'required|string|max:255',
                'descripción' => 'required|string',
                'fecha_inicio' => 'required|date',
                'fecha_fin' => 'required|date|after_or_equal:fecha_inicio',
                'precio' => 'required|numeric|min:0',
                'plazas_max' => 'required|integer|min:1',
                'estado' => 'required|string|max:255',
            ]);

            $evento = Evento::create($validated);
            return response()->json($evento, 201);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json(['error' => 'Validación fallida', 'messages' => $e->errors()], 422);
        } catch (\Exception $e) {
            return response()->json(['error' => 'Error al crear evento', 'message' => $e->getMessage()], 500);
        }
    }

    /**
     * Display the specified resource.
     */
    public function show($id)
    {
        try {
            $evento = Evento::findOrFail($id);
            return response()->json($evento, 200);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json(['error' => 'Evento no encontrado'], 404);
        } catch (\Exception $e) {
            return response()->json(['error' => 'Error al obtener evento', 'message' => $e->getMessage()], 500);
        }
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, $id)
    {
        try {
            $evento = Evento::findOrFail($id);

            $validated = $request->validate([
                'id_finca' => 'sometimes|exists:fincas,id',
                'tipo' => 'sometimes|string|max:255',
                'título' => 'sometimes|string|max:255',
                'descripción' => 'sometimes|string',
                'fecha_inicio' => 'sometimes|date',
                'fecha_fin' => 'sometimes|date|after_or_equal:fecha_inicio',
                'precio' => 'sometimes|numeric|min:0',
                'plazas_max' => 'sometimes|integer|min:1',
                'estado' => 'sometimes|string|max:255',
            ]);

            $evento->update($validated);
            return response()->json($evento, 200);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json(['error' => 'Evento no encontrado'], 404);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json(['error' => 'Validación fallida', 'messages' => $e->errors()], 422);
        } catch (\Exception $e) {
            return response()->json(['error' => 'Error al actualizar evento', 'message' => $e->getMessage()], 500);
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy($id)
    {
        try {
            $evento = Evento::findOrFail($id);
            $evento->delete();
            return response()->json(['message' => 'Evento eliminado correctamente'], 200);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json(['error' => 'Evento no encontrado'], 404);
        } catch (\Exception $e) {
            return response()->json(['error' => 'Error al eliminar evento', 'message' => $e->getMessage()], 500);
        }
    }
}
