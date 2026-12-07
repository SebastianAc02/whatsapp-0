<?php

namespace App\Casts;

use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;

/**
 * @implements CastsAttributes<string|null, string|null>
 */
class Telefono implements CastsAttributes
{
    /**
     * Deja solo dígitos con indicativo, sin "+". Acepta jid de WhatsApp.
     */
    public static function normalizar(string $entrada, string $pais = '57'): ?string
    {
        $entrada = trim($entrada);
        if (str_contains($entrada, '@')) {
            [$usuario, $dominio] = explode('@', $entrada, 2);
            if ($dominio !== 's.whatsapp.net' && $dominio !== 'c.us') {
                return null;
            }
            $entrada = explode(':', $usuario)[0];
        }

        if (preg_match('/[a-zA-Z]/', $entrada)) {
            return null;
        }

        $digitos = preg_replace('/\D/', '', $entrada) ?? '';

        if (strlen($digitos) === 10 && $pais === '57' && str_starts_with($digitos, '3')) {
            $digitos = $pais.$digitos;
        }

        if (strlen($digitos) < 11 || strlen($digitos) > 15) {
            return null;
        }

        return $digitos;
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function get(Model $model, string $key, mixed $value, array $attributes): ?string
    {
        return $value === null ? null : (string) $value;
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function set(Model $model, string $key, mixed $value, array $attributes): ?string
    {
        if ($value === null) {
            return null;
        }

        return self::normalizar((string) $value, (string) config('envios.pais')) ?? (string) $value;
    }
}
