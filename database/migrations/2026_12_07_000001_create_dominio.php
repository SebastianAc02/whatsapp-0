<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sessions', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->foreignId('user_id')->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });

        Schema::create('espacios', function (Blueprint $table) {
            $table->id();
            $table->string('numero')->unique();
            $table->string('instancia')->unique();
            $table->string('webhook_secret');
            $table->string('api_token')->unique();
            $table->string('zona_horaria')->default('America/Bogota');
            $table->boolean('conectado')->default(false);
            $table->timestamps();
        });

        Schema::create('cuentas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('espacio_id')->constrained()->cascadeOnDelete();
            $table->string('nombre');
            $table->string('ciudad')->nullable();
            $table->string('departamento')->nullable();
            $table->string('estado')->default('activa');
            $table->unsignedInteger('ciclo')->default(1);
            $table->timestamps();
            $table->index(['espacio_id', 'nombre']);
        });

        Schema::create('contactos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('espacio_id')->constrained()->cascadeOnDelete();
            $table->foreignId('cuenta_id')->constrained()->cascadeOnDelete();
            $table->string('nombre')->nullable();
            $table->string('telefono');
            $table->timestamps();
            $table->unique(['espacio_id', 'telefono']);
        });

        Schema::create('plantillas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('espacio_id')->constrained()->cascadeOnDelete();
            $table->string('nombre');
            $table->unsignedInteger('version')->default(1);
            $table->text('texto');
            $table->boolean('activa')->default(true);
            $table->timestamps();
            $table->index(['espacio_id', 'nombre']);
        });

        Schema::create('reglas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('espacio_id')->constrained()->cascadeOnDelete();
            $table->string('evento');
            $table->foreignId('plantilla_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedInteger('demora_minutos')->default(0);
            $table->boolean('activa')->default(false);
            $table->timestamps();
            $table->index(['espacio_id', 'evento']);
        });

        Schema::create('toques', function (Blueprint $table) {
            $table->id();
            $table->foreignId('espacio_id')->constrained()->cascadeOnDelete();
            $table->foreignId('contacto_id')->constrained()->cascadeOnDelete();
            $table->string('direccion');
            $table->text('texto')->nullable();
            $table->string('origen')->nullable();
            $table->foreignId('plantilla_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('regla_id')->nullable()->constrained()->nullOnDelete();
            $table->boolean('editado')->default(false);
            $table->string('id_mensaje')->nullable();
            $table->timestamp('enviado_en');
            $table->timestamps();
            $table->unique(['espacio_id', 'id_mensaje']);
            $table->index(['contacto_id', 'enviado_en']);
        });

        Schema::create('eventos_recibidos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('espacio_id')->constrained()->cascadeOnDelete();
            $table->string('evento');
            $table->foreignId('contacto_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('fuente');
            $table->string('id_externo')->nullable();
            $table->string('resultado');
            $table->timestamps();
            $table->unique(['espacio_id', 'fuente', 'id_externo']);
        });

        Schema::create('programados', function (Blueprint $table) {
            $table->id();
            $table->foreignId('espacio_id')->constrained()->cascadeOnDelete();
            $table->foreignId('contacto_id')->constrained()->cascadeOnDelete();
            $table->foreignId('regla_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('plantilla_id')->nullable()->constrained()->nullOnDelete();
            $table->text('texto')->nullable();
            $table->string('estado');
            $table->string('motivo')->nullable();
            $table->timestamp('sale_a');
            $table->unsignedInteger('intentos')->default(0);
            $table->unsignedInteger('ciclo')->default(1);
            $table->timestamps();
            $table->unique(['contacto_id', 'regla_id', 'ciclo']);
            $table->index(['espacio_id', 'estado', 'sale_a']);
        });

        Schema::create('bitacora', function (Blueprint $table) {
            $table->id();
            $table->foreignId('espacio_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('tipo');
            $table->foreignId('contacto_id')->nullable()->constrained()->cascadeOnDelete();
            $table->json('detalle')->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->index(['espacio_id', 'tipo']);
        });
    }

    public function down(): void
    {
        foreach (['bitacora', 'programados', 'eventos_recibidos', 'toques', 'reglas', 'plantillas', 'contactos', 'cuentas', 'espacios', 'sessions'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
