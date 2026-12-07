<?php

namespace App\Models;

use App\Enums\EstadoCampana;
use App\Models\Concerns\PerteneceAEspacio;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Envío medio masivo con dos plantillas en A/B y un ritmo al azar.
 *
 * @property int $id
 * @property int $espacio_id
 * @property string $nombre
 * @property string $plantilla_a
 * @property string $plantilla_b
 * @property int $intervalo_min
 * @property int $intervalo_max
 * @property EstadoCampana $estado
 * @property string|null $motivo_pausa
 * @property int $fallas_seguidas
 * @property list<array{fila: int, telefono: string, motivo: string}>|null $rechazadas
 * @property CarbonImmutable|null $created_at
 */
class Campana extends Model
{
    use PerteneceAEspacio;

    /** Fallas seguidas que pausan la campaña: puede ser bloqueo o desconexión. */
    public const FALLAS_PARA_PAUSAR = 5;

    protected $table = 'campanas';

    protected $fillable = ['espacio_id', 'nombre', 'plantilla_a', 'plantilla_b', 'intervalo_min', 'intervalo_max', 'estado', 'motivo_pausa', 'fallas_seguidas', 'rechazadas'];

    protected $attributes = ['estado' => 'activa', 'fallas_seguidas' => 0];

    protected function casts(): array
    {
        return [
            'estado' => EstadoCampana::class,
            'intervalo_min' => 'integer',
            'intervalo_max' => 'integer',
            'fallas_seguidas' => 'integer',
            'rechazadas' => 'array',
            'created_at' => 'immutable_datetime',
        ];
    }

    public function plantilla(string $variante): string
    {
        return $variante === 'A' ? $this->plantilla_a : $this->plantilla_b;
    }

    /**
     * @return HasMany<CampanaContacto, $this>
     */
    public function contactos(): HasMany
    {
        return $this->hasMany(CampanaContacto::class);
    }

    /**
     * @return HasMany<Programado, $this>
     */
    public function programados(): HasMany
    {
        return $this->hasMany(Programado::class);
    }
}
