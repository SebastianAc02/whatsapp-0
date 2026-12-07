<?php

namespace App\Models;

use App\Models\Concerns\PerteneceAEspacio;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property string $evento
 * @property int|null $contacto_id
 * @property string $fuente
 * @property string|null $id_externo
 * @property string $resultado
 */
class EventoRecibido extends Model
{
    use PerteneceAEspacio;

    protected $table = 'eventos_recibidos';

    protected $fillable = ['espacio_id', 'evento', 'contacto_id', 'fuente', 'id_externo', 'resultado'];

    /**
     * @return BelongsTo<Contacto, $this>
     */
    public function contacto(): BelongsTo
    {
        return $this->belongsTo(Contacto::class);
    }
}
