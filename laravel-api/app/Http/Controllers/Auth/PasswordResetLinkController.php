<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;

class PasswordResetLinkController extends Controller
{
    

    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'email' => ['required', 'email'],
        ]);

        // La respuesta es siempre la misma, también si se repite: así no se averigua quién tiene cuenta.
        Password::sendResetLink($request->only('email'));

        return response()->json(['status' => 'Si hay una cuenta con ese email, le hemos enviado un enlace para cambiar la contraseña.']);
    }
}
