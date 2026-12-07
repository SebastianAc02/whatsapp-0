<?php

namespace App\Dominio;

use App\Models\Contacto;
use App\Models\Plantilla;

/**
 * Llena los espacios de una plantilla: [Nombre], [empresa], [ciudad], [departamento].
 * Las plantillas de campaña usan llaves: {empresa}, {ciudad}, {departamento}, {nombre}.
 */
class PlantillaRedactor
{
    /** @return array<string, string|null> */
    private static function valores(Contacto $c): array
    {
        $c->loadMissing('cuenta');

        return [
            'nombre' => $c->nombre,
            'empresa' => $c->cuenta->nombre,
            'ciudad' => $c->cuenta->ciudad,
            'departamento' => $c->cuenta->departamento,
        ];
    }

    public static function redactar(Plantilla $p, Contacto $c): ?string
    {
        if (self::faltantes($p, $c) !== []) {
            return null;
        }
        $valores = self::valores($c);

        return (string) preg_replace_callback('/\[(nombre|empresa|ciudad|departamento)\]/i', fn ($m) => (string) $valores[strtolower($m[1])], $p->texto);
    }

    /** @return list<string> */
    public static function faltantes(Plantilla $p, Contacto $c): array
    {
        preg_match_all('/\[(nombre|empresa|ciudad|departamento)\]/i', $p->texto, $m);
        $valores = self::valores($c);
        $usados = array_values(array_unique(array_map('strtolower', $m[1])));

        return array_values(array_filter($usados, fn (string $campo) => trim((string) $valores[$campo]) === ''));
    }

    /** Redacta el texto de una plantilla de campaña; null si a la fila le falta un dato que pide. */
    public static function redactarLlaves(string $texto, Contacto $c): ?string
    {
        if (self::faltantesLlaves($texto, $c) !== []) {
            return null;
        }
        $valores = self::valores($c);

        return (string) preg_replace_callback('/\{(nombre|empresa|ciudad|departamento)\}/i', fn ($m) => (string) $valores[strtolower($m[1])], $texto);
    }

    /** @return list<string> */
    public static function faltantesLlaves(string $texto, Contacto $c): array
    {
        preg_match_all('/\{(nombre|empresa|ciudad|departamento)\}/i', $texto, $m);
        $valores = self::valores($c);
        $usados = array_values(array_unique(array_map('strtolower', $m[1])));

        return array_values(array_filter($usados, fn (string $campo) => trim((string) $valores[$campo]) === ''));
    }
}
