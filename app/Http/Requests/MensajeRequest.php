<?php

namespace App\Http\Requests;

use App\Models\Plantilla;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class MensajeRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'texto' => ['required', 'string', 'max:4000'],
            'plantilla_id' => ['nullable', 'integer', Rule::exists('plantillas', 'id')->where('espacio_id', session('espacio_id'))],
            'sale_a' => ['nullable', 'date', 'after:now'],
        ];
    }

    public function plantilla(): ?Plantilla
    {
        $id = $this->validated('plantilla_id');

        return $id === null ? null : Plantilla::find($id);
    }

    /** La hora que escribe el vendedor está en la zona de su espacio. */
    public function saleA(string $zona): ?CarbonImmutable
    {
        $valor = $this->validated('sale_a');

        return $valor === null ? null : CarbonImmutable::parse((string) $valor, $zona);
    }
}
