<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Artículo del blog de la landing (lo escribe el superadmin). No pertenece a ningún negocio: sin tenant_id.
 * Estados: borrador (no se ve), programado (se ve desde publicado_en) y publicado.
 */
class BlogArticulo extends Model
{
    protected $table = 'blog_articulos';

    public const ESTADOS = ['borrador' => 'Borrador', 'programado' => 'Programado', 'publicado' => 'Publicado'];

    private const MESES = [1 => 'ene', 'feb', 'mar', 'abr', 'may', 'jun', 'jul', 'ago', 'sep', 'oct', 'nov', 'dic'];

    protected $fillable = ['titulo', 'slug', 'resumen', 'contenido_html', 'etiqueta', 'autor', 'portada', 'estado', 'publicado_en', 'autor_id'];

    protected $casts = ['publicado_en' => 'datetime'];

    /** Los que ya se ven en la landing: publicados, o programados cuya fecha ya llegó. */
    public function scopeVisibles(Builder $q): Builder
    {
        return $q->whereIn('estado', ['publicado', 'programado'])
            ->whereNotNull('publicado_en')
            ->where('publicado_en', '<=', now());
    }

    public function visible(): bool
    {
        return in_array($this->estado, ['publicado', 'programado'], true)
            && $this->publicado_en && $this->publicado_en->lte(now());
    }

    /** Estado que se muestra en el panel (un programado cuya fecha pasó ya está publicado). */
    public function estadoVisible(): string
    {
        return $this->estado === 'programado' && $this->visible() ? 'publicado' : $this->estado;
    }

    public function portadaUrl(): ?string
    {
        return $this->portada ? Storage::disk('public')->url($this->portada) : null;
    }

    public static function fechaCorta(?Carbon $fecha): string
    {
        return $fecha ? $fecha->day . ' ' . self::MESES[$fecha->month] . ' ' . $fecha->year : '';
    }

    /** Slug libre a partir del título (agrega -2, -3... si ya existe). */
    public static function slugLibre(string $base, ?int $excepto = null): string
    {
        $base = Str::limit(Str::slug($base), 70, '') ?: 'articulo';
        $slug = $base;
        $n = 2;
        while (static::where('slug', $slug)->when($excepto, fn ($q) => $q->where('id', '!=', $excepto))->exists()) {
            $slug = $base . '-' . $n++;
        }

        return $slug;
    }

    /** Datos para la tarjeta de la landing y la página del artículo (mismo formato que los ejemplos). */
    public function tarjeta(): array
    {
        return [
            'slug' => $this->slug,
            'titulo' => $this->titulo,
            'resumen' => (string) $this->resumen,
            'fecha' => self::fechaCorta($this->publicado_en ?? $this->created_at),
            'imagen' => (string) $this->portadaUrl(),
            'enlace' => '/blog/' . $this->slug,
            'etiqueta' => (string) $this->etiqueta,
            'autor' => (string) $this->autor,
            'html' => (string) $this->contenido_html,
        ];
    }
}
