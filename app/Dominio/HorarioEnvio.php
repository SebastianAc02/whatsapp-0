<?php

namespace App\Dominio;

use Carbon\CarbonImmutable;

/**
 * Ventana de envío: días y horas de config('envios.horario'), en la zona del espacio.
 * Devuelve la hora en la zona de la app, que es como se guarda.
 */
class HorarioEnvio
{
    public static function dentro(CarbonImmutable $momento, string $zona): bool
    {
        $local = $momento->setTimezone($zona);
        $h = config('envios.horario');
        $hora = $local->format('H:i');

        return in_array($local->dayOfWeekIso, $h['dias'], true) && $hora >= $h['desde'] && $hora < $h['hasta'];
    }

    public static function siguienteApertura(CarbonImmutable $desde, string $zona): CarbonImmutable
    {
        if (self::dentro($desde, $zona)) {
            return $desde->setTimezone(config('app.timezone'));
        }

        $h = config('envios.horario');
        [$hh, $mm] = array_map('intval', explode(':', $h['desde']));
        $dia = $desde->setTimezone($zona);
        $apertura = $dia->setTime($hh, $mm);

        if ($dia->format('H:i') >= $h['desde'] || ! in_array($dia->dayOfWeekIso, $h['dias'], true)) {
            $apertura = $apertura->addDay();
        }
        while (! in_array($apertura->dayOfWeekIso, $h['dias'], true)) {
            $apertura = $apertura->addDay();
        }

        return $apertura->setTimezone(config('app.timezone'));
    }
}
