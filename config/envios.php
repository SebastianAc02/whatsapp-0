<?php

return [
    'horario' => ['dias' => [1, 2, 3, 4, 5], 'desde' => '08:00', 'hasta' => '18:00'],
    'intentos' => 3,
    'pais' => '57',
    'muestra_minima' => 10,
    'zona_horaria' => 'America/Bogota',
    'gateway' => env('WHATSAPP_GATEWAY', 'evolution'),
];
