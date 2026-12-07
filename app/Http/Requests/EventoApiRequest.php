<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class EventoApiRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'evento' => ['required', 'string', 'max:80', 'regex:/^[a-z0-9_]+$/'],
            'telefono' => ['required', 'string', 'max:40'],
            'fuente' => ['required', 'string', 'max:40'],
            'id_externo' => ['nullable', 'string', 'max:120'],
        ];
    }
}
