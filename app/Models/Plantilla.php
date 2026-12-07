<?php

namespace App\Models;

use App\Models\Concerns\PerteneceAEspacio;
use Database\Factories\PlantillaFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $nombre
 * @property int $version
 * @property string $texto
 * @property bool $activa
 */
class Plantilla extends Model
{
    /** @use HasFactory<PlantillaFactory> */
    use HasFactory, PerteneceAEspacio;

    protected $fillable = ['espacio_id', 'nombre', 'version', 'texto', 'activa'];

    protected $attributes = ['version' => 1, 'activa' => true];

    protected function casts(): array
    {
        return ['activa' => 'boolean', 'version' => 'integer'];
    }
}
