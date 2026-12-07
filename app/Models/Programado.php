<?php

namespace App\Models;

use App\Enums\EstadoProgramado;
use App\Models\Concerns\PerteneceAEspacio;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $espacio_id
 * @property int $contacto_id
 * @property int|null $regla_id
 * @property int|null $plantilla_id
 * @property int|null $campana_id
 * @property string|null $texto
 * @property EstadoProgramado $estado
 * @property string|null $motivo
 * @property CarbonImmutable $sale_a
 * @property int $intentos
 * @property int $ciclo
 * @property-read Contacto $contacto
 * @property-read Regla|null $regla
 * @property-read Plantilla|null $plantilla
 * @property-read Campana|null $campana
 */
class Programado extends Model
{
    use PerteneceAEspacio;

    protected $fillable = ['espacio_id', 'contacto_id', 'regla_id', 'plantilla_id', 'campana_id', 'texto', 'estado', 'motivo', 'sale_a', 'intentos', 'ciclo'];

    protected $attributes = ['intentos' => 0, 'ciclo' => 1];

    protected function casts(): array
    {
        return [
            'estado' => EstadoProgramado::class,
            'sale_a' => 'immutable_datetime',
            'intentos' => 'integer',
            'ciclo' => 'integer',
        ];
    }

    public function pasarA(EstadoProgramado $nuevo, ?string $motivo = null): bool
    {
        if (! $this->estado->puedePasarA($nuevo)) {
            return false;
        }
        $this->estado = $nuevo;
        if ($motivo !== null) {
            $this->motivo = $motivo;
        }
        $this->save();

        return true;
    }

    /**
     * @return BelongsTo<Contacto, $this>
     */
    public function contacto(): BelongsTo
    {
        return $this->belongsTo(Contacto::class);
    }

    /**
     * @return BelongsTo<Regla, $this>
     */
    public function regla(): BelongsTo
    {
        return $this->belongsTo(Regla::class);
    }

    /**
     * @return BelongsTo<Plantilla, $this>
     */
    public function plantilla(): BelongsTo
    {
        return $this->belongsTo(Plantilla::class);
    }

    /**
     * @return BelongsTo<Campana, $this>
     */
    public function campana(): BelongsTo
    {
        return $this->belongsTo(Campana::class);
    }
}
