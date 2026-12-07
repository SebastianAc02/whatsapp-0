<?php

namespace App\Acciones;

use App\Casts\Telefono;
use App\Dominio\FilasLista;
use App\Dominio\PlantillaRedactor;
use App\Dominio\RepartoAB;
use App\Dominio\RitmoCampana;
use App\Dominio\Saludo;
use App\Enums\EstadoCampana;
use App\Enums\EstadoProgramado;
use App\Enums\TipoLista;
use App\Models\Bitacora;
use App\Models\Campana;
use App\Models\CampanaContacto;
use App\Models\Contacto;
use App\Models\Espacio;
use App\Models\Programado;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Crea una lista del día: "llamar hoy", "on hold hoy" o PBX.
 * Los contactos entran a la lista de trabajo para que su respuesta se registre.
 * En PBX, con dos textos se reparte mitad y mitad y cada envío se programa con su intervalo al azar.
 * En las otras dos no se programa nada: el mensaje sale cuando el dueño toca el botón de la fila (RecibirEvento).
 *
 * @phpstan-import-type Fila from FilasLista
 */
class CrearCampana
{
    /** Ritmos que puede elegir el dueño en PBX: minutos mínimo y máximo entre mensajes. */
    public const RITMOS = ['rapido' => [5, 10], 'normal' => [10, 20], 'lento' => [20, 40]];

    /**
     * @param  array{nombre: string, tipo: TipoLista, plantilla_a: string, plantilla_b: string|null, ritmo: string|null}  $datos
     * @param  list<Fila>  $filas
     * @param  array<string, string>  $saludos  teléfono => saludo corregido a mano en la vista previa
     */
    public function handle(array $datos, array $filas, array $saludos = []): Campana
    {
        $tipo = $datos['tipo'];
        [$minimo, $maximo] = $tipo === TipoLista::Pbx ? self::RITMOS[$datos['ritmo'] ?? 'normal'] : [0, 0];

        return DB::transaction(function () use ($datos, $filas, $saludos, $tipo, $minimo, $maximo) {
            $revision = self::revisar($filas, $tipo);
            $campana = Campana::create([
                'nombre' => $datos['nombre'], 'tipo' => $tipo, 'plantilla_a' => $datos['plantilla_a'],
                'plantilla_b' => $tipo === TipoLista::Pbx ? trim((string) $datos['plantilla_b']) : '',
                'intervalo_min' => $minimo, 'intervalo_max' => $maximo, 'estado' => EstadoCampana::Activa, 'rechazadas' => $revision['descartados'],
            ]);
            $contactos = [];
            foreach ($revision['listos'] as $r) {
                $contacto = $this->enLista($r);
                if (isset($saludos[$contacto->telefono])) {
                    $contacto->saludo = Saludo::de($saludos[$contacto->telefono]) ?? null;
                    $contacto->save();
                }
                $contactos[] = $contacto;
            }
            $reparto = $campana->conAB()
                ? RepartoAB::repartir($contactos)
                : array_map(fn (Contacto $c) => [$c, 'A'], $contactos);

            $orden = 0;
            foreach ($reparto as [$contacto, $variante]) {
                $programado = $tipo === TipoLista::Pbx ? self::programar($campana, $contacto, $campana->plantilla($variante), CarbonImmutable::now()) : null;
                CampanaContacto::create([
                    'campana_id' => $campana->id, 'contacto_id' => $contacto->id, 'programado_id' => $programado?->id,
                    'variante' => $variante, 'orden' => ++$orden,
                ]);
            }

            if ($tipo === TipoLista::Pbx) {
                self::reprogramar($campana, CarbonImmutable::now(), true);
            }
            Bitacora::anotar('campana_creada', ['espacio_id' => $campana->espacio_id], [
                'campana_id' => $campana->id, 'tipo' => $tipo->value, 'contactos' => $orden, 'rechazadas' => count($revision['descartados']),
            ]);

            return $campana;
        });
    }

    /** Programa el mensaje de un contacto de la lista, ya personalizado; sin un dato que pide, queda en "falta un dato". */
    public static function programar(Campana $campana, Contacto $contacto, string $plantilla, CarbonImmutable $saleA): Programado
    {
        $texto = PlantillaRedactor::redactar($plantilla, $contacto);

        return Programado::create([
            'contacto_id' => $contacto->id, 'campana_id' => $campana->id, 'texto' => $texto,
            'estado' => $texto === null ? EstadoProgramado::FaltaDato : EstadoProgramado::Programado,
            'motivo' => $texto === null ? 'falta '.implode(', ', PlantillaRedactor::faltantes($plantilla, $contacto)) : null,
            'sale_a' => $saleA, 'ciclo' => $contacto->cuenta->ciclo,
        ]);
    }

    /**
     * Revisa las filas sin escribir nada: cuáles quedan, con su saludo, y cuáles se descartan, con su motivo.
     * Un número que ya está en tus contactos completa con lo que se sabe de él lo que la fila no trae.
     *
     * @param  list<Fila>  $filas
     * @return array{listos: list<array{fila: int, empresa: string, nombre: string, saludo: string|null, telefono: string, ciudad: string, departamento: string}>, descartados: list<array{fila: int, telefono: string, motivo: string}>}
     */
    public static function revisar(array $filas, TipoLista $tipo): array
    {
        $listos = [];
        $descartados = [];
        $vistos = [];
        $enOtra = self::enOtraLista();
        $conocidos = Contacto::with('cuenta')->whereIn('telefono', array_filter(array_map(fn ($r) => ImportarCsv::telefono($r['telefono']), $filas)))
            ->get()->keyBy('telefono');

        foreach ($filas as $r) {
            $telefono = ImportarCsv::telefono($r['telefono']);
            $conocido = $telefono === null ? null : $conocidos->get($telefono);
            $empresa = $r['empresa'] !== '' ? $r['empresa'] : ($conocido !== null ? FilasLista::empresa($conocido) : '');
            $motivo = match (true) {
                trim($r['telefono']) === '' => 'Falta el teléfono',
                $telefono === null => Telefono::errorEnLista($r['telefono']),
                $tipo === TipoLista::Pbx && $empresa === '' => 'Falta la empresa (los textos de PBX la usan)',
                isset($vistos[$telefono]) => "Número repetido (igual a la fila {$vistos[$telefono]})",
                isset($enOtra[$telefono]) => "Ya está en otra lista que no ha terminado ({$enOtra[$telefono]})",
                default => null,
            };
            if ($motivo !== null) {
                $descartados[] = ['fila' => $r['fila'], 'telefono' => $r['telefono'], 'motivo' => $motivo];

                continue;
            }
            /** @var string $telefono */
            $vistos[$telefono] = $r['fila'];
            $nombre = Saludo::sinEmojis($r['nombre']);
            $listos[] = [
                'fila' => $r['fila'], 'empresa' => $empresa, 'nombre' => $nombre !== '' ? $nombre : (string) $conocido?->nombre,
                'saludo' => $nombre !== '' ? Saludo::de($nombre) : $conocido?->saludo, 'telefono' => $telefono,
                'ciudad' => $r['ciudad'] !== '' ? $r['ciudad'] : (string) $conocido?->cuenta->ciudad,
                'departamento' => $r['departamento'] !== '' ? $r['departamento'] : (string) $conocido?->cuenta->departamento,
            ];
        }

        return ['listos' => $listos, 'descartados' => $descartados];
    }

    /**
     * Teléfonos que están en una lista activa o en pausa que todavía no les escribió.
     *
     * @return Collection<string, string> teléfono => nombre de la lista
     */
    private static function enOtraLista(): Collection
    {
        return CampanaContacto::join('campanas', 'campanas.id', '=', 'campana_contactos.campana_id')
            ->join('contactos', 'contactos.id', '=', 'campana_contactos.contacto_id')
            ->leftJoin('programados', 'programados.id', '=', 'campana_contactos.programado_id')
            ->whereIn('campanas.estado', [EstadoCampana::Activa->value, EstadoCampana::Pausada->value])
            ->whereNull('campana_contactos.enviado_en')
            ->where(fn ($q) => $q->whereNull('campana_contactos.programado_id')
                ->orWhereIn('programados.estado', [EstadoProgramado::Programado->value, EstadoProgramado::FaltaDato->value]))
            ->pluck('campanas.nombre', 'contactos.telefono');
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
     * Reusa el contacto si ya está en la lista; si no, lo da de alta. Completa el nombre, la ciudad y el departamento vacíos.
     *
     * @param  array{empresa: string, nombre: string, telefono: string, ciudad: string, departamento: string}  $r
     */
    private function enLista(array $r): Contacto
    {
        $telefono = $r['telefono'];
        // Sin empresa, la cuenta se llama como el número: así {empresa} queda vacía en vez de tomar el nombre de la persona.
        $alta = [...$r, 'empresa' => $r['empresa'] !== '' ? $r['empresa'] : '+'.$telefono];
        $contacto = Contacto::with('cuenta')->firstWhere('telefono', $telefono) ?? ImportarCsv::alta($alta, $telefono)->load('cuenta');
        if ($contacto->nombre === null && $r['nombre'] !== '') {
            $contacto->nombre = $r['nombre'];
            $contacto->save();
        }
        $cuenta = $contacto->cuenta;
        $cuenta->ciudad ??= $r['ciudad'] ?: null;
        $cuenta->departamento ??= $r['departamento'] ?: null;
        $cuenta->save();

        return $contacto;
    }
}
