<?php

namespace App\Http\Controllers;

use App\Models\Comprovante;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class ComprovanteController extends Controller
{
    

    public function index()
    {
        $comprovantes = Comprovante::with(['reserva'])->get();
        return response()->json($comprovantes, 200);
    }

    

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'id_reserva' => 'required|exists:reservas,id',
            'fecha_emision' => 'required|date',
            'precio' => 'required|numeric|min:0',
            'metodo_pago' => 'required|string',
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

    

    public function show($id)
    {
        $comprovante = Comprovante::with(['reserva'])->find($id);
        
        if (!$comprovante) {
            return response()->json(['message' => 'Comprobante no encontrado'], 404);
        }

        return response()->json($comprovante, 200);
    }

    

    public function update(Request $request, $id)
    {
        $comprovante = Comprovante::find($id);

        if (!$comprovante) {
            return response()->json(['message' => 'Comprobante no encontrado'], 404);
        }

        $validator = Validator::make($request->all(), [
            'id_reserva' => 'sometimes|exists:reservas,id',
            'fecha_emision' => 'sometimes|date',
            'precio' => 'sometimes|numeric|min:0',
            'metodo_pago' => 'sometimes|string',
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
