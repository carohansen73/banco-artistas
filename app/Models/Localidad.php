<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Localidad extends Model
{
    protected $table = 'localidades';

    protected $fillable = ['nombre', 'es_local', 'activa'];

    protected $casts = [
        'es_local' => 'boolean',
        'activa'   => 'boolean',
    ];

    public function artistas()
    {
        return $this->hasMany(Artista::class);
    }

    public function scopeActivas($query)
    {
        return $query->where('activa', true);
    }

    public function scopeLocales($query)
    {
        return $query->where('es_local', true);
    }

    /** Minúsculas, sin tildes y sin espacios sobrantes. */
    public static function normalizar(?string $texto): string
    {
        return preg_replace('/\s+/', ' ', trim(Str::lower(Str::ascii((string) $texto))));
    }

    /** Busca una localidad activa por nombre, ignorando mayúsculas y tildes. */
    public static function buscarPorTexto(?string $texto): ?self
    {
        $clave = self::normalizar($texto);
        if ($clave === '') {
            return null;
        }

        return self::activas()->get()->first(
            fn (self $l) => self::normalizar($l->nombre) === $clave
        );
    }
}
