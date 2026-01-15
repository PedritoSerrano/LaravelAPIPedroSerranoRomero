<?php

namespace App\Http\Controllers;

use App\Models\Finca;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class FincaController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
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
