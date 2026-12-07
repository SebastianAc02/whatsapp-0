<?php

namespace App\Acciones;

use App\Casts\Telefono;
use App\Dominio\LectorCsv;
use App\Dominio\PlantillaRedactor;
use App\Dominio\RepartoAB;
use App\Dominio\RitmoCampana;
use App\Enums\EstadoCampana;
use App\Enums\EstadoProgramado;
use App\Models\Bitacora;
use App\Models\Campana;
use App\Models\CampanaContacto;
use App\Models\Contacto;
use App\Models\Espacio;
use App\Models\Programado;
use Carbon\CarbonImmutable;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

/**
 * Crea una campaña desde un CSV (empresa, telefono, ciudad, departamento y nombre opcional).
 * Los contactos entran a la lista de trabajo para que su respuesta se registre.
 * Reparte A/B, programa cada envío con su intervalo al azar y guarda las filas rechazadas con su motivo.
 */
class CrearCampana
{
    /**
     * @param  array{nombre: string, plantilla_a: string, plantilla_b: string, intervalo_min: int, intervalo_max: int}  $datos
     */
    public function handle(array $datos, UploadedFile $archivo): Campana
    {
        return DB::transaction(function () use ($datos, $archivo) {
            $campana = Campana::create([...$datos, 'estado' => EstadoCampana::Activa]);
            [$contactos, $rechazadas] = $this->contactos($archivo, $campana);
            $campana->update(['rechazadas' => $rechazadas]);

            $orden = 0;
            $listos = [];
            foreach (RepartoAB::repartir($contactos) as [$contacto, $variante]) {
                $texto = PlantillaRedactor::redactarLlaves($campana->plantilla($variante), $contacto);
                $faltan = PlantillaRedactor::faltantesLlaves($campana->plantilla($variante), $contacto);
                $programado = Programado::create([
                    'contacto_id' => $contacto->id, 'campana_id' => $campana->id, 'texto' => $texto,
                    'estado' => $texto === null ? EstadoProgramado::FaltaDato : EstadoProgramado::Programado,
                    'motivo' => $texto === null ? 'falta '.implode(', ', $faltan) : null,
                    'sale_a' => now(), 'ciclo' => $contacto->cuenta->ciclo,
                ]);
                CampanaContacto::create([
                    'campana_id' => $campana->id, 'contacto_id' => $contacto->id, 'programado_id' => $programado->id,
                    'variante' => $variante, 'orden' => ++$orden,
                ]);
                if ($texto !== null) {
                    $listos[] = $programado;
                }
            }

            self::reprogramar($campana, CarbonImmutable::now(), true);
            Bitacora::anotar('campana_creada', ['espacio_id' => $campana->espacio_id], [
                'campana_id' => $campana->id, 'contactos' => $orden, 'listos' => count($listos), 'rechazadas' => count($rechazadas),
            ]);

            return $campana;
        });
    }

    /**
     * Vuelve a poner hora a los envíos pendientes de la campaña, en su orden, desde $desde.
     */
    public static function reprogramar(Campana $campana, CarbonImmutable $desde, bool $primeroYa): void
    {
        $pendientes = Programado::where('programados.campana_id', $campana->id)->where('programados.estado', EstadoProgramado::Programado)
            ->join('campana_contactos', 'campana_contactos.programado_id', '=', 'programados.id')
            ->orderBy('campana_contactos.orden')->select('programados.*')->get();
        $zona = Espacio::find($campana->espacio_id)->zona_horaria ?? (string) config('envios.zona_horaria');
        $horas = RitmoCampana::planificar($desde, $pendientes->count(), $campana->intervalo_min, $campana->intervalo_max, $zona, $primeroYa);

        foreach ($pendientes->values() as $i => $p) {
            $p->update(['sale_a' => $horas[$i]]);
        }
    }

    /**
     * @return array{0: list<Contacto>, 1: list<array{fila: int, telefono: string, motivo: string}>}
     */
    private function contactos(UploadedFile $archivo, Campana $campana): array
    {
        $contactos = [];
        $rechazadas = [];
        $vistos = [];
        $enOtra = CampanaContacto::join('campanas', 'campanas.id', '=', 'campana_contactos.campana_id')
            ->join('contactos', 'contactos.id', '=', 'campana_contactos.contacto_id')
            ->whereIn('campanas.estado', [EstadoCampana::Activa->value, EstadoCampana::Pausada->value])
            ->where('campanas.id', '!=', $campana->id)
            ->pluck('campanas.nombre', 'contactos.telefono');

        foreach (LectorCsv::filas($archivo) as $r) {
            $telefono = Telefono::normalizar($r['telefono'], (string) config('envios.pais'));
            $motivo = match (true) {
                $telefono === null => 'Teléfono inválido',
                $r['empresa'] === '' => 'Falta la empresa',
                isset($vistos[$telefono]) => "Teléfono repetido (igual a la fila {$vistos[$telefono]})",
                isset($enOtra[$telefono]) => "Ya está en la campaña activa «{$enOtra[$telefono]}»",
                default => null,
            };
            if ($motivo !== null) {
                $rechazadas[] = ['fila' => $r['fila'], 'telefono' => $r['telefono'], 'motivo' => $motivo];

                continue;
            }
            /** @var string $telefono */
            $vistos[$telefono] = $r['fila'];
            $contactos[] = $this->enLista($r, $telefono);
        }

        return [$contactos, $rechazadas];
    }

    /**
     * Reusa el contacto si ya está en la lista; si no, lo da de alta. Completa ciudad y departamento vacíos de la cuenta.
     *
     * @param  array{empresa: string, nombre: string, ciudad: string, departamento: string}  $r
     */
    private function enLista(array $r, string $telefono): Contacto
    {
        $contacto = Contacto::with('cuenta')->firstWhere('telefono', $telefono) ?? ImportarCsv::alta($r, $telefono)->load('cuenta');
        $cuenta = $contacto->cuenta;
        $cuenta->ciudad ??= $r['ciudad'] ?: null;
        $cuenta->departamento ??= $r['departamento'] ?: null;
        $cuenta->save();

        return $contacto;
    }
}
