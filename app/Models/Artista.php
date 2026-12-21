<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Artista extends Model
{
    /** @use HasFactory<\Database\Factories\ArtistaFactory> */
    use HasFactory;

    protected $fillable = [
        'user_id',
        'disciplina_id',
        'nombre_artistico',
        'localidad_id',
        'slug',
        'img_perfil',
        'descripcion_actividad',
        'integrantes',
        'tiene_formacion',
        'detalle_formacion',
        'anio_inicio',
        'tiene_documentacion',
        'acepta_difusion',
        'telefono',
        'domicilio',
        'rol_proyecto',
        'visible',
        'estado',
        'motivo_rechazo',
    ];

    protected $casts = [
        'tiene_formacion'    => 'boolean',
        'tiene_documentacion'=> 'boolean',
        'acepta_difusion'    => 'boolean',
        'visible'            => 'boolean',
        'integrantes'        => 'array',
    ];

    public const ESTADO_PENDIENTE = 'pendiente';
    public const ESTADO_APROBADO  = 'aprobado';
    public const ESTADO_RECHAZADO = 'rechazado';

    // Auto-genera el slug desde el nombre artístico
    protected static function boot()
    {
        parent::boot();

        static::creating(function ($artista) {
            $artista->slug = Str::slug($artista->nombre_artistico) . '-' . uniqid();
            // $artista->slug = Str::slug($artista->nombre_artistico);
        });
    }

    // Relaciones
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function localidadRel()
    {
        return $this->belongsTo(Localidad::class, 'localidad_id');
    }

    /** Nombre de la localidad (desde la tabla localidades). */
    public function getNombreLocalidadAttribute(): ?string
    {
        return $this->localidadRel?->nombre;
    }

    public function disciplina()
    {
        return $this->belongsTo(Disciplina::class);
    }

    public function generos()
    {
        return $this->belongsToMany(Genero::class, 'artista_genero');
    }

    public function redes()
    {
        return $this->hasMany(ArtistaRedes::class);
    }

    public function media()
    {
        return $this->hasMany(Media::class)->orderBy('orden');
    }

    public function eventos()
    {
        return $this->belongsToMany(Evento::class, 'artista_evento')
                    ->withTimestamps();
    }

    // --- Scopes ---

    public function scopeAprobados($query)
    {
        return $query->where('estado', self::ESTADO_APROBADO);
    }

    /**
     * Perfiles que se muestran en el sitio público:
     * aprobados por el admin, visibles y con difusión aceptada por el artista.
     */
    public function scopePublicos($query)
    {
        return $query->where('estado', self::ESTADO_APROBADO)
                     ->where('visible', true)
                     ->where('acepta_difusion', true);
    }

    public function esPublico(): bool
    {
        // OJO: dentro del modelo `$this->visible` es la propiedad de Eloquent
        // (atributos serializables), no la columna: hay que usar getAttribute().
        return $this->getAttribute('estado') === self::ESTADO_APROBADO
            && (bool) $this->getAttribute('visible')
            && (bool) $this->getAttribute('acepta_difusion');
    }

    // Helpers útiles
    public function fotos()
    {
        return $this->hasMany(Media::class)->where('tipo', 'foto')->orderBy('orden');
    }

    public function tracks()
    {
        return $this->hasMany(Media::class)->where('tipo', 'audio_link')->orderBy('orden');
    }

    public function videos()
    {
        return $this->hasMany(Media::class)->where('tipo', 'video_link')->orderBy('orden');
    }

    public function tieneDisciplina(string $nombre): bool
    {
        return $this->disciplina->nombre === $nombre;
    }

    // pARA RUTA CON SLUG
    public function getRouteKeyName(): string
    {
        return 'slug';
    }
}
