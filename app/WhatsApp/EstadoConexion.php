<?php

namespace App\WhatsApp;

enum EstadoConexion: string
{
    case Conectado = 'conectado';
    case EsperandoQr = 'esperando_qr';
    case Desconectado = 'desconectado';
}
