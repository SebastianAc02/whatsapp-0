<?php

namespace Database\Seeders;

use App\Acciones\MisDatos;
use App\Enums\Direccion;
use App\Enums\EstadoProgramado;
use App\Enums\Origen;
use App\Models\Bitacora;
use App\Models\Contacto;
use App\Models\Cuenta;
use App\Models\Espacio;
use App\Models\EventoRecibido;
use App\Models\Plantilla;
use App\Models\Programado;
use App\Models\Regla;
use App\Models\Toque;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Context;
use Illuminate\Support\Facades\DB;

/**
 * Espacio de prueba con ISPs ficticias. Se puede correr varias veces: borra y vuelve a sembrar ese espacio.
 */
class DatabaseSeeder extends Seeder
{
    public const NUMERO_PRUEBA = '573000000000';

    public function run(): void
    {
        if (app()->isProduction()) {
            $this->command?->error('DatabaseSeeder siembra datos de prueba y no corre en producción. Usa --class=PlantillasBaseSeeder.');

            return;
        }

        $viejo = Espacio::firstWhere('numero', self::NUMERO_PRUEBA);
        if ($viejo !== null) {
            foreach (array_reverse(MisDatos::TABLAS) as $tabla) {
                DB::table($tabla)->where('espacio_id', $viejo->id)->delete();
            }
            $viejo->delete();
        }

        $espacio = Espacio::nuevo(self::NUMERO_PRUEBA);
        $espacio->update(['conectado' => true]);
        Context::add('espacio_id', $espacio->id);

        [$nombre, $texto] = PlantillasBaseSeeder::PLANTILLAS['dos_llamadas_sin_respuesta'];
        $paso3 = Plantilla::create(['nombre' => $nombre, 'texto' => $texto]);
        [$nombre, $texto] = PlantillasBaseSeeder::PLANTILLAS['paso_a_on_hold'];
        $ultimo = Plantilla::create(['nombre' => $nombre, 'texto' => $texto]);

        $reglaLlamadas = Regla::where('evento', 'dos_llamadas_sin_respuesta')->firstOrFail();
        $reglaLlamadas->update(['plantilla_id' => $paso3->id, 'demora_minutos' => 60, 'activa' => true]);
        Regla::where('evento', 'paso_a_on_hold')->update(['plantilla_id' => $ultimo->id, 'demora_minutos' => 1440, 'activa' => true]);

        $sur = Cuenta::create(['nombre' => 'Conexiones del Sur SAS', 'ciudad' => 'Pasto', 'departamento' => 'Nariño']);
        $andina = Cuenta::create(['nombre' => 'Red Andina Telecomunicaciones', 'ciudad' => 'Tunja', 'departamento' => 'Boyacá', 'estado' => 'on_hold']);
        $caribe = Cuenta::create(['nombre' => 'CaribeNet Fibra', 'ciudad' => 'Montería', 'departamento' => null]);

        $carlos = Contacto::create(['cuenta_id' => $sur->id, 'nombre' => 'Carlos Rosero', 'telefono' => '573001110001']);
        $ana = Contacto::create(['cuenta_id' => $sur->id, 'nombre' => 'Ana Benavides', 'telefono' => '573001110002']);
        $diana = Contacto::create(['cuenta_id' => $andina->id, 'nombre' => 'Diana Pinzón', 'telefono' => '573001110003']);
        $jorge = Contacto::create(['cuenta_id' => $caribe->id, 'nombre' => 'Jorge Petro', 'telefono' => '573001110004']);

        $hace = fn (int $horas) => CarbonImmutable::now()->subHours($horas);
        $toque = fn (Contacto $c, Direccion $d, string $texto, CarbonImmutable $en, ?Origen $o = null, ?Plantilla $p = null) => Toque::create([
            'contacto_id' => $c->id, 'direccion' => $d, 'texto' => $texto, 'origen' => $o, 'plantilla_id' => $p?->id,
            'regla_id' => $p?->id === $paso3->id ? $reglaLlamadas->id : null, 'enviado_en' => $en, 'id_mensaje' => 'SEED'.$c->id.$en->timestamp,
        ]);

        $toque($carlos, Direccion::Sale, "Carlos Rosero, hablando con varios gerentes de ISPs en Pasto me salió el nombre de ustedes.\nTrabajo con varios ISPs a nivel nacional y en Nariño.\n¿Te puedo llamar ahora?", $hace(50), Origen::Regla, $paso3);
        $toque($carlos, Direccion::Entra, 'Hola, ¿de qué empresa me hablas?', $hace(49));
        $toque($carlos, Direccion::Sale, 'Te llamo en 5 minutos y te cuento.', $hace(48), Origen::Celular);
        $toque($carlos, Direccion::Entra, 'Dale, quedo pendiente.', $hace(47));

        $toque($diana, Direccion::Sale, 'Diana, ¿pudiste revisar lo que hablamos el martes?', $hace(120), Origen::Manual);
        $toque($diana, Direccion::Sale, "Diana Pinzón, vi que de pronto ahora no es prioridad para ustedes.\nDejo a Red Andina Telecomunicaciones en mi radar por si más adelante quieren revisar cómo les están pagando sus usuarios.\n¿Te escribo en unos meses?", $hace(24), Origen::Regla, $ultimo);

        $toque($ana, Direccion::Sale, 'Ana, Carlos me pasó tu número. ¿Te puedo llamar hoy?', $hace(6), Origen::Manual);

        $manana = CarbonImmutable::now('America/Bogota')->addWeekday()->setTime(9, 0)->utc();
        Programado::create(['contacto_id' => $ana->id, 'texto' => 'Ana, ¿te queda bien una llamada de 10 minutos hoy?', 'estado' => EstadoProgramado::Programado, 'sale_a' => $manana, 'ciclo' => 1]);
        Programado::create(['contacto_id' => $jorge->id, 'regla_id' => $reglaLlamadas->id, 'plantilla_id' => $paso3->id, 'texto' => null,
            'estado' => EstadoProgramado::FaltaDato, 'motivo' => 'falta departamento', 'sale_a' => $manana, 'ciclo' => 1]);
        Programado::create(['contacto_id' => $carlos->id, 'regla_id' => $reglaLlamadas->id, 'plantilla_id' => $paso3->id, 'texto' => 'Enviado por la regla.',
            'estado' => EstadoProgramado::Enviado, 'sale_a' => $hace(50), 'ciclo' => 1]);

        EventoRecibido::create(['contacto_id' => $carlos->id, 'evento' => 'dos_llamadas_sin_respuesta', 'fuente' => 'manual', 'resultado' => 'programado']);
        EventoRecibido::create(['contacto_id' => $jorge->id, 'evento' => 'dos_llamadas_sin_respuesta', 'fuente' => 'crm', 'id_externo' => 'demo-1', 'resultado' => 'programado']);
        EventoRecibido::create(['contacto_id' => $diana->id, 'evento' => 'tuvo_reunion', 'fuente' => 'calendario', 'resultado' => 'sin_regla']);
        Bitacora::anotar('espacio_sembrado');
        Context::forget('espacio_id');
    }
}
