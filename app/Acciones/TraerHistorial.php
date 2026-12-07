<?php

namespace App\Acciones;

use App\Enums\Direccion;
use App\Enums\Origen;
use App\Models\Bitacora;
use App\Models\Contacto;
use App\Models\Espacio;
use App\Models\Toque;
use App\WhatsApp\WhatsAppGateway;
use Carbon\CarbonImmutable;
use Illuminate\Http\UploadedFile;

/**
 * Historial viejo de un solo chat, solo cuando el vendedor lo pide.
 * Dos caminos: el gateway (si Evolution lo trae) o el .txt que exporta WhatsApp de ese chat.
 * Los dos son únicos por id de mensaje: correrlo dos veces no duplica.
 */
class TraerHistorial
{
    public function __construct(private WhatsAppGateway $gateway) {}

    public function handle(Contacto $c): int
    {
        $creados = 0;
        foreach ($this->gateway->historial(Espacio::findOrFail($c->espacio_id), $c->telefono) as $m) {
            if ($m->telefono !== $c->telefono) {
                continue;
            }
            $creados += (int) $this->guardar($c, $m->idMensaje, $m->deMi, $m->texto, $m->fecha);
        }
        $this->anotar($c, 'gateway', $creados);

        return $creados;
    }

    /**
     * Lee la exportación de WhatsApp ("Exportar chat", sin archivos). Los mensajes de $autorContacto entran;
     * los demás salen desde el celular del vendedor.
     */
    public function desdeExportacion(Contacto $c, UploadedFile $archivo, string $autorContacto, string $zona): int
    {
        $texto = str_replace(["\u{202F}", "\u{00A0}", "\u{200E}", "\u{200F}"], [' ', ' ', '', ''], (string) file_get_contents($archivo->getRealPath()));
        $patron = '/^\[?(\d{1,2})\/(\d{1,2})\/(\d{2,4}),?\s+(\d{1,2}):(\d{2})(?::(\d{2}))?\s*([ap])?\.?\s?(?:m\.?)?\]?\s*(?:-\s*)?([^:]{1,60}):\s?(.*)$/iu';
        $mensajes = [];

        foreach (preg_split('/\r\n|\r|\n/', ltrim($texto, "\xEF\xBB\xBF")) ?: [] as $linea) {
            if (preg_match($patron, $linea, $m)) {
                [$d, $mes, $a, $h, $min, $s, $ampm, $autor, $cuerpo] = array_slice($m, 1);
                $hora = (int) $h % 12 + (strtolower($ampm) === 'p' ? 12 : ($ampm === '' ? (int) $h - (int) $h % 12 : 0));
                $anio = strlen($a) === 2 ? 2000 + (int) $a : (int) $a;
                $fecha = CarbonImmutable::create($anio, (int) $mes, (int) $d, $hora, (int) $min, (int) ($s ?: 0), $zona);
                $mensajes[] = ['autor' => trim($autor), 'texto' => $cuerpo, 'fecha' => $fecha];
            } elseif ($mensajes !== [] && trim($linea) !== '') {
                $mensajes[count($mensajes) - 1]['texto'] .= "\n".$linea;
            }
        }

        $creados = 0;
        $clave = mb_strtolower(trim($autorContacto));
        foreach ($mensajes as $m) {
            if ($m['fecha'] === null) {
                continue;
            }
            $entra = $clave !== '' && str_contains(mb_strtolower($m['autor']), $clave);
            $id = 'TXT-'.sha1($c->id.'|'.$m['fecha']->toIso8601String().'|'.$m['autor'].'|'.$m['texto']);
            $creados += (int) $this->guardar($c, $id, ! $entra, $m['texto'], $m['fecha']);
        }
        $this->anotar($c, 'exportacion', $creados);

        return $creados;
    }

    private function guardar(Contacto $c, string $id, bool $deMi, ?string $texto, CarbonImmutable $fecha): bool
    {
        return Toque::firstOrCreate(
            ['espacio_id' => $c->espacio_id, 'id_mensaje' => $id],
            [
                'contacto_id' => $c->id,
                'direccion' => $deMi ? Direccion::Sale : Direccion::Entra,
                'origen' => $deMi ? Origen::Celular : null,
                'texto' => $texto,
                'enviado_en' => $fecha->setTimezone(config('app.timezone')),
            ],
        )->wasRecentlyCreated;
    }

    private function anotar(Contacto $c, string $fuente, int $creados): void
    {
        Bitacora::anotar('historial_traido', ['espacio_id' => $c->espacio_id, 'contacto_id' => $c->id], ['fuente' => $fuente, 'creados' => $creados]);
    }
}
