<?php

namespace App\Http\Controllers;

use App\Models\Reserva;
use Illuminate\Http\Request;

class ReservaController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        try {
            $reservas = Reserva::paginate(15);
            return response()->json($reservas, 200);
        } catch (\Exception $e) {
            return response()->json(['error' => 'Error al obtener reservas', 'message' => $e->getMessage()], 500);
        }
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        try {
            $validated = $request->validate([
                'id_evento' => 'required|exists:eventos,id',
                'id_usuario' => 'required|exists:usuarios,id',
                'id_comprobante' => 'nullable|exists:comprovantes,id',
                'fecha_reserva' => 'required|date',
                'estado' => 'required|string|max:255',
                'método_pago' => 'required|string|max:255',
            ]);

            $reserva = Reserva::create($validated);
            return response()->json($reserva, 201);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json(['error' => 'Validación fallida', 'messages' => $e->errors()], 422);
        } catch (\Exception $e) {
            return response()->json(['error' => 'Error al crear reserva', 'message' => $e->getMessage()], 500);
        }
    }

    /**
     * Display the specified resource.
     */
    public function show($id)
    {
        try {
            $reserva = Reserva::findOrFail($id);
            return response()->json($reserva, 200);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json(['error' => 'Reserva no encontrada'], 404);
        } catch (\Exception $e) {
            return response()->json(['error' => 'Error al obtener reserva', 'message' => $e->getMessage()], 500);
        }
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, $id)
    {
        try {
            $reserva = Reserva::findOrFail($id);

            $validated = $request->validate([
                'id_evento' => 'sometimes|exists:eventos,id',
                'id_usuario' => 'sometimes|exists:usuarios,id',
                'id_comprobante' => 'nullable|exists:comprovantes,id',
                'fecha_reserva' => 'sometimes|date',
                'estado' => 'sometimes|string|max:255',
                'método_pago' => 'sometimes|string|max:255',
            ]);

            $reserva->update($validated);
            return response()->json($reserva, 200);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json(['error' => 'Reserva no encontrada'], 404);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json(['error' => 'Validación fallida', 'messages' => $e->errors()], 422);
        } catch (\Exception $e) {
            return response()->json(['error' => 'Error al actualizar reserva', 'message' => $e->getMessage()], 500);
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy($id)
    {
        try {
            $reserva = Reserva::findOrFail($id);
            $reserva->delete();
            return response()->json(['message' => 'Reserva eliminada correctamente'], 200);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json(['error' => 'Reserva no encontrada'], 404);
        } catch (\Exception $e) {
            return response()->json(['error' => 'Error al eliminar reserva', 'message' => $e->getMessage()], 500);
        }
    }
}
