<?php

namespace App\Http\Controllers;

use App\Models\Valoracion;
use App\Models\Reserva;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Carbon\Carbon;

class ValoracionController extends Controller
{
    

    public function index()
    {
        $valoraciones = Valoracion::with(['reserva', 'usuario'])->get();
        return response()->json($valoraciones, 200);
    }

    

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'id_reserva' => 'required|exists:reservas,id',
            'id_usuario' => 'required|exists:users,id',
            'puntuacion' => 'required|integer|min:1|max:5',
            'comentario' => 'nullable|string',
            'fecha_valoracion' => 'required|date',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $valoracion = Valoracion::create($request->all());
        return response()->json($valoracion, 201);
    }

    

    public function show($id)
    {
        $valoracion = Valoracion::with(['reserva', 'usuario'])->find($id);
        
        if (!$valoracion) {
            return response()->json(['message' => 'Valoración no encontrada'], 404);
        }

        return response()->json($valoracion, 200);
    }

    

    public function update(Request $request, $id)
    {
        $valoracion = Valoracion::find($id);

        if (!$valoracion) {
            return response()->json(['message' => 'Valoración no encontrada'], 404);
        }

        $validator = Validator::make($request->all(), [
            'id_reserva' => 'sometimes|exists:reservas,id',
            'id_usuario' => 'sometimes|exists:users,id',
            'puntuacion' => 'sometimes|integer|min:1|max:5',
            'comentario' => 'nullable|string',
            'fecha_valoracion' => 'sometimes|date',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $valoracion->update($request->all());
        return response()->json($valoracion, 200);
    }

    

    public function destroy($id)
    {
        $valoracion = Valoracion::find($id);

        if (!$valoracion) {
            return response()->json(['message' => 'Valoración no encontrada'], 404);
        }

        $valoracion->delete();
        return response()->json(['message' => 'Valoración eliminada exitosamente'], 200);
    }

    

    public function misValoraciones(Request $request)
    {
        $valoraciones = Valoracion::with(['reserva.evento.finca'])
            ->where('id_usuario', $request->user()->id)
            ->orderBy('created_at', 'desc')
            ->get();

        return response()->json($valoraciones, 200);
    }

    

    public function crearMiValoracion(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'id_reserva' => 'required|exists:reservas,id',
            'puntuacion' => 'required|integer|min:1|max:5',
            'comentario' => 'nullable|string|max:1000',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $reserva = Reserva::with('evento')->find($request->id_reserva);

        
        if ((int)$reserva->id_usuario !== $request->user()->id) {
            return response()->json(['message' => 'No autorizado'], 403);
        }

        
        // Una petición que la finca nunca aceptó, o que se canceló, no da derecho a opinar.
        if (! in_array($reserva->estado, ['confirmada', 'completada'], true)) {
            return response()->json(['message' => 'Solo puedes reseñar jornadas a las que has ido'], 422);
        }

        if ($reserva->evento && $reserva->evento->fecha_fin >= Carbon::today()) {
            return response()->json(['message' => 'Solo puedes reseñar reservas ya finalizadas'], 422);
        }

        
        $existe = Valoracion::where('id_reserva', $request->id_reserva)
            ->where('id_usuario', $request->user()->id)
            ->exists();

        if ($existe) {
            return response()->json(['message' => 'Ya has valorado esta reserva'], 422);
        }

        $valoracion = Valoracion::create([
            'id_reserva'       => $request->id_reserva,
            'id_usuario'       => $request->user()->id,
            'puntuacion'       => $request->puntuacion,
            'comentario'       => $request->comentario,
            'fecha_valoracion' => Carbon::today()->toDateString(),
        ]);

        return response()->json($valoracion, 201);
    }
}
