<?php

namespace App\Acciones;

use App\Enums\EstadoProgramado;
use App\Enums\Origen;
use App\Models\Bitacora;
use App\Models\Programado;
use Throwable;

/**
 * Manda un programado revisando los frenos. Lo usan el comando de cada minuto y el botón "Mandar ya".
 * Devuelve el estado en que quedó.
 */
class EnviarProgramado
{
    public function __construct(private EnviarWhatsApp $enviar, private ControlCampana $campanas) {}

    public function handle(Programado $p): EstadoProgramado
    {
        $p->loadMissing(['contacto.cuenta', 'plantilla', 'regla']);

        if ($p->contacto->cuenta->estado->frena()) {
            $p->pasarA(EstadoProgramado::Cancelado, 'cuenta_'.$p->contacto->cuenta->estado->value);

            return $p->estado;
        }
        if ($p->estado !== EstadoProgramado::Programado || $p->texto === null) {
            return $p->estado;
        }

        $toque = null;
        $origen = match (true) {
            $p->campana_id !== null => Origen::Campana,
            $p->regla_id !== null => Origen::Regla,
            default => Origen::Manual,
        };
        try {
            $toque = $this->enviar->handle($p->contacto, $p->texto, $origen, $p->plantilla, $p->regla);
            $p->pasarA(EstadoProgramado::Enviado);
        } catch (Throwable $e) {
            $p->intentos++;
            $p->save();
            Bitacora::anotar('envio_fallido', ['espacio_id' => $p->espacio_id, 'contacto_id' => $p->contacto_id], ['programado_id' => $p->id, 'intento' => $p->intentos]);
            if ($p->intentos >= (int) config('envios.intentos')) {
                $p->pasarA(EstadoProgramado::Fallido, 'gateway');
            }
        }

        if ($p->campana_id !== null) {
            $this->campanas->trasEnvio($p, $toque);
        }

        return $p->estado;
    }
}
