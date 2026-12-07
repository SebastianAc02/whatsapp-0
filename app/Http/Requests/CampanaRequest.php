<?php

namespace App\Http\Requests;

use App\Dominio\RitmoCampana;
use Illuminate\Foundation\Http\FormRequest;

class CampanaRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'nombre' => ['required', 'string', 'max:120'],
            'plantilla_a' => ['required', 'string', 'max:1000'],
            'plantilla_b' => ['required', 'string', 'max:1000'],
            'intervalo_min' => ['required', 'integer', 'min:1', 'max:'.RitmoCampana::MAXIMO_MINUTOS],
            'intervalo_max' => ['required', 'integer', 'gte:intervalo_min', 'max:'.RitmoCampana::MAXIMO_MINUTOS],
            'archivo' => ['required', 'file', 'mimes:csv,txt', 'max:2048'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['intervalo_max.gte' => 'El máximo no puede ser menor que el mínimo.'];
    }
}
