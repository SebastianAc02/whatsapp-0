<?php

namespace App\Http\Requests;

use App\Casts\Telefono;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class ProbarConexionRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return ['telefono' => ['required', 'string', 'max:30'], 'texto' => ['required', 'string', 'max:500']];
    }

    /** @return list<callable(Validator): void> */
    public function after(): array
    {
        return [function (Validator $v) {
            if ($this->telefono() === null) {
                $v->errors()->add('telefono', Telefono::error((string) $this->input('telefono')));
            }
        }];
    }

    public function telefono(): ?string
    {
        return Telefono::normalizar((string) $this->input('telefono'), (string) config('envios.pais'));
    }
}
