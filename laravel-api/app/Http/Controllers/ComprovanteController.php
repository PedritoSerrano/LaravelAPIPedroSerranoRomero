<?php

namespace App\Http\Controllers;

use App\Models\Comprovante;
use Illuminate\Http\Request;

class ComprovanteController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        try {
            $comprovantes = Comprovante::paginate(15);
            return response()->json($comprovantes, 200);
        } catch (\Exception $e) {
            return response()->json(['error' => 'Error al obtener comprobantes', 'message' => $e->getMessage()], 500);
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
                'fecha_emisión' => 'required|date',
                'precio' => 'required|numeric|min:0',
                'método_pago' => 'required|string|max:255',
                'referencia_pago' => 'required|string|max:255',
                'archivo' => 'nullable|string|max:255',
                'estado' => 'required|string|max:255',
            ]);

            $comprovante = Comprovante::create($validated);
            return response()->json($comprovante, 201);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json(['error' => 'Validación fallida', 'messages' => $e->errors()], 422);
        } catch (\Exception $e) {
            return response()->json(['error' => 'Error al crear comprobante', 'message' => $e->getMessage()], 500);
        }
    }

    /**
     * Display the specified resource.
     */
    public function show($id)
    {
        try {
            $comprovante = Comprovante::findOrFail($id);
            return response()->json($comprovante, 200);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json(['error' => 'Comprobante no encontrado'], 404);
        } catch (\Exception $e) {
            return response()->json(['error' => 'Error al obtener comprobante', 'message' => $e->getMessage()], 500);
        }
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, $id)
    {
        try {
            $comprovante = Comprovante::findOrFail($id);

            $validated = $request->validate([
                'id_reserva' => 'sometimes|exists:reservas,id',
                'fecha_emisión' => 'sometimes|date',
                'precio' => 'sometimes|numeric|min:0',
                'método_pago' => 'sometimes|string|max:255',
                'referencia_pago' => 'sometimes|string|max:255',
                'archivo' => 'nullable|string|max:255',
                'estado' => 'sometimes|string|max:255',
            ]);

            $comprovante->update($validated);
            return response()->json($comprovante, 200);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json(['error' => 'Comprobante no encontrado'], 404);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json(['error' => 'Validación fallida', 'messages' => $e->errors()], 422);
        } catch (\Exception $e) {
            return response()->json(['error' => 'Error al actualizar comprobante', 'message' => $e->getMessage()], 500);
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy($id)
    {
        try {
            $comprovante = Comprovante::findOrFail($id);
            $comprovante->delete();
            return response()->json(['message' => 'Comprobante eliminado correctamente'], 200);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json(['error' => 'Comprobante no encontrado'], 404);
        } catch (\Exception $e) {
            return response()->json(['error' => 'Error al eliminar comprobante', 'message' => $e->getMessage()], 500);
        }
    }
}
