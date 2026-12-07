<?php

use App\Dominio\PlantillasBase;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Los espacios que ya existían reciben las cuatro plantillas base. Las dos viejas se renombran.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('plantillas')->where('nombre', 'Paso 3')->update(['nombre' => 'Después de dos llamadas']);
        DB::table('plantillas')->where('nombre', 'Último toque')->update(['nombre' => 'Paso a on hold']);
        foreach (DB::table('espacios')->pluck('id') as $id) {
            PlantillasBase::completar((int) $id);
        }
    }

    public function down(): void {}
};
