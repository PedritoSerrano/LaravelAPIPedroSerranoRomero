<?php

namespace App\Http\Controllers;

use App\Models\Finca;
use Illuminate\Http\Request;

class FincaController extends Controller
{
    public function index()
    {
        try {
            $fincas = Finca::paginate(15);
            return response()->json($fincas);
        } catch (\Exception $e) {
            return response()->json(['error' => 'Error al obtener fincas'], 500);
        }
    }

    public function store(Request $request)
    {
        try {
            $validated = $request->validate([
                'id_propietario' => 'required|exists:usuarios,id',
                'nombre' => 'required|string|max:255',
                'ubicación' => 'required|string|max:255',
                'extensión' => 'required|numeric',
                'descripción' => 'required|string',
                'imágenes' => 'nullable|string',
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
            $finca = Finca::findOrFail($id);
            return response()->json($finca);
        } catch (\Exception $e) {
            return response()->json(['error' => 'Finca no encontrada'], 404);
        }
    }

    public function update(Request $request, string $id)
    {
        try {
            $finca = Finca::findOrFail($id);
            
            $validated = $request->validate([
                'id_propietario' => 'sometimes|exists:usuarios,id',
                'nombre' => 'sometimes|string|max:255',
                'ubicación' => 'sometimes|string|max:255',
                'extensión' => 'sometimes|numeric',
                'descripción' => 'sometimes|string',
                'imágenes' => 'nullable|string',
                'estado' => 'sometimes|string|max:255'
            ]);

            $finca->update($validated);
            return response()->json($finca);
        } catch (\Exception $e) {
            return response()->json(['error' => 'Error al actualizar finca'], 500);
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
}