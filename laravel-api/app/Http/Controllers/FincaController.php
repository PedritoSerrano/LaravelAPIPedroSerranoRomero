<?php

namespace App\Http\Controllers;

use App\Models\Finca;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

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
}
