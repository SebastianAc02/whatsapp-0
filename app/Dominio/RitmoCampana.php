<?php

namespace App\Dominio;

use Carbon\CarbonImmutable;

/**
 * Horas de salida de una campaña: cada envío a un intervalo al azar, uniforme entre el mínimo y el máximo
 * y en segundos, para que no haya patrón. Lo que cae fuera del horario pasa a la siguiente apertura,
 * también con su intervalo al azar.
 */
class RitmoCampana
{
    /** Tope del intervalo máximo, para que un envío siempre quepa en la ventana del día. */
    public const MAXIMO_MINUTOS = 240;

    /**
     * @param  bool  $primeroYa  el primero sale en $desde si está dentro del horario (al crear o reanudar)
     * @return list<CarbonImmutable>
     */
    public static function planificar(CarbonImmutable $desde, int $cantidad, int $minimo, int $maximo, string $zona, bool $primeroYa = true): array
    {
        $horas = [];
        $t = $desde;
        for ($i = 0; $i < $cantidad; $i++) {
            if ($i > 0 || ! $primeroYa) {
                $t = $t->addSeconds(self::intervalo($minimo, $maximo));
            }
            while (! HorarioEnvio::dentro($t, $zona)) {
                $t = HorarioEnvio::siguienteApertura($t, $zona)->addSeconds(self::intervalo($minimo, $maximo));
            }
            $horas[] = $t;
        }

        return $horas;
    }

    public static function intervalo(int $minimo, int $maximo): int
    {
        return random_int($minimo * 60, $maximo * 60);
    }
}
