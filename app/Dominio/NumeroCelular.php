<?php

namespace App\Dominio;

/**
 * Encuentra un celular colombiano dentro de un texto: 10 dígitos que empiezan por 3,
 * con o sin 57 o +57 adelante, y con espacios, puntos o guiones en medio.
 * Un fijo (601..., 604...) no cuenta.
 */
class NumeroCelular
{
    private const PATRON = '/(?<!\d)(?:\+?\s*57[\s.\-]*)?(3(?:[\s.\-]*\d){9})(?!\d)/u';

    /** Devuelve los 10 dígitos del primer celular que encuentre, o null. */
    public static function detectar(?string $texto): ?string
    {
        if ($texto === null || ! preg_match(self::PATRON, $texto, $m)) {
            return null;
        }

        return (string) preg_replace('/\D/', '', $m[1]);
    }
}
