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
            'pie_texto' => 'Intelecta Lab',
            'pie_url' => '',
            'pie_pdf' => 'GestionaHub · Sistema de gestión para negocios',
            'privacidad' => '',
        ],
        'apariencia' => [
            'logo' => '',
            'favicon' => '',
        ],
        'login' => [
            'titulo' => 'Todo tu negocio,',
            'resaltado' => 'en un solo panel.',
            'texto' => 'Pedidos, productos, clientes, caja y delivery conectados en tiempo real. Diseñado para negocios peruanos que quieren crecer con orden.',
            'imagen' => '',
            'pie' => 'Intelecta Lab',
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

    /** URL pública de una imagen guardada (logo, favicon, imagen del login) o null. */
    public static function imagen(string $clave): ?string
    {
        $ruta = (string) self::get($clave, '');

        return $ruta !== '' ? Storage::disk('public')->url($ruta) : null;
    }
}
