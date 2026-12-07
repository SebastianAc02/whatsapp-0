<?php

namespace App\Models\Concerns;

use App\Models\Espacio;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Context;

/**
 * Aísla cada modelo por el espacio de la sesión (Context 'espacio_id').
 */
trait PerteneceAEspacio
{
    public static function bootPerteneceAEspacio(): void
    {
        static::addGlobalScope('espacio', function (Builder $query) {
            $id = Context::get('espacio_id');
            if ($id !== null) {
                $query->where($query->getModel()->getTable().'.espacio_id', $id);
            }
        });

        static::creating(function ($modelo) {
            if ($modelo->espacio_id === null) {
                $modelo->espacio_id = Context::get('espacio_id');
            }
        });
    }

    /**
     * @return BelongsTo<Espacio, $this>
     */
    public function espacio(): BelongsTo
    {
        return $this->belongsTo(Espacio::class);
    }
}
