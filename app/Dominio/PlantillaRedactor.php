<?php

namespace App\Dominio;

use App\Models\Contacto;
use App\Models\Plantilla;

/**
 * Llena una plantilla con los datos de un contacto: {nombre}, {empresa}, {ciudad} y {departamento}.
 * {nombre} es el saludo (nombre de pila). Sin saludo, una plantilla que arranca con "{nombre}, " o
 * "Hola {nombre}, " se manda sin ese comienzo, para no dejar "Hola ,".
 */
class PlantillaRedactor
{
    public const VARIABLES = ['nombre', 'empresa', 'ciudad', 'departamento'];

    /** @return array<string, string|null> */
    private static function valores(Contacto $c): array
    {
        $c->loadMissing('cuenta');

        return [
            'nombre' => $c->saludo,
            'empresa' => FilasLista::empresa($c) ?: null,
            'ciudad' => $c->cuenta->ciudad,
            'departamento' => $c->cuenta->departamento,
        ];
    }

    /** El texto final, o null si falta un dato que la plantilla pide. */
    public static function redactar(Plantilla|string $plantilla, Contacto $c): ?string
    {
        $texto = self::sinSaludoVacio(self::texto($plantilla), $c);
        if (self::faltantesEn($texto, $c) !== []) {
            return null;
        }
        $valores = self::valores($c);

        return (string) preg_replace_callback('/\{(nombre|empresa|ciudad|departamento)\}/i', fn ($m) => trim((string) $valores[strtolower($m[1])]), $texto);
    }

    /** @return list<string> datos que la plantilla pide y el contacto no tiene */
    public static function faltantes(Plantilla|string $plantilla, Contacto $c): array
    {
        return self::faltantesEn(self::sinSaludoVacio(self::texto($plantilla), $c), $c);
    }

    /** @return list<string> variables escritas entre llaves que no existen, por ejemplo {telefono} */
    public static function desconocidas(string $texto): array
    {
        preg_match_all('/\{([^{}\s]{1,30})\}/u', $texto, $m);

        return array_values(array_unique(array_filter($m[1], fn (string $v) => ! in_array(mb_strtolower($v), self::VARIABLES, true))));
    }

    /** Frase para el dueño cuando escribió una variable que no existe. */
    public static function errorDesconocidas(string $texto): ?string
    {
        $malas = self::desconocidas($texto);
        if ($malas === []) {
            return null;
        }
        $lista = implode(', ', array_map(fn ($v) => '{'.$v.'}', $malas));

        return (count($malas) === 1 ? "{$lista} no existe." : "{$lista} no existen.").' Puedes usar {nombre}, {empresa}, {ciudad} y {departamento}.';
    }

    private static function texto(Plantilla|string $plantilla): string
    {
        return $plantilla instanceof Plantilla ? $plantilla->texto : $plantilla;
    }

    private static function sinSaludoVacio(string $texto, Contacto $c): string
    {
        if (trim((string) $c->saludo) !== '') {
            return $texto;
        }
        if (preg_match('/^\s*(?:hola\s+)?\{nombre\}\s*,\s*/iu', $texto, $m) !== 1) {
            return $texto;
        }
        $resto = mb_substr($texto, mb_strlen($m[0]));

        return mb_strtoupper(mb_substr($resto, 0, 1)).mb_substr($resto, 1);
    }

    /** @return list<string> */
    private static function faltantesEn(string $texto, Contacto $c): array
    {
        preg_match_all('/\{(nombre|empresa|ciudad|departamento)\}/i', $texto, $m);
        $valores = self::valores($c);
        $usados = array_values(array_unique(array_map('strtolower', $m[1])));

        return array_values(array_filter($usados, fn (string $campo) => trim((string) $valores[$campo]) === ''));
    }
}
