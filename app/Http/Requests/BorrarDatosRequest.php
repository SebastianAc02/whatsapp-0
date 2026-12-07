<?php

namespace App\Http\Requests;

use App\Casts\Telefono;
use App\Models\Espacio;
use Closure;
use Illuminate\Foundation\Http\FormRequest;

class BorrarDatosRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return ['numero' => ['required', 'string', function (string $campo, mixed $valor, Closure $falla) {
            if (Telefono::normalizar((string) $valor) !== Espacio::actual()?->numero) {
                $falla('Escribe tu número tal cual para confirmar.');
            }
        }]];
    }
}
