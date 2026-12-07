<?php

namespace App\Dominio;

use App\Models\Plantilla;
use Carbon\CarbonImmutable;

/**
 * Qué tienen en común los mensajes que reciben respuesta. Sin IA: rasgos del texto y la hora.
 */
class Hallazgos
{
    public const DIAS = [1 => 'lunes', 2 => 'martes', 3 => 'miércoles', 4 => 'jueves', 5 => 'viernes', 6 => 'sábado', 7 => 'domingo'];

    /** @return array<string, string> rasgo => cómo se dice en una frase */
    public static function rasgos(): array
    {
        $base = [
            'corto' => 'son cortos (menos de 200 caracteres)',
            'nombra_ciudad' => 'nombran la ciudad',
            'nombra_empresa' => 'nombran la empresa',
            'pide_llamada' => 'piden una llamada',
            'pide_reunion' => 'piden una reunión',
            'manana' => 'salen en la mañana',
        ];
        foreach (self::DIAS as $n => $dia) {
            $base['dia_'.$n] = "salen un {$dia}";
        }

        return $base;
    }

    /** @return array<string, string> rasgo => cómo se pide en una plantilla */
    public static function sugerencias(): array
    {
        $base = [
            'corto' => 'sea corta (menos de 200 caracteres)',
            'nombra_ciudad' => 'nombre la ciudad',
            'nombra_empresa' => 'nombre la empresa',
            'pide_llamada' => 'pida una llamada',
            'pide_reunion' => 'pida una reunión',
            'manana' => 'salga en la mañana',
        ];
        foreach (self::DIAS as $n => $dia) {
            $base['dia_'.$n] = "salga un {$dia}";
        }

        return $base;
    }

    /**
     * @param  array{texto: string, en: CarbonImmutable, ciudad: string|null, empresa: string}  $e
     * @return array<string, bool>
     */
    public static function rasgosDe(array $e): array
    {
        $texto = mb_strtolower($e['texto']);
        $contiene = fn (?string $s) => $s !== null && trim($s) !== '' && str_contains($texto, mb_strtolower($s));
        $dias = implode('|', array_slice(self::DIAS, 0, 5));
        $r = [
            'corto' => mb_strlen($e['texto']) < 200,
            'nombra_ciudad' => $contiene($e['ciudad']),
            'nombra_empresa' => $contiene($e['empresa']),
            'pide_llamada' => (bool) preg_match('/llamar|llamo/u', $texto),
            'pide_reunion' => (bool) preg_match("/reunión|reunion|agendar|{$dias}|miercoles/u", $texto),
            'manana' => $e['en']->hour < 12,
        ];
        foreach (self::DIAS as $n => $dia) {
            $r['dia_'.$n] = $e['en']->dayOfWeekIso === $n;
        }

        return $r;
    }

    /**
     * @return list<array{rasgo: string, con: array{envios: int, respuestas: int}, sin: array{envios: int, respuestas: int}, muestraChica: bool}>
     */
    public static function calcular(): array
    {
        $envios = Envios::conRespuesta();
        $minima = (int) config('envios.muestra_minima');
        $salida = [];

        foreach (array_keys(self::rasgos()) as $rasgo) {
            $g = ['con' => ['envios' => 0, 'respuestas' => 0], 'sin' => ['envios' => 0, 'respuestas' => 0]];
            foreach ($envios as $e) {
                $lado = self::rasgosDe($e)[$rasgo] ? 'con' : 'sin';
                $g[$lado]['envios']++;
                $g[$lado]['respuestas'] += (int) $e['respondio'];
            }
            if ($envios === []) {
                continue;
            }
            $salida[] = ['rasgo' => $rasgo, 'con' => $g['con'], 'sin' => $g['sin'], 'muestraChica' => $g['con']['envios'] < $minima || $g['sin']['envios'] < $minima];
        }

        return $salida;
    }

    /** @return list<string> */
    public static function propuestas(): array
    {
        $frases = self::rasgos();
        $propuestas = [];

        foreach (self::calcular() as $h) {
            if ($h['muestraChica']) {
                continue;
            }
            $tasaCon = $h['con']['respuestas'] / $h['con']['envios'];
            $tasaSin = $h['sin']['respuestas'] / $h['sin']['envios'];
            if (abs($tasaCon - $tasaSin) < 0.10) {
                continue;
            }
            $frase = $frases[$h['rasgo']];
            $sugerencia = self::sugerencias()[$h['rasgo']];
            [$a, $b, $grupo, $prueba] = $tasaCon > $tasaSin
                ? [$h['con'], $h['sin'], $frase, $sugerencia]
                : [$h['sin'], $h['con'], 'no '.$frase, 'no '.$sugerencia];
            $propuestas[] = "Los mensajes que {$grupo} tuvieron {$a['respuestas']} de {$a['envios']} respuestas contra {$b['respuestas']} de {$b['envios']}. Prueba una plantilla que {$prueba}.";
        }

        return [...$propuestas, ...self::versiones()];
    }

    /** @return list<string> */
    private static function versiones(): array
    {
        $minima = (int) config('envios.muestra_minima');
        $por = collect(Metricas::respuestaPorPlantilla())->keyBy('plantilla_id');
        $plantillas = Plantilla::whereIn('id', $por->keys())->get()->keyBy('id');
        $frases = [];

        foreach ($plantillas as $p) {
            $anterior = $plantillas->first(fn (Plantilla $o) => $o->nombre === $p->nombre && $o->version === $p->version - 1);
            $actual = $por[$p->id];
            $previa = $anterior === null ? null : $por[$anterior->id];
            if ($previa === null || $actual['envios'] < $minima || $previa['envios'] < $minima) {
                continue;
            }
            $frases[] = "La plantilla {$p->nombre} v{$p->version} tuvo {$actual['respuestas']} de {$actual['envios']} respuestas contra {$previa['respuestas']} de {$previa['envios']} de la v{$anterior->version}.";
        }

        return $frases;
    }
}
