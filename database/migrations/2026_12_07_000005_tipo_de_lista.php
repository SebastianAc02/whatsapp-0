<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Las listas pasan a tener tipo: llamar hoy, on hold hoy o PBX (la que ya existía). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('campanas', function (Blueprint $table) {
            $table->string('tipo', 20)->default('pbx')->after('nombre');
        });
    }

    public function down(): void
    {
        Schema::table('campanas', function (Blueprint $table) {
            $table->dropColumn('tipo');
        });
    }
};
