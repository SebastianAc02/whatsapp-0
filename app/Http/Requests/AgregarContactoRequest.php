<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class AgregarContactoRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'telefono' => ['required', 'string', 'max:30'],
            'nombre' => ['nullable', 'string', 'max:120'],
            'empresa' => ['nullable', 'string', 'max:120'],
            'ciudad' => ['nullable', 'string', 'max:80'],
        ];
    }
}
