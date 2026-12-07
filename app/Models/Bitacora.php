<?php

namespace App\Models;

use App\Models\Concerns\PerteneceAEspacio;
use Illuminate\Database\Eloquent\Model;

/**
 * Registro que solo crece. Nunca lleva un número ni un texto de fuera de la lista.
 *
 * @property int $id
 * @property string $tipo
 * @property int|null $contacto_id
 * @property array<string, mixed>|null $detalle
 */
class Bitacora extends Model
{
    use PerteneceAEspacio;

    public const UPDATED_AT = null;

    protected $table = 'bitacora';

    protected $fillable = ['espacio_id', 'tipo', 'contacto_id', 'detalle'];

    protected function casts(): array
    {
        return ['detalle' => 'array'];
    }

    /**
     * @param  array{espacio_id?: int|null, contacto_id?: int|null}  $refs
     * @param  array<string, mixed>  $detalle
     */
    public static function anotar(string $tipo, array $refs = [], array $detalle = []): void
    {
        self::create([
            'tipo' => $tipo,
            'espacio_id' => $refs['espacio_id'] ?? null,
            'contacto_id' => $refs['contacto_id'] ?? null,
            'detalle' => $detalle,
        ]);
    }
}
