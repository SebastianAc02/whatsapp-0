<?php

namespace App\Dominio;

use Illuminate\Http\UploadedFile;

/**
 * Lee un CSV de contactos con separador coma o punto y coma.
 * Si la primera línea es un encabezado con nombres conocidos, las columnas se toman por nombre;
 * si no, en el orden empresa, nombre, telefono, ciudad, departamento.
 * Las filas se numeran desde 1 sin contar el encabezado. Acepta UTF-8 y Latin-1.
 */
class LectorCsv
{
    public const COLUMNAS = ['empresa', 'nombre', 'telefono', 'ciudad', 'departamento'];

    /**
     * @return list<array{fila: int, empresa: string, nombre: string, telefono: string, ciudad: string, departamento: string}>
     */
    public static function filas(UploadedFile $f): array
    {
        $contenido = (string) file_get_contents($f->getRealPath());
        // Excel en español guarda en Latin-1 (Windows-1252): se pasa a UTF-8 para no romper tildes ni la ñ.
        if (! mb_check_encoding($contenido, 'UTF-8')) {
            $contenido = mb_convert_encoding($contenido, 'UTF-8', 'Windows-1252');
        }
        $lineas = preg_split('/\r\n|\r|\n/', ltrim($contenido, "\xEF\xBB\xBF")) ?: [];
        $separador = substr_count($lineas[0] ?? '', ';') > substr_count($lineas[0] ?? '', ',') ? ';' : ',';

        $posiciones = array_flip(self::COLUMNAS);
        if (str_contains(mb_strtolower($lineas[0] ?? ''), 'empresa')) {
            $encabezado = array_map(fn ($c) => self::sinTildes(mb_strtolower(trim($c))), str_getcsv((string) array_shift($lineas), $separador, '"', ''));
            $porNombre = array_intersect(self::COLUMNAS, $encabezado);
            if (in_array('empresa', $porNombre, true) && in_array('telefono', $porNombre, true)) {
                $posiciones = [];
                foreach (self::COLUMNAS as $columna) {
                    $indice = array_search($columna, $encabezado, true);
                    $posiciones[$columna] = $indice === false ? null : $indice;
                }
            }
        }

        $filas = [];
        $fila = 0;
        foreach ($lineas as $linea) {
            if (trim($linea) === '') {
                continue;
            }
            $fila++;
            $valores = array_map('trim', str_getcsv($linea, $separador, '"', ''));
            $registro = ['fila' => $fila];
            foreach (self::COLUMNAS as $columna) {
                $indice = $posiciones[$columna];
                $registro[$columna] = $indice === null ? '' : (string) ($valores[$indice] ?? '');
            }
            $filas[] = $registro;
        }

        return $filas;
    }

    private static function sinTildes(string $texto): string
    {
        return strtr($texto, ['á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u']);
    }
}
