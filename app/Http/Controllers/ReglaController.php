<?php

namespace App\Http\Controllers;

use App\Consultas\ListaReglas;
use App\Http\Requests\ReglaRequest;
use App\Models\Regla;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class ReglaController extends Controller
{
    public function index(ListaReglas $lista): Response
    {
        return Inertia::render('reglas', $lista->datos());
    }

    public function store(ReglaRequest $request): RedirectResponse
    {
        Regla::create($request->validated());

        return back()->with('ok', 'Regla creada.');
    }

    public function update(ReglaRequest $request, Regla $regla): RedirectResponse
    {
        $regla->update($request->validated());

        return back()->with('ok', 'Regla guardada.');
    }
}
