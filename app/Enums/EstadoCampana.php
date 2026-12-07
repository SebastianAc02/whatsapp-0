<?php

namespace App\Enums;

enum EstadoCampana: string
{
    case Activa = 'activa';
    case Pausada = 'pausada';
    case Cancelada = 'cancelada';

}
