<?php

namespace App\Http\Middleware;

use App\Models\Espacio;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Context;
use Symfony\Component\HttpFoundation\Response;

class ConEspacio
{
    public function handle(Request $request, Closure $next): Response
    {
        $id = $request->session()->get('espacio_id');
        if ($id === null || ! Espacio::whereKey($id)->exists()) {
            return redirect('/conectar');
        }

        Context::add('espacio_id', (int) $id);

        return $next($request);
    }
}
