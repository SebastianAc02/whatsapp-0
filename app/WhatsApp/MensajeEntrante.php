<?php

namespace App\WhatsApp;

use Carbon\CarbonImmutable;

final readonly class MensajeEntrante
{
    public function __construct(
        public string $instancia,
        public ?string $telefono,
        public bool $deMi,
        public ?string $texto,
        public string $idMensaje,
        public CarbonImmutable $fecha,
    ) {}
}
