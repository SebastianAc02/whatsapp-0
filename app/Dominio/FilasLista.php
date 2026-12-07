<?php

namespace App\Dominio;

use App\Models\Contacto;
use Illuminate\Http\UploadedFile;

/**
 * Las tres formas de decir a quién se le escribe, convertidas a las mismas filas:
 * un CSV, números pegados (uno por línea, con el nombre al lado si se quiere) o contactos elegidos.
 *
 * @phpstan-type Fila array{fila: int, empresa: string, nombre: string, telefono: string, ciudad: string, departamento: string}
 */
class FilasLista
{
    /** @return list<Fila> */
    public static function desdeCsv(UploadedFile $archivo): array
    {
        return LectorCsv::filas($archivo);
    }

    /**
     * Cada línea con un teléfono; lo que no es teléfono en la línea se toma como nombre.
     *
     * @return list<Fila>
     */
    public static function desdeTexto(string $texto): array
    {
        $filas = [];
        $n = 0;
        foreach (preg_split('/\r\n|\r|\n/', $texto) ?: [] as $linea) {
            if (trim($linea) === '') {
                continue;
            }
            $n++;
            $partes = array_map('trim', preg_split('/[,;\t]/', $linea) ?: []);
            $telefono = '';
            $resto = [];
            foreach ($partes as $parte) {
                if ($telefono === '' && preg_match_all('/\d/', $parte) >= 7) {
                    $telefono = $parte;
                } elseif ($parte !== '') {
                    $resto[] = $parte;
                }
            }
            if ($telefono === '') {
                $telefono = trim($linea);
                $resto = [];
            }
            $filas[] = ['fila' => $n, 'empresa' => '', 'nombre' => implode(' ', $resto), 'telefono' => $telefono, 'ciudad' => '', 'departamento' => ''];
        }

        return $filas;
    }

    /**
     * @param  list<int>  $ids
     * @return list<Fila>
     */
    public static function desdeContactos(array $ids): array
    {
        $filas = [];
        foreach (Contacto::with('cuenta')->whereIn('id', $ids)->orderBy('id')->get() as $i => $c) {
            $filas[] = [
                'fila' => $i + 1, 'empresa' => self::empresa($c), 'nombre' => (string) $c->nombre, 'telefono' => $c->telefono,
                'ciudad' => (string) $c->cuenta->ciudad, 'departamento' => (string) $c->cuenta->departamento,
            ];
        }

        return $filas;
    }

    /** La empresa de un contacto, vacía si la cuenta solo se llama como el número. */
    public static function empresa(Contacto $c): string
    {
        $nombre = (string) $c->cuenta->nombre;

        return preg_match('/^\+?\d+$/', $nombre) === 1 ? '' : $nombre;
    }
}
