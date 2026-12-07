<?php

namespace App\Models;

use App\Enums\Direccion;
use App\Enums\Origen;
use App\Models\Concerns\PerteneceAEspacio;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $contacto_id
 * @property Direccion $direccion
 * @property string|null $texto
 * @property Origen|null $origen
 * @property int|null $plantilla_id
 * @property int|null $regla_id
 * @property bool $editado
 * @property string|null $id_mensaje
 * @property CarbonImmutable $enviado_en
 */
class Toque extends Model
{
    use PerteneceAEspacio;

    protected $fillable = ['espacio_id', 'contacto_id', 'direccion', 'texto', 'origen', 'plantilla_id', 'regla_id', 'editado', 'id_mensaje', 'enviado_en'];

    protected function casts(): array
    {
        return [
            'direccion' => Direccion::class,
            'origen' => Origen::class,
            'editado' => 'boolean',
            'enviado_en' => 'immutable_datetime',
        ];
    }

    /**
     * @return BelongsTo<Contacto, $this>
     */
    public function contacto(): BelongsTo
    {
        return $this->belongsTo(Contacto::class);
    }

    /**
     * @return BelongsTo<Plantilla, $this>
     */
    public function plantilla(): BelongsTo
    {
        return $this->belongsTo(Plantilla::class);
    }
}
