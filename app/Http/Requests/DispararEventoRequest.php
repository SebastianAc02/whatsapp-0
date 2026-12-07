<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class DispararEventoRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return ['evento' => ['required', 'string', 'max:80', 'regex:/^[a-z0-9_]+$/']];
    }
}
