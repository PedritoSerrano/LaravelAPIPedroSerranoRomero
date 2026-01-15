<?php

namespace App\Http\Controllers;

use App\Models\Reserva;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class ReservaController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $reservas = Reserva::with(['evento', 'usuario', 'comprobante', 'valoraciones'])->get();
        return response()->json($reservas, 200);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'id_evento' => 'required|exists:eventos,id',
            'id_usuario' => 'required|exists:usuarios,id',
            'id_comprobante' => 'nullable|exists:comprovantes,id',
            'fecha_reserva' => 'required|date',
            'estado' => 'required|string',
            'método_pago' => 'required|string',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $reserva = Reserva::create($request->all());
        return response()->json($reserva, 201);
    }

    /**
     * Display the specified resource.
     */
    public function show($id)
    {
        $reserva = Reserva::with(['evento', 'usuario', 'comprobante', 'valoraciones'])->find($id);
        
        if (!$reserva) {
            return response()->json(['message' => 'Reserva no encontrada'], 404);
        }

        return response()->json($reserva, 200);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, $id)
    {
        $reserva = Reserva::find($id);

        if (!$reserva) {
            return response()->json(['message' => 'Reserva no encontrada'], 404);
        }

        $validator = Validator::make($request->all(), [
            'id_evento' => 'sometimes|exists:eventos,id',
            'id_usuario' => 'sometimes|exists:usuarios,id',
            'id_comprobante' => 'nullable|exists:comprovantes,id',
            'fecha_reserva' => 'sometimes|date',
            'estado' => 'sometimes|string',
            'método_pago' => 'sometimes|string',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $reserva->update($request->all());
        return response()->json($reserva, 200);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy($id)
    {
        $reserva = Reserva::find($id);

        if (!$reserva) {
            return response()->json(['message' => 'Reserva no encontrada'], 404);
        }

        $reserva->delete();
        return response()->json(['message' => 'Reserva eliminada exitosamente'], 200);
    }
}
