<?php

use App\Dominio\Saludo;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Saludo (nombre de pila) por contacto, y un solo formato de variables en las plantillas: {llaves}.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('contactos', function (Blueprint $table) {
            $table->string('saludo', 60)->nullable()->after('nombre');
        });

        foreach (DB::table('contactos')->whereNotNull('nombre')->get(['id', 'nombre']) as $c) {
            DB::table('contactos')->where('id', $c->id)->update(['saludo' => Saludo::de($c->nombre)]);
        }

        foreach (DB::table('plantillas')->get(['id', 'texto']) as $p) {
            $texto = preg_replace_callback('/\[(nombre|empresa|ciudad|departamento)\]/i', fn ($m) => '{'.strtolower($m[1]).'}', $p->texto);
            DB::table('plantillas')->where('id', $p->id)->update(['texto' => $texto]);
        }
    }

    public function down(): void
    {
        Schema::table('contactos', function (Blueprint $table) {
            $table->dropColumn('saludo');
        });
    }
};
