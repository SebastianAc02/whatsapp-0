<?php

namespace App\Acciones;

use App\Casts\Telefono;
use App\Dominio\LectorCsv;
use App\Models\Contacto;
use App\Models\Cuenta;
use Illuminate\Http\UploadedFile;

/**
 * Sube la lista de trabajo: empresa, nombre, telefono, ciudad, departamento.
 * Las filas se numeran desde 1 sin contar el encabezado.
 */
class ImportarCsv
{
    /**
     * @return array{creadas: int, repetidas: list<int>, invalidas: list<int>}
     */
    public function handle(UploadedFile $f): array
    {
        $resultado = ['creadas' => 0, 'repetidas' => [], 'invalidas' => []];

        foreach (LectorCsv::filas($f) as $r) {
            $telefono = self::telefono($r['telefono']);

            if ($telefono === null || $r['empresa'] === '') {
                $resultado['invalidas'][] = $r['fila'];

                continue;
            }
            if (Contacto::where('telefono', $telefono)->exists()) {
                $resultado['repetidas'][] = $r['fila'];

                continue;
            }

            self::alta($r, $telefono);
            $resultado['creadas']++;
        }

        return $resultado;
    }

    /** La misma normalización y validación de teléfono para el CSV y para un número suelto. */
    public static function telefono(string $entrada): ?string
    {
        return Telefono::normalizar($entrada, (string) config('envios.pais'));
    }

    /**
     * Crea el contacto en la lista de trabajo, con su cuenta.
     *
     * @param  array{empresa: string, nombre: string, ciudad: string, departamento: string}  $r
     */
    public static function alta(array $r, string $telefono): Contacto
    {
        $cuenta = Cuenta::firstOrCreate(['nombre' => $r['empresa']], ['ciudad' => $r['ciudad'] ?: null, 'departamento' => $r['departamento'] ?: null]);

        return Contacto::create(['cuenta_id' => $cuenta->id, 'nombre' => $r['nombre'] ?: null, 'telefono' => $telefono]);
    }
}
