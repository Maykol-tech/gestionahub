<?php

namespace App\Support;

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Consulta de RUC (SUNAT) y DNI (RENIEC) en un proveedor externo, elegido en
 * Configuración general > Consultas externas.
 *
 *  - Nunca lanza excepciones: si está apagado, falta el token, el proveedor falla o no encuentra el
 *    documento, devuelve null.
 *  - El token se guarda cifrado (Crypt::encryptString) en settings "consultas.token_cifrado" y solo se
 *    descifra aquí, en el servidor. No se manda a vistas, respuestas JSON ni logs.
 *  - Los resultados encontrados se guardan 6 horas en caché para no pagar dos veces la misma consulta.
 *
 * Resultado normalizado:
 *   ['documento', 'tipo' => 'ruc'|'dni', 'nombre' (DNI) | 'razon_social' (RUC), 'direccion', 'estado', 'condicion']
 *
 * Los nombres de campo de cada proveedor se leen de forma tolerante (camelCase y snake_case): conviene
 * confirmar el formato real con un token usando el botón "Probar consulta".
 */
class ConsultaDocumento
{
    public const PROVEEDORES = [
        'apisnet' => 'apis.net.pe',
        'decolecta' => 'Decolecta',
        'factiliza' => 'Factiliza',
    ];

    private const URLS = [
        'apisnet' => ['ruc' => 'https://api.apis.net.pe/v2/sunat/ruc?numero={n}', 'dni' => 'https://api.apis.net.pe/v2/reniec/dni?numero={n}'],
        'decolecta' => ['ruc' => 'https://api.decolecta.com/v1/sunat/ruc?numero={n}', 'dni' => 'https://api.decolecta.com/v1/reniec/dni?numero={n}'],
        'factiliza' => ['ruc' => 'https://api.factiliza.com/v1/ruc/info/{n}', 'dni' => 'https://api.factiliza.com/v1/dni/info/{n}'],
    ];

    /** Horas que se recuerda un RUC encontrado. Los DNI no se guardan: son datos personales. */
    private const HORAS_CACHE = 6;

    public static function activo(): bool
    {
        $v = Plataforma::get('consultas.activo', false);

        return $v === true || $v === 1 || $v === '1' || $v === 'true';
    }

    public static function proveedor(): string
    {
        $p = (string) Plataforma::get('consultas.proveedor', '');

        return array_key_exists($p, self::PROVEEDORES) ? $p : '';
    }

    /** ¿Hay un token guardado que se pueda descifrar? */
    public static function tokenConfigurado(): bool
    {
        return self::token() !== '';
    }

    /** Encendido, con proveedor válido y token: se puede mostrar el botón "Buscar". */
    public static function disponible(): bool
    {
        return self::activo() && self::proveedor() !== '' && self::tokenConfigurado();
    }

    /** Cifra el token para guardarlo en settings. */
    public static function cifrar(string $token): string
    {
        return Crypt::encryptString($token);
    }

    /** Token en claro, solo para llamar al proveedor. '' si falta o no se puede descifrar (por ejemplo, tras cambiar APP_KEY). */
    private static function token(): string
    {
        $cifrado = (string) Plataforma::get('consultas.token_cifrado', '');
        if ($cifrado === '') {
            return '';
        }
        try {
            return Crypt::decryptString($cifrado);
        } catch (DecryptException) {
            return '';
        } catch (\Throwable) {
            return '';
        }
    }

    public static function consultarRuc(string $ruc): ?array
    {
        return Documento::esRuc($ruc) ? self::consultar('ruc', $ruc) : null;
    }

    public static function consultarDni(string $dni): ?array
    {
        return Documento::esDni($dni) ? self::consultar('dni', $dni) : null;
    }

    private static function consultar(string $tipo, string $numero): ?array
    {
        if (! self::disponible()) {
            return null;
        }
        $proveedor = self::proveedor();
        $clave = "consulta_documento_{$proveedor}_{$tipo}_{$numero}";
        $usarCache = $tipo === 'ruc';

        try {
            $guardado = $usarCache ? Cache::get($clave) : null;
        } catch (\Throwable) {
            $guardado = null;
        }
        if (is_array($guardado)) {
            return $guardado;
        }

        $url = str_replace('{n}', rawurlencode($numero), self::URLS[$proveedor][$tipo]);
        try {
            $r = Http::timeout(8)->acceptJson()->withToken(self::token())->get($url);
        } catch (\Throwable $e) {
            Log::warning('Consulta de documento: no se pudo conectar con el proveedor.', ['proveedor' => $proveedor, 'tipo' => $tipo, 'error' => class_basename($e)]);

            return null;
        }

        if (! $r->successful()) {
            // 404 / 422 = no existe; lo demás (401, 429, 500...) se registra sin el token ni el número
            if (! in_array($r->status(), [404, 422], true)) {
                Log::warning('Consulta de documento: el proveedor respondió con error.', ['proveedor' => $proveedor, 'tipo' => $tipo, 'status' => $r->status()]);
            }

            return null;
        }

        try {
            $datos = self::normalizar($tipo, $numero, $r->json());
        } catch (\Throwable) {
            $datos = null;
        }

        if ($datos !== null && $usarCache) {
            try {
                Cache::put($clave, $datos, now()->addHours(self::HORAS_CACHE));
            } catch (\Throwable) {
                // sin caché también funciona
            }
        }

        return $datos;
    }

    /** Convierte la respuesta de cualquier proveedor al formato común. null si no trae lo esencial. */
    private static function normalizar(string $tipo, string $numero, mixed $json): ?array
    {
        if (! is_array($json)) {
            return null;
        }
        // Factiliza y otros envuelven en {success, data}; si success es false, no se encontró
        if (array_key_exists('success', $json) && $json['success'] === false) {
            return null;
        }
        $d = isset($json['data']) && is_array($json['data']) ? $json['data'] : $json;

        $documento = self::campo($d, ['numeroDocumento', 'numero_documento', 'document_number', 'numero', 'ruc', 'dni']) ?? $numero;
        $base = [
            'documento' => preg_replace('/\D/', '', $documento) ?: $numero,
            'tipo' => $tipo,
        ];

        if ($tipo === 'ruc') {
            $razon = self::campo($d, ['razonSocial', 'razon_social', 'nombre_o_razon_social', 'nombreORazonSocial', 'nombre']);
            if ($razon === null) {
                return null;
            }

            return $base + [
                'razon_social' => $razon,
                'direccion' => self::campo($d, ['direccion', 'direccion_completa', 'domicilio_fiscal', 'domicilioFiscal']),
                'estado' => self::campo($d, ['estado']),
                'condicion' => self::campo($d, ['condicion']),
            ];
        }

        $nombres = self::campo($d, ['nombres', 'first_name', 'firstName']);
        $paterno = self::campo($d, ['apellidoPaterno', 'apellido_paterno', 'first_last_name', 'firstLastName']);
        $materno = self::campo($d, ['apellidoMaterno', 'apellido_materno', 'second_last_name', 'secondLastName']);
        $nombre = trim(implode(' ', array_filter([$nombres, $paterno, $materno])));
        if ($nombre === '' || $nombres === null) {
            $nombre = (string) (self::campo($d, ['nombre_completo', 'nombreCompleto', 'full_name', 'fullName', 'nombre']) ?? $nombre);
        }
        if ($nombre === '') {
            return null;
        }

        return $base + [
            'nombre' => $nombre,
            'direccion' => self::campo($d, ['direccion', 'direccion_completa']),
            'estado' => null,
            'condicion' => null,
        ];
    }

    /** Primer valor de texto no vacío entre varias claves posibles, sin espacios de más. */
    private static function campo(array $d, array $claves): ?string
    {
        foreach ($claves as $k) {
            $v = $d[$k] ?? null;
            if (is_scalar($v)) {
                $v = trim(preg_replace('/\s+/u', ' ', (string) $v) ?? '');
                if ($v !== '' && $v !== '-') {
                    return $v;
                }
            }
        }

        return null;
    }
}
