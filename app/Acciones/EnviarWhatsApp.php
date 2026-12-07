<?php

namespace App\Acciones;

use App\Dominio\PlantillaRedactor;
use App\Enums\Direccion;
use App\Enums\Origen;
use App\Models\Bitacora;
use App\Models\Contacto;
use App\Models\Espacio;
use App\Models\Plantilla;
use App\Models\Regla;
use App\Models\Toque;
use App\WhatsApp\WhatsAppGateway;

class EnviarWhatsApp
{
    public function __construct(private WhatsAppGateway $gateway) {}

    public function handle(Contacto $c, string $texto, Origen $o, ?Plantilla $p = null, ?Regla $r = null): Toque
    {
        $espacio = Espacio::findOrFail($c->espacio_id);
        $id = $this->gateway->enviar($espacio, $c->telefono, $texto);

        $toque = Toque::create([
            'espacio_id' => $espacio->id,
            'contacto_id' => $c->id,
            'direccion' => Direccion::Sale,
            'texto' => $texto,
            'origen' => $o,
            'plantilla_id' => $p?->id,
            'regla_id' => $r?->id,
            'editado' => $p !== null && PlantillaRedactor::redactar($p, $c) !== $texto,
            'id_mensaje' => $id,
            'enviado_en' => now(),
        ]);

        Bitacora::anotar('mensaje_enviado', ['espacio_id' => $espacio->id, 'contacto_id' => $c->id], [
            'origen' => $o->value, 'plantilla_id' => $p?->id, 'regla_id' => $r?->id, 'editado' => $toque->editado,
        ]);

        return $toque;
    }
}
