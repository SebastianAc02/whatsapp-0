<?php

namespace App\Enums;

enum EstadoProgramado: string
{
    case Programado = 'programado';
    case FaltaDato = 'falta_dato';
    case Enviado = 'enviado';
    case Frenado = 'frenado';
    case Cancelado = 'cancelado';
    case Fallido = 'fallido';

    public function puedePasarA(self $nuevo): bool
    {
        return match ($this) {
            self::Programado => in_array($nuevo, [self::Programado, self::Enviado, self::Frenado, self::Cancelado, self::Fallido], true),
            self::FaltaDato => in_array($nuevo, [self::Programado, self::FaltaDato, self::Frenado, self::Cancelado], true),
            default => false,
        };
    }

    public function pendiente(): bool
    {
        return $this === self::Programado || $this === self::FaltaDato;
    }

    public function etiqueta(): string
    {
        return match ($this) {
            self::Programado => 'Programado',
            self::FaltaDato => 'Falta un dato',
            self::Enviado => 'Enviado',
            self::Frenado => 'Frenado',
            self::Cancelado => 'Cancelado',
            self::Fallido => 'Fallido',
        };
    }
}
