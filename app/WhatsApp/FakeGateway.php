<?php

namespace App\WhatsApp;

use App\Models\Espacio;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Gateway sin WhatsApp: sirve para las pruebas y para usar la app en local
 * con WHATSAPP_GATEWAY=fake. No sale ningún mensaje real.
 */
class FakeGateway implements WhatsAppGateway
{
    use LeePayloadEvolution;

    /** @var list<array{instancia: string, telefono: string, texto: string, id: string}> */
    public array $enviados = [];

    /** @var list<string> */
    public array $cerrados = [];

    /** @var list<string> */
    public array $historialPedido = [];

    /** @var list<MensajeEntrante> */
    public array $historialFalso = [];

    public EstadoConexion $estado = EstadoConexion::Conectado;

    public int $fallas = 0;

    /** @var list<string> */
    public array $perfilesPedidos = [];

    public function conectar(Espacio $e): string
    {
        $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="240" height="240"><rect width="240" height="240" fill="#fff"/>'
            .'<text x="120" y="125" font-family="sans-serif" font-size="14" text-anchor="middle" fill="#667781">QR de prueba</text></svg>';

        return 'data:image/svg+xml;base64,'.base64_encode($svg);
    }

    public function estadoConexion(Espacio $e): EstadoConexion
    {
        return $this->estado;
    }

    public function enviar(Espacio $e, string $telefono, string $texto): string
    {
        if ($this->fallas > 0) {
            $this->fallas--;
            throw new RuntimeException('Falla simulada del gateway');
        }
        $id = 'FAKE'.strtoupper(Str::random(16));
        $this->enviados[] = ['instancia' => $e->instancia, 'telefono' => $telefono, 'texto' => $texto, 'id' => $id];

        return $id;
    }

    public function historial(Espacio $e, string $telefono, int $limite = 50): array
    {
        $this->historialPedido[] = $telefono;

        return array_values(array_filter($this->historialFalso, fn (MensajeEntrante $m) => $m->telefono === $telefono));
    }

    /** Ejemplo: un número que termina en 0000 no tiene WhatsApp; los demás traen un nombre de muestra. */
    public function perfil(Espacio $e, string $telefono): PerfilWhatsApp
    {
        $this->perfilesPedidos[] = $telefono;

        return str_ends_with($telefono, '0000') ? new PerfilWhatsApp(false) : new PerfilWhatsApp(true, 'Juan Gómez');
    }

    public function cerrar(Espacio $e): void
    {
        $this->cerrados[] = $e->instancia;
    }
}
