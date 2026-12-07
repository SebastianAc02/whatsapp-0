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
            if (Telefono::normalizar((string) $valor) === null) {
                $falla('Escribe tu número de WhatsApp con indicativo, por ejemplo 57 310 123 4567.');
            }
        }]];
    }

    public function numero(): string
    {
        return (string) Telefono::normalizar((string) $this->validated('numero'));
    }
}
