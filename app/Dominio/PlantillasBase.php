<?php

namespace App\Dominio;

use App\Models\Contacto;
use App\Models\Cuenta;
use App\Models\Plantilla;
use App\Models\Regla;

/**
 * Las cuatro plantillas con las que nace cada número conectado. Las dos primeras quedan amarradas
 * a su mensaje automático (apagado hasta que el dueño lo prenda); las de PBX son un primer borrador.
 */
class PlantillasBase
{
    /** clave => [nombre, texto]. La clave de las dos primeras es el evento de su regla. */
    public const TEXTOS = [
        'dos_llamadas_sin_respuesta' => ['Después de dos llamadas', "{nombre}, hablando con varios gerentes de ISPs en {ciudad} me salió el nombre de ustedes.\nTrabajo con varios ISPs a nivel nacional y en {departamento}.\n¿Te puedo llamar ahora?"],
        'paso_a_on_hold' => ['Paso a on hold', "{nombre}, vi que de pronto ahora no es prioridad para ustedes.\nDejo a {empresa} en mi radar por si más adelante quieren revisar cómo les están pagando sus usuarios.\n¿Te escribo en unos meses?"],
        'pbx_1' => ['PBX texto 1', 'Buenos días, ¿me regalan por favor el número del gerente o de quien maneje el recaudo de {empresa}? Gracias.'],
        'pbx_2' => ['PBX texto 2', 'Hola, ¿con quién puedo hablar sobre los pagos de los usuarios de {empresa}? ¿Me compartes su número?'],
    ];

    /** Crea en el espacio las que falten (por nombre) y amarra las reglas que no tengan texto. */
    public static function completar(int $espacioId): void
    {
        foreach (self::TEXTOS as $clave => [$nombre, $texto]) {
            $plantilla = Plantilla::withoutGlobalScopes()->where('espacio_id', $espacioId)->where('nombre', $nombre)->where('activa', true)->first()
                ?? Plantilla::create(['espacio_id' => $espacioId, 'nombre' => $nombre, 'texto' => $texto]);
            Regla::withoutGlobalScopes()->where('espacio_id', $espacioId)->where('evento', $clave)->whereNull('plantilla_id')
                ->update(['plantilla_id' => $plantilla->id]);
        }
    }

    /** La plantilla vigente de una clave en el espacio actual. */
    public static function de(string $clave): ?Plantilla
    {
        return Plantilla::where('activa', true)->where('nombre', self::TEXTOS[$clave][0])->first();
    }

    /** Contacto de muestra, sin guardar, para las vistas previas cuando no hay uno real completo. */
    public static function contactoDeEjemplo(): Contacto
    {
        $contacto = new Contacto(['nombre' => 'Duber Pérez', 'telefono' => '573001234567']);
        $contacto->saludo = 'Duber';
        $contacto->setRelation('cuenta', new Cuenta(['nombre' => 'WiFi Max', 'ciudad' => 'Pasto', 'departamento' => 'Nariño']));

        return $contacto;
    }
}
