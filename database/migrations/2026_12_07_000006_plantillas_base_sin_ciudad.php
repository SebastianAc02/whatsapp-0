<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Las plantillas base dejan de pedir ciudad, departamento y empresa para servir con números
 * pegados sin esos datos. Solo cambia la que siga con el texto viejo exacto: si el dueño la
 * editó, se respeta.
 */
return new class extends Migration
{
    public function up(): void
    {
        $cambios = [
            'Después de dos llamadas' => [
                "{nombre}, hablando con varios gerentes de ISPs en {ciudad} me salió el nombre de ustedes.\nTrabajo con varios ISPs a nivel nacional y en {departamento}.\n¿Te puedo llamar ahora?",
                "{nombre}, hablando con varios gerentes de ISPs me salió el nombre de ustedes.\nTrabajo con varios ISPs a nivel nacional.\n¿Te puedo llamar ahora?",
            ],
            'Paso a on hold' => [
                "{nombre}, vi que de pronto ahora no es prioridad para ustedes.\nDejo a {empresa} en mi radar por si más adelante quieren revisar cómo les están pagando sus usuarios.\n¿Te escribo en unos meses?",
                "{nombre}, vi que de pronto ahora no es prioridad para ustedes.\nLos dejo en mi radar por si más adelante quieren revisar cómo les están pagando sus usuarios.\n¿Te escribo en unos meses?",
            ],
        ];

        $total = 0;
        foreach ($cambios as $nombre => [$viejo, $nuevo]) {
            $total += DB::table('plantillas')->where('nombre', $nombre)->where('texto', $viejo)->update(['texto' => $nuevo]);
        }

        fwrite(STDERR, "plantillas base actualizadas: {$total}\n");
    }

    public function down(): void {}
};
