<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsActive
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user()?->estaBloqueado()) {
            return response()->json(['message' => 'Tu cuenta no está activa. Contacta con soporte.'], 403);
        }

        return $next($request);
    }
}
