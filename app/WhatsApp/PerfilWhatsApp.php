<?php

namespace App\WhatsApp;

/**
 * Lo que WhatsApp dice de un número en el momento de preguntar. No se guarda en ninguna parte.
 * El nombre solo llega si Evolution ya lo conoce; con los contactos sin guardar casi siempre viene vacío.
 */
final readonly class PerfilWhatsApp
{
    public function __construct(
        public bool $tieneWhatsApp,
        public ?string $nombre = null,
    ) {}
}
