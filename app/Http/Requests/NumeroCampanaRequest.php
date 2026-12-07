<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class NumeroCampanaRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return ['dio' => ['required', 'boolean'], 'numero' => ['nullable', 'string', 'max:30']];
    }
}
