<?php

namespace App\WhatsApp;

use App\Models\Espacio;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;

class EvolutionGateway implements WhatsAppGateway
{
    use LeePayloadEvolution;

    public function conectar(Espacio $e): string
    {
        if (! $this->existe($e)) {
            $respuesta = $this->http()->post('/instance/create', [
                'instanceName' => $e->instancia,
                'integration' => 'WHATSAPP-BAILEYS',
                'qrcode' => true,
                'syncFullHistory' => false,
                'groupsIgnore' => true,
                'webhook' => $this->webhook($e),
            ]);

            $qr = $respuesta->json('qrcode.base64');
            if (is_string($qr) && $qr !== '') {
                return $qr;
            }
        } else {
            $this->http()->post('/webhook/set/'.$e->instancia, ['webhook' => $this->webhook($e)]);
        }

        return (string) $this->http()->get('/instance/connect/'.$e->instancia)->json('base64', '');
    }

    public function estadoConexion(Espacio $e): EstadoConexion
    {
        try {
            $estado = $this->http()->get('/instance/connectionState/'.$e->instancia)->json('instance.state', '');
        } catch (RequestException $ex) {
            if ($ex->response->status() === 404) {
                return EstadoConexion::Desconectado;
            }
            throw $ex;
        }

        return $this->traducirEstado((string) $estado);
    }

    public function enviar(Espacio $e, string $telefono, string $texto): string
    {
        return (string) $this->http()->post('/message/sendText/'.$e->instancia, [
            'number' => $telefono,
            'text' => $texto,
        ])->json('key.id');
    }

    public function perfil(Espacio $e, string $telefono): PerfilWhatsApp
    {
        $r = $this->http()->post('/chat/whatsappNumbers/'.$e->instancia, ['numbers' => [$telefono]])->json('0');
        $nombre = is_array($r) && is_string($r['name'] ?? null) ? trim($r['name']) : '';

        return new PerfilWhatsApp(is_array($r) && ($r['exists'] ?? false) === true, $nombre !== '' ? $nombre : null);
    }

    public function historial(Espacio $e, string $telefono, int $limite = 50): array
    {
        $registros = $this->http()->post('/chat/findMessages/'.$e->instancia, [
            'where' => ['key' => ['remoteJid' => $telefono.'@s.whatsapp.net']],
            'offset' => $limite,
            'page' => 1,
        ])->json('messages.records', []);

        $mensajes = [];
        foreach (is_array($registros) ? $registros : [] as $registro) {
            $m = is_array($registro) ? $this->leerMensaje($e->instancia, $registro) : null;
            if ($m !== null && $m->telefono === $telefono) {
                $mensajes[] = $m;
            }
        }

        return $mensajes;
    }

    public function cerrar(Espacio $e): void
    {
        try {
            $this->http()->delete('/instance/logout/'.$e->instancia);
        } catch (RequestException) {
            // Puede no estar conectada; igual se borra.
        }
        $this->http()->delete('/instance/delete/'.$e->instancia);
    }

    private function existe(Espacio $e): bool
    {
        try {
            $this->http()->get('/instance/connectionState/'.$e->instancia);

            return true;
        } catch (RequestException $ex) {
            if ($ex->response->status() === 404) {
                return false;
            }
            throw $ex;
        }
    }

    /** @return array<string, mixed> */
    private function webhook(Espacio $e): array
    {
        return [
            'enabled' => true,
            'url' => rtrim((string) config('services.evolution.webhook_base'), '/').'/webhook/'.$e->instancia,
            'headers' => ['X-Webhook-Secret' => $e->webhook_secret],
            'byEvents' => false,
            'base64' => false,
            'events' => ['MESSAGES_UPSERT', 'CONNECTION_UPDATE'],
        ];
    }

    private function http(): PendingRequest
    {
        return Http::baseUrl((string) config('services.evolution.url'))
            ->withHeaders(['apikey' => (string) config('services.evolution.key')])
            ->acceptJson()
            ->asJson()
            ->timeout(10)
            ->connectTimeout(5)
            ->retry(2, 500, fn ($ex) => ! $ex instanceof RequestException || $ex->response->serverError())
            ->throw();
    }
}
