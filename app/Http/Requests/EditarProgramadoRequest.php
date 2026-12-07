<?php

namespace App\Http\Requests;

use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;

class EditarProgramadoRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return ['texto' => ['required', 'string', 'max:4000'], 'sale_a' => ['nullable', 'date']];
    }

    public function saleA(string $zona): ?CarbonImmutable
    {
        $valor = $this->validated('sale_a');

        return $valor === null ? null : CarbonImmutable::parse((string) $valor, $zona);
    }
}
