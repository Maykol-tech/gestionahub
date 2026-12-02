<?php

namespace App\Support;

use Carbon\Carbon;
use Carbon\CarbonInterface;

/**
 * Día y hora del negocio (Lima). La app guarda todo en UTC (app.timezone), pero "hoy", la caja del día,
 * el horario de atención y el vencimiento de cupones se cuentan con la hora de Perú.
 *
 * Para filtrar columnas guardadas en UTC (created_at) por un día de Lima, usar rango():
 *   ->whereBetween('created_at', Hoy::rango($dia))
 */
class Hoy
{
    public const ZONA = 'America/Lima';

    /** Ahora mismo, en hora de Lima. */
    public static function ahora(): Carbon
    {
        return now(self::ZONA);
    }

    /** Fecha de hoy en Lima (Y-m-d). */
    public static function fecha(): string
    {
        return self::ahora()->toDateString();
    }

    /**
     * Inicio y fin (en UTC) del día de Lima indicado. Se toma solo la fecha (Y-m-d) del valor recibido;
     * sin valor, es el día de hoy en Lima.
     *
     * @return array{0: Carbon, 1: Carbon}
     */
    public static function rango(CarbonInterface|string|null $dia = null): array
    {
        $fecha = $dia instanceof CarbonInterface ? $dia->toDateString() : ($dia ? substr((string) $dia, 0, 10) : self::fecha());
        $inicio = Carbon::createFromFormat('Y-m-d', $fecha, self::ZONA)->startOfDay();

        return [$inicio->copy()->utc(), $inicio->copy()->endOfDay()->utc()];
    }

    /** Rango en UTC entre dos fechas de Lima (ambas incluidas). */
    public static function rangoEntre(CarbonInterface|string $desde, CarbonInterface|string $hasta): array
    {
        return [self::rango($desde)[0], self::rango($hasta)[1]];
    }

    /** Pasa una fecha guardada en UTC a hora de Lima para mostrarla. */
    public static function local(CarbonInterface|string|null $valor): ?Carbon
    {
        if ($valor === null || $valor === '') {
            return null;
        }

        return Carbon::parse($valor, 'UTC')->setTimezone(self::ZONA);
    }

    /** Convierte una fecha y hora escrita en hora de Lima ("Y-m-d H:i") al instante en UTC para guardarla. */
    public static function desdeLocal(string $valor, string $formato = 'Y-m-d H:i'): Carbon
    {
        return Carbon::createFromFormat($formato, $valor, self::ZONA)->utc();
    }
}
