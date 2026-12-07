<?php

namespace App\Acciones;

use App\Models\Espacio;
use App\WhatsApp\WhatsAppGateway;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use ZipArchive;

/**
 * Exportar y borrar todo lo guardado de un espacio.
 */
class MisDatos
{
    public const TABLAS = ['cuentas', 'contactos', 'toques', 'plantillas', 'reglas', 'eventos_recibidos', 'programados', 'bitacora', 'campanas', 'campana_contactos'];

    public function __construct(private WhatsAppGateway $gateway) {}

    /** Devuelve la ruta de un zip temporal con un CSV por tabla. */
    public function exportar(Espacio $e): string
    {
        $ruta = tempnam(sys_get_temp_dir(), 'w0-').'.zip';
        $zip = new ZipArchive;
        if ($zip->open($ruta, ZipArchive::CREATE) !== true) {
            throw new RuntimeException('No se pudo crear el zip.');
        }

        foreach (self::TABLAS as $tabla) {
            $csv = fopen('php://temp', 'r+');
            if ($csv === false) {
                throw new RuntimeException('No se pudo crear el CSV.');
            }
            $filas = DB::table($tabla)->where('espacio_id', $e->id)->orderBy('id')->get();
            $columnas = $filas->isEmpty() ? DB::getSchemaBuilder()->getColumnListing($tabla) : array_keys((array) $filas->first());
            fputcsv($csv, $columnas, ',', '"', '');
            foreach ($filas as $fila) {
                fputcsv($csv, array_map(fn ($v) => $v === null ? '' : (string) $v, (array) $fila), ',', '"', '');
            }
            rewind($csv);
            $zip->addFromString("{$tabla}.csv", (string) stream_get_contents($csv));
            fclose($csv);
        }
        $zip->close();

        return $ruta;
    }

    public function borrar(Espacio $e): void
    {
        $this->gateway->cerrar($e);
        DB::transaction(function () use ($e) {
            foreach (array_reverse(self::TABLAS) as $tabla) {
                DB::table($tabla)->where('espacio_id', $e->id)->delete();
            }
            $e->delete();
        });
    }
}
