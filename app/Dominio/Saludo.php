<?php

namespace App\Dominio;

/**
 * Saca el nombre de pila con el que se saluda a alguien a partir de lo que esté guardado como nombre.
 * "Ing. Duber Pérez - WiFi Max" queda "Duber"; si no queda un nombre de al menos 2 letras, queda vacío.
 */
class Saludo
{
    private const TITULOS = ['ing', 'ingeniero', 'ingeniera', 'dr', 'dra', 'doctor', 'doctora', 'sr', 'sra', 'srta', 'señor', 'señora', 'lic', 'licenciado', 'licenciada', 'don', 'doña'];

    public static function de(?string $nombre): ?string
    {
        $texto = self::sinEmojis((string) $nombre);
        $texto = preg_split('/[,|(\-–]|\s+de\s+/iu', $texto)[0] ?? '';
        $palabras = preg_split('/\s+/u', trim($texto), -1, PREG_SPLIT_NO_EMPTY) ?: [];

        while ($palabras !== [] && in_array(rtrim(mb_strtolower($palabras[0]), '.'), self::TITULOS, true)) {
            array_shift($palabras);
        }

        $primera = preg_replace('/[^\p{L}\']/u', '', $palabras[0] ?? '') ?? '';
        if (mb_strlen($primera) < 2) {
            return null;
        }

        return mb_strtoupper(mb_substr($primera, 0, 1)).mb_strtolower(mb_substr($primera, 1));
    }

    /** Quita emojis y los caracteres invisibles que los acompañan. */
    public static function sinEmojis(string $texto): string
    {
        $limpio = preg_replace('/[\p{Extended_Pictographic}\x{FE0F}\x{200D}\x{20E3}\x{1F3FB}-\x{1F3FF}]/u', '', $texto) ?? $texto;

        return trim(preg_replace('/\s{2,}/u', ' ', $limpio) ?? $limpio);
    }
}
