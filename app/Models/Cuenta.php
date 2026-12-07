<?php

namespace App\Models;

use App\Enums\EstadoCuenta;
use App\Models\Concerns\PerteneceAEspacio;
use Database\Factories\CuentaFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property int $espacio_id
 * @property string $nombre
 * @property string|null $ciudad
 * @property string|null $departamento
 * @property EstadoCuenta $estado
 * @property int $ciclo
 */
class Cuenta extends Model
{
    /** @use HasFactory<CuentaFactory> */
    use HasFactory, PerteneceAEspacio;

    protected $table = 'cuentas';

    protected $fillable = ['espacio_id', 'nombre', 'ciudad', 'departamento', 'estado', 'ciclo'];

    protected $attributes = ['estado' => 'activa', 'ciclo' => 1];

    protected function casts(): array
    {
        return ['estado' => EstadoCuenta::class, 'ciclo' => 'integer'];
    }

    /**
     * @return HasMany<Contacto, $this>
     */
    public function contactos(): HasMany
    {
        return $this->hasMany(Contacto::class);
    }
}
