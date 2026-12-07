<?php

namespace App\Acciones;

use App\Models\Espacio;
use App\WhatsApp\WhatsAppGateway;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;

/**
 * Código de 6 dígitos que llega al chat propio del vendedor. Vence a los 10 minutos, máximo 5 intentos.
 */
class CodigoDeEntrada
{
    public function __construct(private WhatsAppGateway $gateway) {}

    public function enviar(Espacio $e): void
    {
        $codigo = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        Cache::store('database')->put($this->llave($e), ['hash' => Hash::make($codigo), 'intentos' => 0], now()->addMinutes(10));
        $this->gateway->enviar($e, $e->numero, "Tu código para entrar a whatsapp-0: {$codigo}. Vence en 10 minutos.");
    }

    public function validar(Espacio $e, string $codigo): bool
    {
        $guardado = Cache::store('database')->get($this->llave($e));
        if (! is_array($guardado) || $guardado['intentos'] >= 5) {
            return false;
        }

        if (Hash::check($codigo, $guardado['hash'])) {
            Cache::store('database')->forget($this->llave($e));

            return true;
        }

        $guardado['intentos']++;
        Cache::store('database')->put($this->llave($e), $guardado, now()->addMinutes(10));

        return false;
    }

    private function llave(Espacio $e): string
    {
        return 'codigo-entrada:'.$e->id;
    }
}
