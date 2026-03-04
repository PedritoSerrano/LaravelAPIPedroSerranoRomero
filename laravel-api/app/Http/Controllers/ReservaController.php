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
            'id_usuario' => 'required|exists:users,id',
            'id_comprobante' => 'nullable|exists:comprovantes,id',
            'fecha_reserva' => 'required|date',
            'estado' => 'required|string',
            'metodo_pago' => 'required|string',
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
            'id_usuario' => 'sometimes|exists:users,id',
            'id_comprobante' => 'nullable|exists:comprovantes,id',
            'fecha_reserva' => 'sometimes|date',
            'estado' => 'sometimes|string',
            'metodo_pago' => 'sometimes|string',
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

    /**
     * GET /api/mis-reservas
     * Devuelve las reservas del usuario autenticado con la finca asociada a través del evento.
     */
    public function misReservas(Request $request)
    {
        $reservas = Reserva::with(['evento.finca'])
            ->withCount('valoraciones')
            ->where('id_usuario', $request->user()->id)
            ->orderBy('fecha_reserva', 'desc')
            ->get();

        return response()->json($reservas, 200);
    }

    /**
     * POST /api/mis-reservas
     * Crea una reserva de un día para la finca indicada.
     * Body: { finca_id, fecha, tipo_reserva (monteria|rececho|visita), numero_personas, notas? }
     */
    public function crearMiReserva(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'finca_id'        => 'required|exists:fincas,id',
            'fecha'           => 'required|date|after_or_equal:today',
            'tipo_reserva'    => 'required|in:monteria,rececho,visita',
            'numero_personas' => 'required|integer|min:1|max:30',
            'notas'           => 'nullable|string|max:500',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $user   = $request->user();
        $fecha  = $request->input('fecha');
        $tipo   = $request->input('tipo_reserva');
        $finca  = \App\Models\Finca::findOrFail($request->input('finca_id'));

        // Buscar o crear un evento para esta finca/fecha/tipo
        $evento = \App\Models\Evento::firstOrCreate(
            [
                'id_finca'    => $finca->id,
                'fecha_inicio' => $fecha,
                'tipo'        => $tipo,
            ],
            [
                'titulo'      => ucfirst(str_replace('monteria', 'montería', $tipo)) . ' - ' . $fecha,
                'descripcion' => 'Jornada de ' . $tipo . ' en ' . $finca->nombre,
                'fecha_fin'   => $fecha,
                'precio'      => $finca->precio_base ?? 0,
                'plazas_max'  => 30,
                'estado'      => 'activo',
            ]
        );

        $reserva = Reserva::create([
            'id_evento'       => $evento->id,
            'id_usuario'      => $user->id,
            'fecha_reserva'   => $fecha,
            'estado'          => 'pendiente',
            'metodo_pago'     => 'tarjeta',
            'tipo_reserva'    => $tipo,
            'numero_personas' => $request->input('numero_personas'),
        ]);

        $reserva->load('evento.finca');

        return response()->json([
            'message' => 'Reserva creada correctamente',
            'reserva' => $reserva,
        ], 201);
    }
}
