<?php

namespace App\WhatsApp;

use App\Models\Espacio;

interface WhatsAppGateway
{
    /** Crea la instancia si no existe, registra el webhook y devuelve el QR en base64. */
    public function conectar(Espacio $e): string;

    public function estadoConexion(Espacio $e): EstadoConexion;

    /** Devuelve el id del mensaje enviado. */
    public function enviar(Espacio $e, string $telefono, string $texto): string;

    /** @param array<string, mixed> $payload */
    public function leerWebhook(array $payload): ?MensajeEntrante;

    /** @param array<string, mixed> $payload */
    public function leerConexion(array $payload): ?EstadoConexion;

    /** @return list<MensajeEntrante> */
    public function historial(Espacio $e, string $telefono, int $limite = 50): array;

    /** Pregunta en el momento si el número tiene WhatsApp y, si se conoce, su nombre de perfil. */
    public function perfil(Espacio $e, string $telefono): PerfilWhatsApp;

    /** Cierra la sesión y borra la instancia. */
    public function cerrar(Espacio $e): void;
}
