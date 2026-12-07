<?php

namespace App\Enums;

enum EstadoCuenta: string
{
    case Activa = 'activa';
    case OnHold = 'on_hold';
    case DijoNo = 'dijo_no';
    case FueraIcp = 'fuera_icp';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Activa => 'Activa',
            self::OnHold => 'On hold',
            self::DijoNo => 'Dijo que no',
            self::FueraIcp => 'Fuera de ICP',
        };
    }

    public function frena(): bool
    {
        return $this === self::DijoNo || $this === self::FueraIcp;
    }
}
