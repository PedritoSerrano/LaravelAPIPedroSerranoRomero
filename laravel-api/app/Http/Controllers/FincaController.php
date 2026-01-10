<?php

namespace App\Http\Controllers;

use App\Models\Finca;
use Illuminate\Http\Request;

class FincaController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        try {
            $fincas = Finca::paginate(15);
            return response()->json($fincas, 200);
        } catch (\Exception $e) {
            return response()->json(['error' => 'Error al obtener fincas', 'message' => $e->getMessage()], 500);
        }
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        try {
            $validated = $request->validate([
                'id_propietario' => 'required|exists:usuarios,id',
                'nombre' => 'required|string|max:255',
                'ubicación' => 'required|string|max:255',
                'extensión' => 'required|numeric|min:0',
                'descripción' => 'required|string',
                'imágenes' => 'nullable|string',
                'estado' => 'required|string|max:255',
            ]);

            $finca = Finca::create($validated);
            return response()->json($finca, 201);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json(['error' => 'Validación fallida', 'messages' => $e->errors()], 422);
        } catch (\Exception $e) {
            return response()->json(['error' => 'Error al crear finca', 'message' => $e->getMessage()], 500);
        }
    }

    /**
     * Display the specified resource.
     */
    public function show($id)
    {
        try {
            $finca = Finca::findOrFail($id);
            return response()->json($finca, 200);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json(['error' => 'Finca no encontrada'], 404);
        } catch (\Exception $e) {
            return response()->json(['error' => 'Error al obtener finca', 'message' => $e->getMessage()], 500);
        }
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, $id)
    {
        try {
            $finca = Finca::findOrFail($id);

            $validated = $request->validate([
                'id_propietario' => 'sometimes|exists:usuarios,id',
                'nombre' => 'sometimes|string|max:255',
                'ubicación' => 'sometimes|string|max:255',
                'extensión' => 'sometimes|numeric|min:0',
                'descripción' => 'sometimes|string',
                'imágenes' => 'nullable|string',
                'estado' => 'sometimes|string|max:255',
            ]);

            $finca->update($validated);
            return response()->json($finca, 200);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json(['error' => 'Finca no encontrada'], 404);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json(['error' => 'Validación fallida', 'messages' => $e->errors()], 422);
        } catch (\Exception $e) {
            return response()->json(['error' => 'Error al actualizar finca', 'message' => $e->getMessage()], 500);
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy($id)
    {
        try {
            $finca = Finca::findOrFail($id);
            $finca->delete();
            return response()->json(['message' => 'Finca eliminada correctamente'], 200);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json(['error' => 'Finca no encontrada'], 404);
        } catch (\Exception $e) {
            return response()->json(['error' => 'Error al eliminar finca', 'message' => $e->getMessage()], 500);
        }
    }
}
