<?php

namespace App\WhatsApp;

use App\Casts\Telefono;
use Carbon\CarbonImmutable;

/**
 * Traduce los payloads de Evolution v2. Lo comparten el gateway real y el falso.
 */
trait LeePayloadEvolution
{
    /** @param array<string, mixed> $payload */
    public function leerWebhook(array $payload): ?MensajeEntrante
    {
        $evento = strtolower(str_replace('_', '.', (string) ($payload['event'] ?? '')));
        if ($evento !== 'messages.upsert' || ! is_array($payload['data'] ?? null)) {
            return null;
        }

        return $this->leerMensaje((string) ($payload['instance'] ?? ''), $payload['data']);
    }

    /** @param array<string, mixed> $payload */
    public function leerConexion(array $payload): ?EstadoConexion
    {
        $evento = strtolower(str_replace('_', '.', (string) ($payload['event'] ?? '')));
        if ($evento !== 'connection.update') {
            return null;
        }

        return $this->traducirEstado((string) data_get($payload, 'data.state', ''));
    }

    protected function traducirEstado(string $estado): EstadoConexion
    {
        return match ($estado) {
            'open' => EstadoConexion::Conectado,
            'connecting' => EstadoConexion::EsperandoQr,
            default => EstadoConexion::Desconectado,
        };
    }

    /** @param array<string, mixed> $data */
    protected function leerMensaje(string $instancia, array $data): ?MensajeEntrante
    {
        $id = data_get($data, 'key.id');
        if (! is_string($id) || $id === '') {
            return null;
        }

        $texto = data_get($data, 'message.conversation')
            ?? data_get($data, 'message.extendedTextMessage.text')
            ?? data_get($data, 'message.imageMessage.caption')
            ?? data_get($data, 'message.videoMessage.caption');

        $marca = data_get($data, 'messageTimestamp');
        $fecha = is_numeric($marca) ? CarbonImmutable::createFromTimestamp((int) $marca) : CarbonImmutable::now();

        return new MensajeEntrante(
            instancia: $instancia,
            telefono: $this->telefonoDe($data),
            deMi: (bool) data_get($data, 'key.fromMe', false),
            texto: is_string($texto) ? $texto : null,
            idMensaje: $id,
            fecha: $fecha,
        );
    }

    /** @param array<string, mixed> $data */
    protected function telefonoDe(array $data): ?string
    {
        $jid = (string) data_get($data, 'key.remoteJid', '');
        $pais = (string) config('envios.pais');

        if (str_ends_with($jid, '@s.whatsapp.net')) {
            return Telefono::normalizar($jid, $pais);
        }

        if (str_ends_with($jid, '@lid')) {
            foreach (['key.remoteJidAlt', 'key.senderPn', 'senderPn'] as $campo) {
                $alterno = data_get($data, $campo);
                if (is_string($alterno) && $alterno !== '') {
                    return Telefono::normalizar($alterno, $pais);
                }
            }
        }

        return null;
    }
}
