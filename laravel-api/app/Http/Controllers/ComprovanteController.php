<?php

namespace App\Http\Controllers;

use App\Models\Comprovante;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class ComprovanteController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $comprovantes = Comprovante::with(['reserva'])->get();
        return response()->json($comprovantes, 200);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'id_reserva' => 'required|exists:reservas,id',
            'fecha_emisión' => 'required|date',
            'precio' => 'required|numeric|min:0',
            'método_pago' => 'required|string',
            'referencia_pago' => 'required|string',
            'archivo' => 'nullable|string',
            'estado' => 'required|string',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $comprovante = Comprovante::create($request->all());
        return response()->json($comprovante, 201);
    }

    /**
     * Display the specified resource.
     */
    public function show($id)
    {
        $comprovante = Comprovante::with(['reserva'])->find($id);
        
        if (!$comprovante) {
            return response()->json(['message' => 'Comprobante no encontrado'], 404);
        }

        return response()->json($comprovante, 200);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, $id)
    {
        $comprovante = Comprovante::find($id);

        if (!$comprovante) {
            return response()->json(['message' => 'Comprobante no encontrado'], 404);
        }

        $validator = Validator::make($request->all(), [
            'id_reserva' => 'sometimes|exists:reservas,id',
            'fecha_emisión' => 'sometimes|date',
            'precio' => 'sometimes|numeric|min:0',
            'método_pago' => 'sometimes|string',
            'referencia_pago' => 'sometimes|string',
            'archivo' => 'nullable|string',
            'estado' => 'sometimes|string',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $comprovante->update($request->all());
        return response()->json($comprovante, 200);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy($id)
    {
        $comprovante = Comprovante::find($id);

        if (!$comprovante) {
            return response()->json(['message' => 'Comprobante no encontrado'], 404);
        }

        $comprovante->delete();
        return response()->json(['message' => 'Comprobante eliminado exitosamente'], 200);
    }
}
