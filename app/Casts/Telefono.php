<?php

namespace App\Casts;

use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;
use libphonenumber\NumberParseException;
use libphonenumber\PhoneNumberUtil;

/**
 * @implements CastsAttributes<string|null, string|null>
 */
class Telefono implements CastsAttributes
{
    /**
     * Deja el número en E.164 sin "+" (solo dígitos con indicativo).
     *
     * - Un jid de WhatsApp se toma tal cual: WhatsApp ya lo validó.
     * - Con "+" se lee como internacional.
     * - Sin "+" se lee como número del país por defecto (Colombia); si así no
     *   es válido, se prueba como internacional sin el "+" (por ejemplo 14155552671).
     */
    public static function normalizar(string $entrada, string $pais = '57'): ?string
    {
        $entrada = trim($entrada);
        if (str_contains($entrada, '@')) {
            return self::desdeJid($entrada);
        }

        if ($entrada === '' || preg_match('/[a-zA-Z]/', $entrada)) {
            return null;
        }

        $util = PhoneNumberUtil::getInstance();
        $region = $util->getRegionCodeForCountryCode((int) $pais);
        $digitos = preg_replace('/\D/', '', $entrada) ?? '';

        $candidatos = str_starts_with(ltrim($entrada), '+')
            ? ['+'.$digitos => null]
            : [$digitos => $region, '+'.$digitos => null];

        foreach ($candidatos as $texto => $regionDeLectura) {
            try {
                $numero = $util->parse((string) $texto, $regionDeLectura ?? 'ZZ');
            } catch (NumberParseException) {
                continue;
            }
            if ($util->isValidNumber($numero)) {
                return $numero->getCountryCode().$numero->getNationalNumber();
            }
        }

        return null;
    }

    /**
     * Frase para el dueño cuando el número no sirve.
     */
    public static function error(string $entrada): string
    {
        return str_starts_with(trim($entrada), '+')
            ? 'Ese número no parece válido. Revisa el indicativo y los dígitos.'
            : 'Ese número no parece válido para Colombia. Si es de otro país, escoge el país o escríbelo con +.';
    }

    /** El motivo en palabras para una fila de lista, donde no hay selector de país. */
    public static function errorEnLista(string $entrada): string
    {
        $digitos = preg_replace('/\D/', '', $entrada) ?? '';
        if ($digitos === '') {
            return 'No tiene números.';
        }
        if (str_starts_with(trim($entrada), '+')) {
            return 'No parece válido. Revisa el indicativo y los dígitos.';
        }
        $nacional = str_starts_with($digitos, '57') && strlen($digitos) > 10 ? substr($digitos, 2) : $digitos;
        if (str_starts_with($nacional, '3') || str_starts_with($nacional, '60')) {
            $n = strlen($nacional);
            if ($n !== 10) {
                return $n > 10 ? 'Le sobra'.($n - 10 === 1 ? ' un dígito' : 'n '.($n - 10).' dígitos').': en Colombia son 10.'
                    : 'Le falta'.(10 - $n === 1 ? ' un dígito' : 'n '.(10 - $n).' dígitos').': en Colombia son 10.';
            }
        }

        return 'No parece un número de Colombia. Si es de otro país, escríbelo con + y el indicativo.';
    }

    private static function desdeJid(string $jid): ?string
    {
        [$usuario, $dominio] = explode('@', $jid, 2);
        if ($dominio !== 's.whatsapp.net' && $dominio !== 'c.us') {
            return null;
        }
        $digitos = preg_replace('/\D/', '', explode(':', $usuario)[0]) ?? '';

        return strlen($digitos) >= 8 && strlen($digitos) <= 15 ? $digitos : null;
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
