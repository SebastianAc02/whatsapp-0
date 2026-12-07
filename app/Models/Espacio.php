<?php

namespace App\Models;

use App\Dominio\PlantillasBase;
use Database\Factories\EspacioFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Context;
use Illuminate\Support\Str;

/**
 * @property int $id
 * @property string $numero
 * @property string $instancia
 * @property string $webhook_secret
 * @property string $api_token
 * @property string $zona_horaria
 * @property bool $conectado
 */
class Espacio extends Model
{
    /** @use HasFactory<EspacioFactory> */
    use HasFactory;

    protected $fillable = ['numero', 'instancia', 'webhook_secret', 'api_token', 'zona_horaria', 'conectado'];

    protected $hidden = ['webhook_secret', 'api_token'];

    protected function casts(): array
    {
        return ['conectado' => 'boolean'];
    }

    public static function actual(): ?self
    {
        $id = Context::get('espacio_id');

        return $id === null ? null : self::find($id);
    }

    /**
     * Las dos reglas de negocio.md nacen apagadas, ya con su plantilla base, hasta que el vendedor las prenda.
     */
    public const REGLAS_INICIALES = ['dos_llamadas_sin_respuesta' => 60, 'paso_a_on_hold' => 1440];

    public static function nuevo(string $numero): self
    {
        $espacio = self::create([
            'numero' => $numero,
            'instancia' => 'w0-'.$numero,
            'webhook_secret' => Str::random(40),
            'api_token' => Str::random(48),
            'zona_horaria' => (string) config('envios.zona_horaria'),
            'conectado' => false,
        ]);
        foreach (self::REGLAS_INICIALES as $evento => $demora) {
            Regla::create(['espacio_id' => $espacio->id, 'evento' => $evento, 'demora_minutos' => $demora, 'activa' => false]);
        }
        PlantillasBase::completar($espacio->id);

        return $espacio;
    }
}
