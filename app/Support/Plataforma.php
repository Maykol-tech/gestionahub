<?php

namespace App\Support;

use App\Models\Setting;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;

/**
 * Configuración general de la plataforma (la edita el superadmin en /superadmin/configuracion).
 * Se guarda como pares clave-valor en la tabla settings ("plataforma.nombre_sistema", "login.titulo"...).
 * Si la tabla no existe todavía o falla la base, se usan los valores por defecto: nunca rompe una página.
 */
class Plataforma
{
    public const CACHE = 'plataforma_settings';

    public const DEFECTO = [
        'plataforma' => [
            'nombre_sistema' => 'GestionaHub',
            'nombre' => 'GestionaHub',
            'sigla' => 'GH',
            'ruc' => '',
            'telefono' => '',
            'correo' => '',
            'direccion' => '',
            // Logo del negocio para documentos (manual PDF); si falta se usa el de Apariencia
            'logo' => '',
            // Pie de página del panel (texto libre, junto al crédito del desarrollador)
            'pie' => '',
            // Desarrollador: pie_texto es su nombre y pie_url su web (claves de la primera versión, se conservan)
            'pie_texto' => 'Intelecta Lab',
            'pie_url' => '',
            'pie_pdf' => 'GestionaHub · Sistema de gestión para negocios',
            'privacidad' => '',
        ],
        'apariencia' => [
            'logo' => '',
            'favicon' => '',
            // Nombre corto en el menú lateral y la marca del login; si falta, el nombre del sistema
            'nombre_mostrado' => '',
        ],
        'login' => [
            'titulo' => 'Todo tu negocio,',
            'resaltado' => 'en un solo panel.',
            'texto' => 'Pedidos, productos, clientes, caja y delivery conectados en tiempo real. Diseñado para negocios peruanos que quieren crecer con orden.',
            'imagen' => '',
            'pie' => 'Intelecta Lab',
            // Logo propio del login; si falta se usa el de Apariencia
            'logo' => '',
            // Lado del formulario: encabezado y un aviso opcional (no tocan el formulario ni la seguridad)
            'form_titulo' => 'Ingresa a tu panel',
            'form_subtitulo' => 'Administra tu negocio desde cualquier lugar.',
            'mensaje' => '',
        ],
        // Portal público: páginas legales, registro de negocios y aviso del Libro de Reclamaciones
        'portal' => [
            'terminos' => '',
            'registro_abierto' => true,
            'registro_mensaje' => '',
            'reclamos_correo' => '',
        ],
        // Leads de la plataforma: etapas del embudo (lista de {clave, nombre}; vacío = las de siempre) y aviso por correo
        'leads' => [
            'etapas' => [],
            'aviso_activo' => false,
            'aviso_correo' => '',
        ],
        // Suscripción SaaS: prueba gratis, avisos, días de gracia y meses cobrados en el plan anual (ver AjustesSuscripcion)
        'suscripciones' => [
            'dias_prueba' => 14,
            'avisos' => [7, 3, 1],
            'gracia' => 3,
            'meses_anual' => 10,
        ],
        // Consulta de RUC y DNI en un servicio externo (ver ConsultaDocumento). El token se guarda cifrado
        // con Crypt::encryptString y nunca se manda a la vista: solo se muestra si está configurado.
        'consultas' => [
            'activo' => false,
            'proveedor' => '',
            'token_cifrado' => '',
        ],
        // Facturación electrónica: ambiente y series con que nace la configuración SUNAT de cada negocio nuevo
        // (ver SunatConfiguracion::valoresIniciales). No cambia las configuraciones que ya existen.
        'comprobantes' => [
            'ambiente_defecto' => 'simulado',
            'serie_factura_defecto' => 'F001',
            'serie_boleta_defecto' => 'B001',
        ],
    ];

    /** Toda la configuración, con los valores por defecto debajo de lo guardado. */
    public static function todo(): array
    {
        try {
            $guardado = Cache::rememberForever(self::CACHE, fn () => Setting::query()->pluck('valor', 'clave')->all());
        } catch (\Throwable) {
            $guardado = [];
        }

        $todo = self::DEFECTO;
        foreach ($guardado as $clave => $valor) {
            if (Arr::has(self::DEFECTO, $clave)) {
                Arr::set($todo, $clave, $valor ?? '');
            }
        }

        return $todo;
    }

    /** Un valor: Plataforma::get('plataforma.nombre_sistema'). */
    public static function get(string $clave, mixed $defecto = null): mixed
    {
        return Arr::get(self::todo(), $clave, $defecto);
    }

    /** Guarda varios valores de una vez. Solo acepta claves conocidas. */
    public static function guardar(array $valores): void
    {
        foreach ($valores as $clave => $valor) {
            if (! Arr::has(self::DEFECTO, $clave)) {
                continue;
            }
            Setting::updateOrCreate(['clave' => $clave], ['valor' => $valor]);
        }
        self::olvidar();
    }

    public static function olvidar(): void
    {
        Cache::forget(self::CACHE);
    }

    /** Nombre visible del sistema (título de pestañas, menú, login). */
    public static function nombre(): string
    {
        return (string) (self::get('plataforma.nombre_sistema') ?: 'GestionaHub');
    }

    /** Nombre que se ve en el menú lateral y en la marca del login (Apariencia); si no hay, el del sistema. */
    public static function nombreMostrado(): string
    {
        return trim((string) self::get('apariencia.nombre_mostrado')) ?: self::nombre();
    }

    /** Primera imagen configurada entre varias claves (p. ej. logo del login y, si falta, el de Apariencia). */
    public static function primeraImagen(string ...$claves): ?string
    {
        foreach ($claves as $clave) {
            if ($url = self::imagen($clave)) {
                return $url;
            }
        }

        return null;
    }

    /** ¿Se pueden crear cuentas nuevas? Solo queda cerrado si se guardó explícitamente como apagado. */
    public static function registroAbierto(): bool
    {
        $v = self::get('portal.registro_abierto', true);

        return ! ($v === false || $v === 0 || $v === '0' || $v === 'false');
    }

    /**
     * Enlace a una página legal ('privacidad' | 'terminos'): la página interna si tiene texto,
     * si no la URL externa del editor de la landing, o null si no hay ninguna.
     */
    public static function urlLegal(string $tipo): ?string
    {
        $clave = ['privacidad' => 'plataforma.privacidad', 'terminos' => 'portal.terminos'][$tipo] ?? null;
        if ($clave === null) {
            return null;
        }
        if (trim((string) self::get($clave, '')) !== '') {
            return route($tipo);
        }
        try {
            $externa = trim((string) (\App\Models\LandingContenido::todo()['empresa'][$tipo . '_url'] ?? ''));
        } catch (\Throwable) {
            $externa = '';
        }

        return $externa !== '' ? $externa : null;
    }

    /** RUC de la plataforma (Configuración general > Negocio); si falta, el que quedó en el editor de la landing. */
    public static function ruc(): string
    {
        $ruc = trim((string) self::get('plataforma.ruc', ''));
        if ($ruc !== '') {
            return $ruc;
        }
        try {
            return trim((string) (\App\Models\LandingContenido::todo()['empresa']['ruc'] ?? ''));
        } catch (\Throwable) {
            return '';
        }
    }

    /** URL pública de una imagen guardada (logo, favicon, imagen del login) o null. */
    public static function imagen(string $clave): ?string
    {
        $ruta = (string) self::get($clave, '');

        return $ruta !== '' ? Storage::disk('public')->url($ruta) : null;
    }
}
