<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

class UsuarioController extends Controller
{
    

    public function index()
    {
        return response()->json(User::all(), 200);
    }

    

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'password' => ['required', 'string', Password::defaults()],
            'role' => 'sometimes|in:admin,cazador,propietario,visitante',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $usuario = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'role' => $request->role ?? 'visitante',
        ]);
        return response()->json($usuario, 201);
    }

    

    public function show($id)
    {
        $usuario = User::find($id);
        
        if (!$usuario) {
            return response()->json(['message' => 'Usuario no encontrado'], 404);
        }

        return response()->json($usuario, 200);
    }

    

    public function update(Request $request, $id)
    {
        $usuario = User::find($id);

        if (!$usuario) {
            return response()->json(['message' => 'Usuario no encontrado'], 404);
        }

        $validator = Validator::make($request->all(), [
            'name' => 'sometimes|string|max:255',
            'email' => 'sometimes|email|unique:users,email,' . $id,
            'password' => ['sometimes', 'string', Password::defaults()],
            'role' => 'sometimes|in:admin,cazador,propietario,visitante',
            'apellidos' => 'nullable|string|max:255',                  
            'estado' => 'sometimes|in:activo,suspendido,inactivo',     
            'telefono' => 'nullable|string|max:20',                    
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $pierdeAcceso = $request->input('role', 'admin') !== 'admin'
            || $request->input('estado', 'activo') !== 'activo';

        if ($usuario->is($request->user()) && $pierdeAcceso) {
            return response()->json(['message' => 'No puedes quitarte a ti mismo el acceso de administrador.'], 422);
        }

        $data = $request->only(['name', 'email', 'role', 'apellidos', 'estado', 'telefono']);
        
        if ($request->has('password')) {
            $data['password'] = Hash::make($request->password);
        }

        $usuario->update($data);

        // Al bloquear la cuenta o cambiar la contraseña, se cierran las sesiones abiertas.
        if ($usuario->estaBloqueado() || $request->has('password')) {
            $usuario->tokens()->delete();
        }

        return response()->json($usuario, 200);
    }

    

    public function updateMiPerfil(Request $request)
    {
        $user = $request->user();

        $validator = Validator::make($request->all(), [
            'nombre'    => 'sometimes|string|max:255',
            'apellidos' => 'nullable|string|max:255',
            'telefono'  => 'nullable|string|max:20',
            'ubicacion' => 'nullable|string|max:255',
            'nombre_comercial' => 'nullable|string|max:120',
            'whatsapp' => ['nullable', 'string', 'max:30', function ($campo, $valor, $fallo) {
                if (! preg_match('/^[\d\s+().-]+$/', $valor) || ! preg_match('/^[1-9]\d{9,14}$/', User::numeroWhatsapp($valor) ?? '')) {
                    $fallo('Escribe un número de WhatsApp válido. Si no es de España, con su prefijo.');
                }
            }],
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $data = [];
        if ($request->has('nombre'))    $data['name']      = $request->nombre;
        if ($request->has('apellidos')) $data['apellidos'] = $request->apellidos;
        if ($request->has('telefono'))  $data['telefono']  = $request->telefono;
        if ($request->has('ubicacion')) $data['ubicacion'] = $request->ubicacion;

        if ($request->has('nombre_comercial')) $data['nombre_comercial'] = $request->nombre_comercial;
        if ($request->has('whatsapp')) $data['whatsapp'] = User::numeroWhatsapp($request->whatsapp);

        $user->update($data);
        $user->loadCount(['reservas', 'valoraciones', 'fincas']);

        return response()->json($user, 200);
    }

    

    /** El derecho a borrar la cuenta y los datos personales, sin tener que pedirlo por correo. */
    public function borrarMiCuenta(Request $request)
    {
        $request->validate(['password' => 'required|string']);
        $usuario = $request->user();

        if (! Hash::check($request->input('password'), $usuario->password)) {
            return response()->json(['message' => 'La contraseña no es correcta.'], 422);
        }
        if ($usuario->isAdmin()) {
            return response()->json(['message' => 'Una cuenta de administrador no se puede borrar desde aquí.'], 422);
        }
        if ($usuario->tieneFincasConReservas()) {
            return response()->json(['message' => 'Tienes fincas con reservas por delante. Cancela antes esas jornadas.'], 422);
        }

        $usuario->darDeBaja();

        return response()->noContent();
    }

    public function destroy(Request $request, $id)
    {
        $usuario = User::find($id);

        if (!$usuario) {
            return response()->json(['message' => 'Usuario no encontrado'], 404);
        }

        if ($usuario->is($request->user())) {
            return response()->json(['message' => 'No puedes eliminar tu propia cuenta de administrador.'], 422);
        }

        if ($usuario->tieneFincasConReservas()) {
            return response()->json(['message' => 'Tiene fincas con reservas por delante. Cancela antes esas jornadas.'], 422);
        }

        $usuario->darDeBaja();
        return response()->json(['message' => 'Usuario eliminado exitosamente'], 200);
    }
}
