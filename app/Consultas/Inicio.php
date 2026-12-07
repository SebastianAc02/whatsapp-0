<?php

namespace App\Consultas;

use App\Acciones\ProbarConexion;
use App\Models\Espacio;

/**
 * Inicio: la guía (conectar y probar) mientras falte alguno de los dos, la pregunta de a quién le escribes hoy
 * y las listas que van en curso con su avance.
 */
class Inicio
{
    /** @return array<string, mixed> */
    public function datos(Espacio $e): array
    {
        $guia = ['conectado' => $e->conectado, 'prueba' => ProbarConexion::hecha()];

        return [
            'guia' => in_array(false, $guia, true) ? [...$guia, 'numero' => $e->numero] : null,
            'listas' => app(ResultadoCampana::class)->listas(true),
        ];
    }
}
