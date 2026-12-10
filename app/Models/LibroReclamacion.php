<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;

/** Hoja de reclamacion del libro de reclamaciones de la landing (INDECOPI). */
class LibroReclamacion extends Model
{
    protected $table = 'libro_reclamaciones';

    public const TIPOS = ['reclamo' => 'Reclamo', 'queja' => 'Queja'];

    public const DOCUMENTOS = ['DNI', 'CE', 'RUC'];

    /** Plazo legal de respuesta (días calendario). */
    public const PLAZO_DIAS = 30;

    protected $fillable = [
        'numero', 'tipo', 'nombre', 'documento_tipo', 'documento', 'email', 'telefono', 'pedido', 'detalle', 'ip',
    ];

    /** Estado y respuesta del superadmin (tabla aparte: libro_reclamaciones_gestion). */
    public function gestion(): HasOne
    {
        return $this->hasOne(LibroReclamacionGestion::class, 'libro_reclamacion_id');
    }

    /** Sin fila de gestión = pendiente. */
    public function estado(): string
    {
        return $this->gestion?->estado ?: 'pendiente';
    }

    public function respondido(): bool
    {
        return $this->estado() === 'respondido';
    }

    /** Fecha límite para responder: fecha de registro + 30 días calendario. */
    public function plazo(): Carbon
    {
        return ($this->created_at ?? now())->copy()->addDays(self::PLAZO_DIAS);
    }

    /** Días que faltan para el plazo (negativo si ya pasó). */
    public function diasRestantes(): int
    {
        return (int) today()->diffInDays($this->plazo()->copy()->startOfDay(), false);
    }

    public function vencido(): bool
    {
        return ! $this->respondido() && $this->diasRestantes() < 0;
    }

    /** Reclamos que todavía no tienen respuesta (pendientes o en proceso). */
    public function scopeSinResponder(Builder $q): Builder
    {
        return $q->whereDoesntHave('gestion', fn ($g) => $g->where('estado', 'respondido'));
    }

    /** Reclamos sin respuesta cuyo plazo (día de registro + 30) ya pasó: misma regla de días calendario que vencido(). */
    public function scopeVencidos(Builder $q): Builder
    {
        return $q->sinResponder()->where('created_at', '<', today()->subDays(self::PLAZO_DIAS));
    }

    /** Filtra por estado, contando los que no tienen fila como pendientes. */
    public function scopeConEstado(Builder $q, string $estado): Builder
    {
        if ($estado === 'pendiente') {
            return $q->where(fn ($w) => $w->whereDoesntHave('gestion')->orWhereHas('gestion', fn ($g) => $g->where('estado', 'pendiente')));
        }

        return $q->whereHas('gestion', fn ($g) => $g->where('estado', $estado));
    }
}
