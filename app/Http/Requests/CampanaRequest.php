<?php

namespace App\Http\Requests;

use App\Acciones\CrearCampana;
use App\Rules\VariablesConocidas;
use Illuminate\Validation\Rule;

/** Pasos 2 y 3 del asistente: el texto (dos en PBX), el ritmo de PBX y los saludos corregidos a mano. */
class CampanaRequest extends ListaRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'plantilla_a' => ['required', 'string', 'max:1000', new VariablesConocidas],
            'plantilla_b' => ['nullable', 'string', 'max:1000', new VariablesConocidas],
            'ritmo' => ['required_if:tipo,pbx', 'nullable', Rule::in(array_keys(CrearCampana::RITMOS))],
            'saludos' => ['nullable', 'array'],
            'saludos.*' => ['nullable', 'string', 'max:60'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            ...parent::messages(),
            'plantilla_a.required' => 'Escribe el texto o elige una plantilla.',
            'plantilla_a.max' => 'El texto es muy largo. Déjalo en menos de 1.000 letras.',
            'plantilla_b.max' => 'El texto 2 es muy largo. Déjalo en menos de 1.000 letras.',
            'ritmo.*' => 'Elige cada cuánto sale un mensaje.',
        ];
    }

    /** @return array<string, string> teléfono => saludo corregido; vacío quiere decir "sin nombre" */
    public function saludos(): array
    {
        return array_map(fn ($v) => trim((string) $v), (array) $this->validated('saludos', []));
    }
}
