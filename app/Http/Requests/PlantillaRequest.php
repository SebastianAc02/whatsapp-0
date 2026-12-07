<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class PlantillaRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return ['nombre' => ['required', 'string', 'max:80'], 'texto' => ['required', 'string', 'max:2000']];
    }
}
