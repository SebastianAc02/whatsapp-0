<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class HistorialRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'archivo' => ['nullable', 'file', 'mimes:txt', 'max:5120'],
            'autor' => ['required_with:archivo', 'nullable', 'string', 'max:80'],
        ];
    }
}
