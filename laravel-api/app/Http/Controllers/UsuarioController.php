<?php

namespace App\Http\Controllers;

use App\Models\Usuario;
use Illuminate\Http\Request;

class UsuarioController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        try {
            $usuarios = Usuario::paginate(15);
            return response()->json($usuarios, 200);
        } catch (\Exception $e) {
            return response()->json(['error' => 'Error al obtener usuarios', 'message' => $e->getMessage()], 500);
        }
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        try {
            $validated = $request->validate([
                'nombre' => 'required|string|max:255',
                'apellidos' => 'required|string|max:255',
                'email' => 'required|email|unique:usuarios,email',
                'contraseña' => 'required|string|min:6',
                'tipo' => 'required|string|max:255',
                'fecha_registro' => 'required|date',
                'teléfono' => 'nullable|string|max:255',
                'dirección' => 'nullable|string|max:255',
                'número_reservas' => 'nullable|integer|min:0',
                'estado' => 'required|string|max:255',
            ]);

            $usuario = Usuario::create($validated);
            return response()->json($usuario, 201);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json(['error' => 'Validación fallida', 'messages' => $e->errors()], 422);
        } catch (\Exception $e) {
            return response()->json(['error' => 'Error al crear usuario', 'message' => $e->getMessage()], 500);
        }
    }

    /**
     * Display the specified resource.
     */
    public function show($id)
    {
        try {
            $usuario = Usuario::findOrFail($id);
            return response()->json($usuario, 200);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json(['error' => 'Usuario no encontrado'], 404);
        } catch (\Exception $e) {
            return response()->json(['error' => 'Error al obtener usuario', 'message' => $e->getMessage()], 500);
        }
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, $id)
    {
        try {
            $usuario = Usuario::findOrFail($id);

            $validated = $request->validate([
                'nombre' => 'sometimes|string|max:255',
                'apellidos' => 'sometimes|string|max:255',
                'email' => 'sometimes|email|unique:usuarios,email,' . $id,
                'contraseña' => 'sometimes|string|min:6',
                'tipo' => 'sometimes|string|max:255',
                'fecha_registro' => 'sometimes|date',
                'teléfono' => 'nullable|string|max:255',
                'dirección' => 'nullable|string|max:255',
                'número_reservas' => 'nullable|integer|min:0',
                'estado' => 'sometimes|string|max:255',
            ]);

            $usuario->update($validated);
            return response()->json($usuario, 200);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json(['error' => 'Usuario no encontrado'], 404);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json(['error' => 'Validación fallida', 'messages' => $e->errors()], 422);
        } catch (\Exception $e) {
            return response()->json(['error' => 'Error al actualizar usuario', 'message' => $e->getMessage()], 500);
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy($id)
    {
        try {
            $usuario = Usuario::findOrFail($id);
            $usuario->delete();
            return response()->json(['message' => 'Usuario eliminado correctamente'], 200);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json(['error' => 'Usuario no encontrado'], 404);
        } catch (\Exception $e) {
            return response()->json(['error' => 'Error al eliminar usuario', 'message' => $e->getMessage()], 500);
        }
    }
}
