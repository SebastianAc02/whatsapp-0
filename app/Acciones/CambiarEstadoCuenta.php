<?php

namespace App\Acciones;

use App\Enums\EstadoCuenta;
use App\Enums\EstadoProgramado;
use App\Models\Bitacora;
use App\Models\Cuenta;
use App\Models\Programado;

class CambiarEstadoCuenta
{
    public function handle(Cuenta $cuenta, EstadoCuenta $nuevo): void
    {
        $antes = $cuenta->estado;
        if ($antes === EstadoCuenta::OnHold && $nuevo === EstadoCuenta::Activa) {
            $cuenta->ciclo++;
        }
        $cuenta->estado = $nuevo;
        $cuenta->save();

        if ($nuevo->frena()) {
            Programado::whereIn('contacto_id', $cuenta->contactos()->select('id'))
                ->whereIn('estado', [EstadoProgramado::Programado, EstadoProgramado::FaltaDato])
                ->update(['estado' => EstadoProgramado::Cancelado, 'motivo' => 'cuenta_'.$nuevo->value]);
        }

        Bitacora::anotar('cuenta_estado', [], ['cuenta_id' => $cuenta->id, 'de' => $antes->value, 'a' => $nuevo->value]);
    }
}
