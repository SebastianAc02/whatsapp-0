<?php

namespace App\Acciones;

use App\Casts\Telefono;
use App\Dominio\HorarioEnvio;
use App\Dominio\PlantillaRedactor;
use App\Enums\EstadoCampana;
use App\Enums\EstadoProgramado;
use App\Enums\TipoLista;
use App\Models\Bitacora;
use App\Models\CampanaContacto;
use App\Models\Contacto;
use App\Models\Espacio;
use App\Models\EventoRecibido;
use App\Models\Programado;
use App\Models\Regla;
use Carbon\CarbonImmutable;

/**
 * La única puerta de eventos. Un evento siempre se guarda (salvo repetido). Si el contacto está en una lista del día
 * de ese evento, sale el texto de la lista de inmediato; si no, y hay regla, programa el mensaje de la regla.
 * De un teléfono fuera de la lista no se guarda el número.
 */
class RecibirEvento
{
    public function handle(string $evento, string $telefono, string $fuente, ?string $idExterno = null): EventoRecibido
    {
        $base = ['evento' => $evento, 'fuente' => $fuente, 'id_externo' => $idExterno];
        if ($idExterno !== null && EventoRecibido::where('fuente', $fuente)->where('id_externo', $idExterno)->exists()) {
            return new EventoRecibido([...$base, 'resultado' => 'repetido']);
        }

        $normalizado = Telefono::normalizar($telefono, (string) config('envios.pais'));
        $contacto = $normalizado === null ? null : Contacto::with('cuenta')->firstWhere('telefono', $normalizado);
        if ($contacto === null) {
            return $this->guardar($base, null, 'sin_contacto');
        }

        $enLista = $this->enListaDeHoy($evento, $contacto);
        if ($enLista !== null) {
            if ($contacto->cuenta->estado->frena()) {
                return $this->guardar($base, $contacto, 'frenado');
            }
            $zona = Espacio::actual()->zona_horaria ?? (string) config('envios.zona_horaria');
            // Sale en el minuto siguiente; los 10 segundos dejan tiempo para "Deshacer" antes de que el comando lo tome.
            $saleA = HorarioEnvio::siguienteApertura(CarbonImmutable::now()->addSeconds(10), $zona);
            $programado = CrearCampana::programar($enLista->campana, $contacto, $enLista->campana->plantilla_a, $saleA);
            $enLista->update(['programado_id' => $programado->id]);
            $guardado = $this->guardar($base, $contacto, 'programado');
            Bitacora::anotar('programado_creado', ['contacto_id' => $contacto->id], ['programado_id' => $programado->id, 'campana_id' => $enLista->campana_id]);

            return $guardado;
        }

        $regla = Regla::with('plantilla')->where('evento', $evento)->where('activa', true)->whereNotNull('plantilla_id')->first();
        if ($regla === null || $regla->plantilla === null) {
            return $this->guardar($base, $contacto, 'sin_regla');
        }

        $ciclo = $contacto->cuenta->ciclo;
        $yaProgramada = Programado::where('contacto_id', $contacto->id)->where('regla_id', $regla->id)->where('ciclo', $ciclo)->exists();
        if ($contacto->cuenta->estado->frena() || $yaProgramada) {
            return $this->guardar($base, $contacto, 'frenado');
        }

        $texto = PlantillaRedactor::redactar($regla->plantilla, $contacto);
        $zona = Espacio::actual()->zona_horaria ?? (string) config('envios.zona_horaria');
        $programado = Programado::create([
            'contacto_id' => $contacto->id,
            'regla_id' => $regla->id,
            'plantilla_id' => $regla->plantilla_id,
            'texto' => $texto,
            'estado' => $texto === null ? EstadoProgramado::FaltaDato : EstadoProgramado::Programado,
            'motivo' => $texto === null ? 'falta '.implode(', ', PlantillaRedactor::faltantes($regla->plantilla, $contacto)) : null,
            'sale_a' => HorarioEnvio::siguienteApertura(CarbonImmutable::now()->addMinutes($regla->demora_minutos), $zona),
            'ciclo' => $ciclo,
        ]);
        $guardado = $this->guardar($base, $contacto, 'programado');
        Bitacora::anotar('programado_creado', ['contacto_id' => $contacto->id], ['programado_id' => $programado->id, 'regla_id' => $regla->id]);

        return $guardado;
    }

    /**
     * Si el contacto está en una lista del día que manda con este evento y todavía no le salió nada,
     * el mensaje es el de esa lista y sale de inmediato, en vez del de la regla.
     */
    private function enListaDeHoy(string $evento, Contacto $contacto): ?CampanaContacto
    {
        $tipo = TipoLista::deEvento($evento);
        if ($tipo === null) {
            return null;
        }

        return CampanaContacto::with('campana')->where('contacto_id', $contacto->id)
            ->whereNull('programado_id')->whereNull('enviado_en')
            ->whereHas('campana', fn ($q) => $q->where('tipo', $tipo)->where('estado', EstadoCampana::Activa))
            ->latest('id')->first();
    }

    /** @param array{evento: string, fuente: string, id_externo: string|null} $base */
    private function guardar(array $base, ?Contacto $contacto, string $resultado): EventoRecibido
    {
        $evento = EventoRecibido::create([...$base, 'contacto_id' => $contacto?->id, 'resultado' => $resultado]);
        Bitacora::anotar('evento_recibido', ['contacto_id' => $contacto?->id], ['evento' => $base['evento'], 'fuente' => $base['fuente'], 'resultado' => $resultado]);

        return $evento;
    }
}
