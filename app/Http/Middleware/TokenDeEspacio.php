<?php

namespace App\Http\Middleware;

use App\Models\Espacio;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Context;
use Symfony\Component\HttpFoundation\Response;

class TokenDeEspacio
{
    public function handle(Request $request, Closure $next): Response
    {
        $token = (string) $request->bearerToken();
        $espacio = $token === '' ? null : Espacio::firstWhere('api_token', $token);
        if ($espacio === null) {
            return response()->json(['error' => 'token inválido'], 401);
        }
        Context::add('espacio_id', $espacio->id);

        return $next($request);
    }
}
