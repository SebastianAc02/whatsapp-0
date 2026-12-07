<?php

namespace App\Dominio;

use App\Models\Espacio;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Los mensajes que salieron, cada uno con si tuvo respuesta en 48 horas.
 * Se calcula en PHP y no en SQL porque la ventana de 48 horas se escribe distinto en SQLite y en Postgres.
 */
class Envios
{
    /**
     * @return list<array{plantilla_id: int|null, regla_id: int|null, origen: string|null, texto: string, editado: bool, en: CarbonImmutable, respondio: bool, ciudad: string|null, empresa: string}>
     */
    public static function conRespuesta(): array
    {
        $espacioId = Espacio::actual()?->id;
        $zona = Espacio::actual()->zona_horaria ?? (string) config('envios.zona_horaria');

        $entrantes = [];
        foreach (DB::table('toques')->where('espacio_id', $espacioId)->where('direccion', 'entra')->orderBy('enviado_en')->get(['contacto_id', 'enviado_en']) as $t) {
            $entrantes[$t->contacto_id][] = CarbonImmutable::parse($t->enviado_en, 'UTC');
        }

        $envios = [];
        $salidas = DB::table('toques')
            ->join('contactos', 'contactos.id', '=', 'toques.contacto_id')
            ->join('cuentas', 'cuentas.id', '=', 'contactos.cuenta_id')
            ->where('toques.espacio_id', $espacioId)->where('toques.direccion', 'sale')
            ->get(['toques.contacto_id', 'toques.plantilla_id', 'toques.regla_id', 'toques.origen', 'toques.texto', 'toques.editado', 'toques.enviado_en', 'cuentas.ciudad', 'cuentas.nombre as empresa']);

        foreach ($salidas as $s) {
            $en = CarbonImmutable::parse($s->enviado_en, 'UTC');
            $limite = $en->addHours(48);
            $respondio = false;
            foreach ($entrantes[$s->contacto_id] ?? [] as $entra) {
                if ($entra->greaterThan($en) && $entra->lessThanOrEqualTo($limite)) {
                    $respondio = true;
                    break;
                }
            }
            $envios[] = [
                'plantilla_id' => $s->plantilla_id === null ? null : (int) $s->plantilla_id,
                'regla_id' => $s->regla_id === null ? null : (int) $s->regla_id,
                'origen' => $s->origen,
                'texto' => (string) $s->texto,
                'editado' => (bool) $s->editado,
                'en' => $en->setTimezone($zona),
                'respondio' => $respondio,
                'ciudad' => $s->ciudad,
                'empresa' => (string) $s->empresa,
            ];
        }

        return $envios;
    }
}
