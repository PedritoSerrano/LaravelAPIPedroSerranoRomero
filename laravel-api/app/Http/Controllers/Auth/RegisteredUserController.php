<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules;

class RegisteredUserController extends Controller
{
    

    public function store(Request $request): Response
    {
        $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'apellidos' => ['nullable', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:' . User::class],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
            'telefono' => ['nullable', 'string', 'max:20'],
            'nombre_comercial' => ['nullable', 'string', 'max:120'],
            'acepta_condiciones' => ['sometimes', 'accepted'],
            // Casilla que una persona no ve: solo la rellenan los programas que envían formularios.
            'no_rellenar' => ['prohibited'],
            // Nadie puede darse de alta como administrador: ver el comando usuario:hacer-admin.
            'role' => ['nullable', Rule::in(['cazador', 'propietario', 'visitante'])],
        ]);

        $user = User::create([
            'name' => $request->name,
            'apellidos' => $request->apellidos,
            'email' => $request->email,
            'password' => Hash::make($request->string('password')),
            'role' => $request->role ?? 'visitante',
        ]);

        $user->forceFill([
            'telefono' => $request->telefono,
            'nombre_comercial' => $request->nombre_comercial,
            'condiciones_aceptadas_en' => $request->boolean('acepta_condiciones') ? now() : null,
        ])->save();

        event(new Registered($user));

        Auth::login($user);

        $token = $user->createToken('api')->plainTextToken;
        return response([
            'token' => $token,
            'user'  => $user->loadCount('fincas'),
        ], 201);
    }
}
