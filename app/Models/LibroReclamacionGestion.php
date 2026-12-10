<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Seguimiento de una hoja del Libro de Reclamaciones: estado, respuesta y quién respondió (nivel plataforma, sin tenant). */
class LibroReclamacionGestion extends Model
{
    protected $table = 'libro_reclamaciones_gestion';

    public const ESTADOS = ['pendiente' => 'Pendiente', 'en_proceso' => 'En proceso', 'respondido' => 'Respondido'];

    protected $fillable = ['libro_reclamacion_id', 'estado', 'respuesta', 'respondido_at', 'user_id'];

    protected $casts = ['respondido_at' => 'datetime'];

    public function reclamo(): BelongsTo
    {
        return $this->belongsTo(LibroReclamacion::class, 'libro_reclamacion_id');
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
