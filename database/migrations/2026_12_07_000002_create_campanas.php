<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('campanas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('espacio_id')->constrained()->cascadeOnDelete();
            $table->string('nombre');
            $table->text('plantilla_a');
            $table->text('plantilla_b');
            $table->unsignedInteger('intervalo_min')->default(10);
            $table->unsignedInteger('intervalo_max')->default(20);
            $table->string('estado')->default('activa');
            $table->string('motivo_pausa')->nullable();
            $table->unsignedInteger('fallas_seguidas')->default(0);
            $table->json('rechazadas')->nullable();
            $table->timestamps();
            $table->index(['espacio_id', 'estado']);
        });

        Schema::table('programados', function (Blueprint $table) {
            $table->foreignId('campana_id')->nullable()->after('plantilla_id')->constrained('campanas')->nullOnDelete();
        });

        Schema::create('campana_contactos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('espacio_id')->constrained()->cascadeOnDelete();
            $table->foreignId('campana_id')->constrained('campanas')->cascadeOnDelete();
            $table->foreignId('contacto_id')->constrained()->cascadeOnDelete();
            $table->foreignId('programado_id')->nullable()->constrained()->nullOnDelete();
            $table->string('variante', 1);
            $table->unsignedInteger('orden');
            $table->timestamp('enviado_en')->nullable();
            $table->string('numero')->nullable();
            $table->boolean('dio_numero')->nullable();
            $table->timestamps();
            $table->unique(['campana_id', 'contacto_id']);
            $table->index(['contacto_id', 'enviado_en']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('campana_contactos');
        Schema::table('programados', function (Blueprint $table) {
            $table->dropConstrainedForeignId('campana_id');
        });
        Schema::dropIfExists('campanas');
    }
};
