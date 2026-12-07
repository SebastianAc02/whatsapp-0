<?php

namespace App\Enums;

enum Origen: string
{
    case Manual = 'manual';
    case Celular = 'celular';
    case Regla = 'regla';
    case Campana = 'campana';
}
