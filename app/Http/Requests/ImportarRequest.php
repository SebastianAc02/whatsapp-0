<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ImportarRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return ['archivo' => ['required', 'file', 'mimes:csv,txt', 'max:2048']];
    }
}
