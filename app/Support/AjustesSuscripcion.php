<?php

namespace App\Support;

use App\Http\Controllers\RegistroController;

/**
 * Ajustes de la suscripción SaaS (Configuración general > Planes y Suscripciones):
 * días de prueba, avisos antes de que termine, días de gracia y cuántos meses se cobran en el plan anual.
 * Cada valor se lee de Plataforma, se acota a un rango seguro y, si falta, usa las constantes de siempre.
 */
class AjustesSuscripcion
{
    public const MESES_ANUAL = 10;

    public static function diasPrueba(): int
    {
        return self::entero('suscripciones.dias_prueba', RegistroController::DIAS_PRUEBA, 1, 90);
    }

    /** Días antes del fin de la prueba en que se avisa por correo (de mayor a menor, hasta 5). Vacío = sin avisos. */
    public static function avisos(): array
    {
        $v = Plataforma::get('suscripciones.avisos', Prueba::AVISOS);
        if ($v === '' || $v === null) {
            return [];
        }
        if (is_string($v)) {
            $v = self::leerLista($v) ?? Prueba::AVISOS;
        }
        if (! is_array($v)) {
            return Prueba::AVISOS;
        }

        return self::limpiarLista($v);
    }

    public static function gracia(): int
    {
        return self::entero('suscripciones.gracia', Prueba::GRACIA, 0, 30);
    }

    /** Meses que se cobran por un año (10 = 2 meses gratis). */
    public static function mesesAnual(): float
    {
        $v = Plataforma::get('suscripciones.meses_anual', self::MESES_ANUAL);
        if (! is_numeric($v)) {
            return (float) self::MESES_ANUAL;
        }

        return max(1.0, min(12.0, (float) $v));
    }

    public static function precioAnualDe(float $mensual): float
    {
        return round($mensual * self::mesesAnual(), 2);
    }

    /** Descuento del plan anual frente a 12 meses, en porcentaje entero. */
    public static function descuentoAnual(): int
    {
        return (int) round((1 - self::mesesAnual() / 12) * 100);
    }

    public static function mesesGratis(): int|float
    {
        $m = 12 - self::mesesAnual();

        return floor($m) == $m ? (int) $m : $m;
    }

    /** Texto del botón del ciclo anual: "Anual (2 meses gratis)", "Anual (1 mes gratis)" o "Anual". */
    public static function textoAnual(string $sep = ' ('): string
    {
        $m = self::mesesGratis();
        if ($m <= 0) {
            return 'Anual';
        }
        $txt = self::numero($m) . ($m == 1 ? ' mes gratis' : ' meses gratis');

        return $sep === ' (' ? "Anual ({$txt})" : "Anual{$sep}{$txt}";
    }

    /** "2", "1.5" (sin ceros de más). */
    public static function numero(int|float $n): string
    {
        return floor($n) == $n ? (string) (int) $n : rtrim(rtrim(number_format($n, 2, '.', ''), '0'), '.');
    }

    /** "7, 3, 1" -> [7, 3, 1]. Devuelve null si el texto no es una lista de números. */
    public static function leerLista(string $texto): ?array
    {
        $texto = trim($texto);
        if ($texto === '') {
            return [];
        }
        if (! preg_match('/^\d+(\s*,\s*\d+)*\s*,?$/', $texto)) {
            return null;
        }

        return array_map('intval', array_filter(array_map('trim', explode(',', $texto)), fn ($x) => $x !== ''));
    }

    /** Enteros 1..60, sin repetir, de mayor a menor, hasta 5. */
    public static function limpiarLista(array $lista): array
    {
        $l = collect($lista)->filter(fn ($x) => is_numeric($x))->map(fn ($x) => (int) $x)
            ->filter(fn ($x) => $x >= 1 && $x <= 60)->unique()->sortDesc()->values()->take(5)->all();

        return array_values($l);
    }

    private static function entero(string $clave, int $defecto, int $min, int $max): int
    {
        $v = Plataforma::get($clave, $defecto);
        if (! is_numeric($v)) {
            return $defecto;
        }

        return max($min, min($max, (int) $v));
    }
}
