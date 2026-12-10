<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Un ajuste de la plataforma (clave-valor). Se lee siempre a través de App\Support\Plataforma. */
class Setting extends Model
{
    protected $table = 'settings';

    protected $fillable = ['clave', 'valor'];

    protected $casts = ['valor' => 'array'];
}
