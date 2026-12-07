<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ReglaRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'evento' => ['required', 'string', 'max:80', 'regex:/^[a-z0-9_]+$/'],
            'plantilla_id' => ['nullable', 'integer', Rule::exists('plantillas', 'id')->where('espacio_id', session('espacio_id'))],
            'demora_minutos' => ['required', 'integer', 'min:0', 'max:43200'],
            'activa' => ['boolean'],
        ];
    }
}
