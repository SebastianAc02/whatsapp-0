<?php

namespace App\Http\Requests;

use App\Enums\EstadoCuenta;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class EstadoCuentaRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return ['estado' => ['required', Rule::enum(EstadoCuenta::class)]];
    }

    public function estado(): EstadoCuenta
    {
        return EstadoCuenta::from((string) $this->validated('estado'));
    }
}
