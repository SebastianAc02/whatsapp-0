<?php

namespace App\Http\Requests;

use App\Casts\Telefono;
use Closure;
use Illuminate\Foundation\Http\FormRequest;

class ConectarRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return ['numero' => ['required', 'string', 'max:30', function (string $campo, mixed $valor, Closure $falla) {
            if (Telefono::normalizar((string) $valor, (string) config('envios.pais')) === null) {
                $falla(Telefono::error((string) $valor));
            }
        }]];
    }

    public function numero(): string
    {
        return (string) Telefono::normalizar((string) $this->validated('numero'), (string) config('envios.pais'));
    }
}
