<?php

namespace App\Console\Commands;

use App\Acciones\EnviarProgramado;
use App\Dominio\HorarioEnvio;
use App\Enums\EstadoCampana;
use App\Enums\EstadoProgramado;
use App\Models\Campana;
use App\Models\Espacio;
use App\Models\Programado;
use App\WhatsApp\EstadoConexion;
use App\WhatsApp\WhatsAppGateway;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Context;
use Illuminate\Support\Facades\DB;

/**
 * Cada minuto, por espacio: el programado vencido más antiguo, uno solo, dentro del horario y conectado.
 */
class EnviarProgramados extends Command
{
    protected $signature = 'envios:programados';

    protected $description = 'Envía el programado vencido más antiguo de cada espacio conectado';

    public function handle(WhatsAppGateway $gateway, EnviarProgramado $enviar): int
    {
        $ahora = CarbonImmutable::now();
        $espacios = Espacio::whereIn('id', self::listos(Programado::withoutGlobalScopes(), $ahora)->select('espacio_id'))->get();

        foreach ($espacios as $espacio) {
            Context::add('espacio_id', $espacio->id);
            if (! HorarioEnvio::dentro($ahora, $espacio->zona_horaria) || $gateway->estadoConexion($espacio) !== EstadoConexion::Conectado) {
                continue;
            }

            DB::transaction(function () use ($ahora, $enviar) {
                $p = self::listos(Programado::query(), $ahora)
                    ->orderBy('sale_a')->orderBy('id')->lockForUpdate()->first();
                if ($p !== null) {
                    $this->line("Programado {$p->id}: ".$enviar->handle($p)->value);
                }
            });
        }
        Context::forget('espacio_id');

        return self::SUCCESS;
    }

    /**
     * Programados vencidos, sin contar los de una campaña pausada o cancelada.
     *
     * @param  Builder<Programado>  $q
     * @return Builder<Programado>
     */
    private static function listos(Builder $q, CarbonImmutable $ahora): Builder
    {
        return $q->where('estado', EstadoProgramado::Programado)->where('sale_a', '<=', $ahora)
            ->where(fn ($q) => $q->whereNull('campana_id')
                ->orWhereIn('campana_id', Campana::withoutGlobalScopes()->where('estado', EstadoCampana::Activa)->select('id')));
    }
}
