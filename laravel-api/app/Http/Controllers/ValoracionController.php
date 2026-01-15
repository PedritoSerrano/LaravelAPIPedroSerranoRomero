<?php

namespace App\Http\Controllers;

use App\Models\Valoracion;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class ValoracionController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $valoraciones = Valoracion::with(['reserva', 'usuario'])->get();
        return response()->json($valoraciones, 200);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'id_reserva' => 'required|exists:reservas,id',
            'id_usuario' => 'required|exists:usuarios,id',
            'puntuación' => 'required|integer|min:1|max:5',
            'comentario' => 'nullable|string',
            'fecha_valoración' => 'required|date',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $valoracion = Valoracion::create($request->all());
        return response()->json($valoracion, 201);
    }

    /**
     * Display the specified resource.
     */
    public function show($id)
    {
        $valoracion = Valoracion::with(['reserva', 'usuario'])->find($id);
        
        if (!$valoracion) {
            return response()->json(['message' => 'Valoración no encontrada'], 404);
        }

        return response()->json($valoracion, 200);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, $id)
    {
        $valoracion = Valoracion::find($id);

        if (!$valoracion) {
            return response()->json(['message' => 'Valoración no encontrada'], 404);
        }

        $validator = Validator::make($request->all(), [
            'id_reserva' => 'sometimes|exists:reservas,id',
            'id_usuario' => 'sometimes|exists:usuarios,id',
            'puntuación' => 'sometimes|integer|min:1|max:5',
            'comentario' => 'nullable|string',
            'fecha_valoración' => 'sometimes|date',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $valoracion->update($request->all());
        return response()->json($valoracion, 200);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy($id)
    {
        $valoracion = Valoracion::find($id);

        if (!$valoracion) {
            return response()->json(['message' => 'Valoración no encontrada'], 404);
        }

        $valoracion->delete();
        return response()->json(['message' => 'Valoración eliminada exitosamente'], 200);
    }
}
