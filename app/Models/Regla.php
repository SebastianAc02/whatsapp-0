<?php

namespace App\Models;

use App\Models\Concerns\PerteneceAEspacio;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property string $evento
 * @property int|null $plantilla_id
 * @property int $demora_minutos
 * @property bool $activa
 * @property-read Plantilla|null $plantilla
 */
class Regla extends Model
{
    use PerteneceAEspacio;

    protected $fillable = ['espacio_id', 'evento', 'plantilla_id', 'demora_minutos', 'activa'];

    protected function casts(): array
    {
        return ['activa' => 'boolean', 'demora_minutos' => 'integer'];
    }

    /**
     * @return BelongsTo<Plantilla, $this>
     */
    public function plantilla(): BelongsTo
    {
        return $this->belongsTo(Plantilla::class);
    }
}
