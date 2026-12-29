<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Marca el catálogo como público para que la web lo traiga ya cargado desde su servidor.
 * Con sesión sigue siendo privado: al administrador se le enseña más.
 */
class RespuestaPublica
{
    public function handle(Request $request, Closure $next): Response
    {
        $respuesta = $next($request);

        if (! $request->bearerToken() && $respuesta->isSuccessful()) {
            // Sin caducidad: nadie debe ver plazas que ya no quedan.
            $respuesta->setCache(['public' => true, 'max_age' => 0, 'must_revalidate' => true]);
        }

        return $respuesta;
    }
}
