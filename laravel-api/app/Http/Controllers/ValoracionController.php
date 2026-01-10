<?php

namespace App\Http\Controllers;

use App\Models\Valoracion;
use Illuminate\Http\Request;

class ValoracionController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        try {
            $valoraciones = Valoracion::paginate(15);
            return response()->json($valoraciones, 200);
        } catch (\Exception $e) {
            return response()->json(['error' => 'Error al obtener valoraciones', 'message' => $e->getMessage()], 500);
        }
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        try {
            $validated = $request->validate([
                'id_reserva' => 'required|exists:reservas,id',
                'id_usuario' => 'required|exists:usuarios,id',
                'puntuación' => 'required|integer|min:1|max:5',
                'comentario' => 'nullable|string',
                'fecha_valoración' => 'required|date',
            ]);

            $valoracion = Valoracion::create($validated);
            return response()->json($valoracion, 201);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json(['error' => 'Validación fallida', 'messages' => $e->errors()], 422);
        } catch (\Exception $e) {
            return response()->json(['error' => 'Error al crear valoración', 'message' => $e->getMessage()], 500);
        }
    }

    /**
     * Display the specified resource.
     */
    public function show($id)
    {
        try {
            $valoracion = Valoracion::findOrFail($id);
            return response()->json($valoracion, 200);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json(['error' => 'Valoración no encontrada'], 404);
        } catch (\Exception $e) {
            return response()->json(['error' => 'Error al obtener valoración', 'message' => $e->getMessage()], 500);
        }
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, $id)
    {
        try {
            $valoracion = Valoracion::findOrFail($id);

            $validated = $request->validate([
                'id_reserva' => 'sometimes|exists:reservas,id',
                'id_usuario' => 'sometimes|exists:usuarios,id',
                'puntuación' => 'sometimes|integer|min:1|max:5',
                'comentario' => 'nullable|string',
                'fecha_valoración' => 'sometimes|date',
            ]);

            $valoracion->update($validated);
            return response()->json($valoracion, 200);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json(['error' => 'Valoración no encontrada'], 404);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json(['error' => 'Validación fallida', 'messages' => $e->errors()], 422);
        } catch (\Exception $e) {
            return response()->json(['error' => 'Error al actualizar valoración', 'message' => $e->getMessage()], 500);
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy($id)
    {
        try {
            $valoracion = Valoracion::findOrFail($id);
            $valoracion->delete();
            return response()->json(['message' => 'Valoración eliminada correctamente'], 200);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json(['error' => 'Valoración no encontrada'], 404);
        } catch (\Exception $e) {
            return response()->json(['error' => 'Error al eliminar valoración', 'message' => $e->getMessage()], 500);
        }
    }
}
