<?php

namespace App\Rules;

use App\Dominio\PlantillaRedactor;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/** Rechaza un texto con una variable que no existe, por ejemplo {telefono}, y dice cuáles sí. */
class VariablesConocidas implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $error = PlantillaRedactor::errorDesconocidas((string) $value);
        if ($error !== null) {
            $fail($error);
        }
    }
}
