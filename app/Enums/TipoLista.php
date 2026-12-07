<?php

namespace App\Enums;

/**
 * Las tres listas del día. Las dos primeras mandan su mensaje cuando el dueño toca el botón de cada fila;
 * la de PBX sale sola, espaciada al azar y con reparto A/B.
 */
enum TipoLista: string
{
    case Llamar = 'llamar';
    case OnHold = 'on_hold';
    case Pbx = 'pbx';

    /** El evento que dispara el botón de cada fila; la de PBX no tiene botón. */
    public function evento(): ?string
    {
        return match ($this) {
            self::Llamar => 'dos_llamadas_sin_respuesta',
            self::OnHold => 'paso_a_on_hold',
            self::Pbx => null,
        };
    }

    public static function deEvento(string $evento): ?self
    {
        foreach (self::cases() as $tipo) {
            if ($tipo->evento() === $evento) {
                return $tipo;
            }
        }

        return null;
    }

    public function titulo(): string
    {
        return match ($this) {
            self::Llamar => 'Gente que voy a llamar hoy',
            self::OnHold => 'Gente que paso a on hold hoy',
            self::Pbx => 'Lista para conseguir números (PBX)',
        };
    }

    /** La plantilla base que se propone en el paso 2. */
    public function plantillaBase(): string
    {
        return match ($this) {
            self::Llamar => 'dos_llamadas_sin_respuesta',
            self::OnHold => 'paso_a_on_hold',
            self::Pbx => 'pbx_1',
        };
    }
}
