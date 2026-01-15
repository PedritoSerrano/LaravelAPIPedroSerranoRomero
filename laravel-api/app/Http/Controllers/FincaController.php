<?php

namespace App\Http\Controllers;

use App\Models\Finca;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class FincaController extends Controller
{
    public function index()
    {
<<<<<<< HEAD
        $fincas = Finca::with(['propietario', 'eventos'])->get();
        return response()->json($fincas, 200);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'id_propietario' => 'required|exists:usuarios,id',
            'nombre' => 'required|string|max:255',
            'ubicación' => 'required|string',
            'extensión' => 'required|numeric',
            'descripción' => 'required|string',
            'imágenes' => 'nullable|string',
            'estado' => 'required|string',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $finca = Finca::create($request->all());
        return response()->json($finca, 201);
    }

    /**
     * Display the specified resource.
     */
    public function show($id)
    {
        $finca = Finca::with(['propietario', 'eventos'])->find($id);
        
        if (!$finca) {
            return response()->json(['message' => 'Finca no encontrada'], 404);
        }

        return response()->json($finca, 200);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, $id)
    {
        $finca = Finca::find($id);

        if (!$finca) {
            return response()->json(['message' => 'Finca no encontrada'], 404);
        }

        $validator = Validator::make($request->all(), [
            'id_propietario' => 'sometimes|exists:usuarios,id',
            'nombre' => 'sometimes|string|max:255',
            'ubicación' => 'sometimes|string',
            'extensión' => 'sometimes|numeric',
            'descripción' => 'sometimes|string',
            'imágenes' => 'nullable|string',
            'estado' => 'sometimes|string',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $finca->update($request->all());
        return response()->json($finca, 200);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy($id)
    {
        $finca = Finca::find($id);

        if (!$finca) {
            return response()->json(['message' => 'Finca no encontrada'], 404);
        }

        $finca->delete();
        return response()->json(['message' => 'Finca eliminada exitosamente'], 200);
    }
}
=======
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
>>>>>>> c0b5112c4756867d5a715f576e4ad13c6d8419ae
