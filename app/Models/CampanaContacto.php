<?php

namespace App\Models;

use App\Models\Concerns\PerteneceAEspacio;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Un contacto dentro de una campaña: su plantilla (A o B), su envío y el número de gerente conseguido.
 * dio_numero es la corrección manual del dueño y manda sobre la detección.
 *
 * @property int $id
 * @property int $espacio_id
 * @property int $campana_id
 * @property int $contacto_id
 * @property int|null $programado_id
 * @property string $variante
 * @property int $orden
 * @property CarbonImmutable|null $enviado_en
 * @property string|null $numero
 * @property bool|null $dio_numero
 * @property CarbonImmutable|null $created_at
 * @property-read Campana $campana
 * @property-read Contacto $contacto
 * @property-read Programado|null $programado
 */
class CampanaContacto extends Model
{
    use PerteneceAEspacio;

    protected $table = 'campana_contactos';

    protected $fillable = ['espacio_id', 'campana_id', 'contacto_id', 'programado_id', 'variante', 'orden', 'enviado_en', 'numero', 'dio_numero'];

    protected function casts(): array
    {
        return ['orden' => 'integer', 'enviado_en' => 'immutable_datetime', 'dio_numero' => 'boolean', 'created_at' => 'immutable_datetime'];
    }

    public function dioNumero(): bool
    {
        return $this->dio_numero ?? $this->numero !== null;
    }

    /**
     * @return BelongsTo<Campana, $this>
     */
    public function campana(): BelongsTo
    {
        return $this->belongsTo(Campana::class);
    }

    /**
     * @return BelongsTo<Contacto, $this>
     */
    public function contacto(): BelongsTo
    {
        return $this->belongsTo(Contacto::class);
    }

    /**
     * @return BelongsTo<Programado, $this>
     */
    public function programado(): BelongsTo
    {
        return $this->belongsTo(Programado::class);
    }
}
