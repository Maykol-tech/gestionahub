<?php

namespace App\Rules;

use App\Support\Documento;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Valida el formato de un RUC o DNI peruano.
 *   new DocumentoValido('ruc')  -> 11 dígitos con prefijo 10, 15, 17 o 20
 *   new DocumentoValido('dni')  -> 8 dígitos
 *   new DocumentoValido()       -> cualquiera de los dos
 */
class DocumentoValido implements ValidationRule
{
    public function __construct(private ?string $tipo = null)
    {
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $numero = is_scalar($value) ? (string) $value : '';

        $valido = match ($this->tipo) {
            'ruc' => Documento::esRuc($numero),
            'dni' => Documento::esDni($numero),
            default => Documento::tipo($numero) !== null,
        };
        if ($valido) {
            return;
        }

        $fail(match ($this->tipo) {
            'ruc' => 'El RUC tiene 11 dígitos y empieza con 10, 15, 17 o 20.',
            'dni' => 'El DNI tiene 8 dígitos.',
            default => 'Escribe un DNI (8 dígitos) o un RUC (11 dígitos).',
        });
    }
}
