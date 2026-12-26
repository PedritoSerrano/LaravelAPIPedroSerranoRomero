<?php

namespace App\Http\Controllers;

use App\Models\Evento;
use App\Models\Finca;
use App\Models\User;
use Illuminate\Http\Request;

/** Lo que puede ver cualquiera sin cuenta. Nunca dice quién ha reservado. */
class CatalogoController extends Controller
{
    public function jornadas(Request $request)
    {
        $filtros = $request->validate([
            'tipo' => 'nullable|in:monteria,rececho,visita',
            'desde' => 'nullable|date',
            'hasta' => 'nullable|date',
            'per_page' => 'nullable|integer|min:1|max:100',
        ]);

        $jornadas = Evento::publicas()->with('finca')
            ->when($filtros['tipo'] ?? null, fn ($q, $tipo) => $q->where('tipo', $tipo))
            ->when($filtros['desde'] ?? null, fn ($q, $dia) => $q->whereDate('fecha_inicio', '>=', $dia))
            ->when($filtros['hasta'] ?? null, fn ($q, $dia) => $q->whereDate('fecha_inicio', '<=', $dia))
            ->paginate($filtros['per_page'] ?? 30);

        return response()->json($jornadas->through(fn (Evento $e) => $e->resumen(conFinca: true)));
    }

    /** Página de un organizador, para que la enlace desde su web o la envíe por WhatsApp. */
    public function organizador(string $id)
    {
        $organizador = User::findOrFail($id);
        $fincas = $organizador->fincas()->where('estado', 'activa')->orderBy('nombre')->get();
        abort_if($fincas->isEmpty() || $organizador->estaBloqueado(), 404, 'Organizador no encontrado.');

        $jornadas = Evento::publicas()->with('finca')->whereIn('id_finca', $fincas->modelKeys())->get();

        return response()->json([
            'id' => $organizador->id,
            'nombre' => $organizador->nombrePublico(),
            'fincas' => $fincas->map(fn (Finca $f) => $f->only(['id', 'nombre', 'ubicacion', 'imagenes', 'precio_base', 'especies'])),
            'jornadas' => $jornadas->map(fn (Evento $e) => $e->resumen(conFinca: true)),
        ]);
    }
}
