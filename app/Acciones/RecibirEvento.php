<?php

namespace App\Acciones;

use App\Casts\Telefono;
use App\Dominio\HorarioEnvio;
use App\Dominio\PlantillaRedactor;
use App\Enums\EstadoProgramado;
use App\Models\Bitacora;
use App\Models\Contacto;
use App\Models\Espacio;
use App\Models\EventoRecibido;
use App\Models\Programado;
use App\Models\Regla;
use Carbon\CarbonImmutable;

/**
 * La única puerta de eventos. Un evento siempre se guarda (salvo repetido); si tiene regla, programa un mensaje.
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

    /** @param array{evento: string, fuente: string, id_externo: string|null} $base */
    private function guardar(array $base, ?Contacto $contacto, string $resultado): EventoRecibido
    {
        $evento = EventoRecibido::create([...$base, 'contacto_id' => $contacto?->id, 'resultado' => $resultado]);
        Bitacora::anotar('evento_recibido', ['contacto_id' => $contacto?->id], ['evento' => $base['evento'], 'fuente' => $base['fuente'], 'resultado' => $resultado]);

        return $evento;
    }
}
