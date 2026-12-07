<?php

namespace App\Models;

use App\Casts\Telefono;
use App\Dominio\Saludo;
use App\Models\Concerns\PerteneceAEspacio;
use Database\Factories\ContactoFactory;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * @property int $id
 * @property int $espacio_id
 * @property int $cuenta_id
 * @property string|null $nombre
 * @property string|null $saludo
 * @property string $telefono
 * @property-read Cuenta $cuenta
 */
class Contacto extends Model
{
    /** @use HasFactory<ContactoFactory> */
    use HasFactory, PerteneceAEspacio;

    protected $fillable = ['espacio_id', 'cuenta_id', 'nombre', 'saludo', 'telefono'];

    protected function casts(): array
    {
        return ['telefono' => Telefono::class];
    }

    /** Al cambiar el nombre se recalcula el saludo, salvo que en el mismo guardado se haya puesto a mano. */
    protected static function booted(): void
    {
        static::saving(function (Contacto $c) {
            if ($c->isDirty('nombre') && ! $c->isDirty('saludo')) {
                $c->saludo = Saludo::de($c->nombre);
            }
        });
    }

    /**
     * El nombre se guarda sin emojis; vacío queda null.
     *
     * @return Attribute<string|null, string|null>
     */
    protected function nombre(): Attribute
    {
        return Attribute::make(set: fn (?string $v) => ($limpio = Saludo::sinEmojis((string) $v)) === '' ? null : $limpio);
    }

    /**
     * @return BelongsTo<Cuenta, $this>
     */
    public function cuenta(): BelongsTo
    {
        return $this->belongsTo(Cuenta::class);
    }

    /**
     * @return HasMany<Toque, $this>
     */
    public function toques(): HasMany
    {
        return $this->hasMany(Toque::class);
    }

    /**
     * @return HasOne<Toque, $this>
     */
    public function ultimoToque(): HasOne
    {
        return $this->hasOne(Toque::class)->latestOfMany('enviado_en');
    }

    /**
     * @return HasMany<Programado, $this>
     */
    public function programados(): HasMany
    {
        return $this->hasMany(Programado::class);
    }

    /**
     * @return HasMany<EventoRecibido, $this>
     */
    public function eventos(): HasMany
    {
        return $this->hasMany(EventoRecibido::class);
    }

    public function iniciales(): string
    {
        $partes = preg_split('/\s+/', trim((string) ($this->nombre ?: $this->telefono))) ?: [];

        return mb_strtoupper(implode('', array_map(fn ($p) => mb_substr($p, 0, 1), array_slice($partes, 0, 2))));
    }
}
