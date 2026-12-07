<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SimularRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return ['texto' => ['required', 'string', 'max:2000']];
    }
}
