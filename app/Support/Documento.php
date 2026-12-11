<?php

namespace App\Support;

/**
 * Formato de los documentos peruanos (solo formato, no consulta si existen).
 *  - RUC: 11 dígitos que empiezan con 10, 15, 17 o 20.
 *  - DNI: 8 dígitos.
 */
class Documento
{
    public static function esRuc(?string $numero): bool
    {
        return is_string($numero) && preg_match('/^(10|15|17|20)\d{9}$/', $numero) === 1;
    }

    public static function esDni(?string $numero): bool
    {
        return is_string($numero) && preg_match('/^\d{8}$/', $numero) === 1;
    }

    /** 'ruc', 'dni' o null según el formato del número. */
    public static function tipo(?string $numero): ?string
    {
        return self::esRuc($numero) ? 'ruc' : (self::esDni($numero) ? 'dni' : null);
    }
}
