<?php

namespace App\Http\Controllers\Superadmin;

use App\Http\Controllers\Controller;
use App\Services\Respaldos;
use App\Support\Plataforma;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/** Configuración General de la plataforma (solo superadmin). Los datos van a la tabla settings vía App\Support\Plataforma. */
class ConfiguracionController extends Controller
{
    public const PESTANAS = [
        'negocio' => 'Negocio',
        'portada' => 'Portada y Login',
        'apariencia' => 'Apariencia',
        'respaldos' => 'Respaldos y Mantenimiento',
    ];

    /** Logos y fondos: PNG, JPG o WebP. */
    private const LOGO = ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:1024'];

    public function pagina(Request $request, Respaldos $respaldos)
    {
        // "plataforma" era el nombre anterior de la pestaña Negocio: los enlaces viejos siguen funcionando
        $pedida = $request->query('tab') === 'plataforma' ? 'negocio' : $request->query('tab');
        $tab = array_key_exists($pedida, self::PESTANAS) ? $pedida : 'negocio';

        return view('superadmin.configuracion', [
            'tab' => $tab,
            'pestanas' => self::PESTANAS,
            'c' => Plataforma::todo(),
            'respaldos' => $tab === 'respaldos' ? $respaldos->listar() : [],
            'espacio' => $tab === 'respaldos' ? $respaldos->espacioUsado() : 0,
        ]);
    }

    public function guardarPlataforma(Request $request): RedirectResponse
    {
        $d = $request->validate([
            'nombre_sistema' => ['required', 'string', 'max:60'],
            'nombre' => ['required', 'string', 'max:150'],
            'sigla' => ['nullable', 'string', 'max:12'],
            'ruc' => ['nullable', 'digits:11'],
            'telefono' => ['nullable', 'string', 'max:30', 'regex:/^[0-9 +()-]*$/'],
            'correo' => ['nullable', 'email', 'max:150'],
            'direccion' => ['nullable', 'string', 'max:255'],
            'pie' => ['nullable', 'string', 'max:160'],
            'pie_texto' => ['nullable', 'string', 'max:120'],
            'pie_url' => ['nullable', 'url', 'max:255'],
            'pie_pdf' => ['nullable', 'string', 'max:200'],
            'privacidad' => ['nullable', 'string', 'max:20000'],
            'logo' => self::LOGO,
        ], [
            'ruc.digits' => 'El RUC debe tener 11 dígitos.',
            'telefono.regex' => 'El teléfono solo puede tener números, espacios y los signos + ( ) -.',
            'pie_url.url' => 'La URL del desarrollador debe empezar con http:// o https://.',
        ] + $this->mensajesLogo('logo', 'El logo del negocio'));

        $valores = collect($d)->except('logo')->mapWithKeys(fn ($v, $k) => ["plataforma.$k" => trim((string) $v)])->all();
        if (($ruta = $this->archivo($request, 'logo', 'plataforma.logo')) !== null) {
            $valores['plataforma.logo'] = $ruta;
        }
        Plataforma::guardar($valores);

        return $this->volver('negocio', 'Datos del negocio guardados.');
    }

    public function guardarPortada(Request $request): RedirectResponse
    {
        $d = $request->validate([
            'titulo' => ['required', 'string', 'max:80'],
            'resaltado' => ['nullable', 'string', 'max:80'],
            'texto' => ['nullable', 'string', 'max:300'],
            'pie' => ['nullable', 'string', 'max:120'],
            'form_titulo' => ['required', 'string', 'max:60'],
            'form_subtitulo' => ['nullable', 'string', 'max:140'],
            'mensaje' => ['nullable', 'string', 'max:240'],
            'imagen' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'logo' => self::LOGO,
        ], ['imagen.max' => 'La imagen del login no puede pesar más de 2 MB.', 'form_titulo.required' => 'Escribe el título del formulario.']
            + $this->mensajesLogo('logo', 'El logo del login'));

        $valores = [
            'login.titulo' => trim($d['titulo']),
            'login.resaltado' => trim((string) ($d['resaltado'] ?? '')),
            'login.texto' => trim((string) ($d['texto'] ?? '')),
            'login.pie' => trim((string) ($d['pie'] ?? '')),
            'login.form_titulo' => trim($d['form_titulo']),
            'login.form_subtitulo' => trim((string) ($d['form_subtitulo'] ?? '')),
            'login.mensaje' => trim((string) ($d['mensaje'] ?? '')),
        ];
        foreach (['imagen' => 'login.imagen', 'logo' => 'login.logo'] as $campo => $clave) {
            if (($ruta = $this->archivo($request, $campo, $clave)) !== null) {
                $valores[$clave] = $ruta;
            }
        }
        Plataforma::guardar($valores);

        return $this->volver('portada', 'Portada del login guardada.');
    }

    public function guardarApariencia(Request $request): RedirectResponse
    {
        $d = $request->validate([
            'nombre_mostrado' => ['nullable', 'string', 'max:40'],
            'logo' => self::LOGO,
            'favicon' => ['nullable', 'file', 'mimes:png,ico,webp', 'max:256'],
        ], [
            'favicon.max' => 'El favicon no puede pesar más de 256 KB.',
            'favicon.mimes' => 'El favicon debe ser PNG, ICO o WebP.',
        ] + $this->mensajesLogo('logo', 'El logo'));

        $valores = ['apariencia.nombre_mostrado' => trim((string) ($d['nombre_mostrado'] ?? ''))];
        foreach (['logo' => 'apariencia.logo', 'favicon' => 'apariencia.favicon'] as $campo => $clave) {
            if (($ruta = $this->archivo($request, $campo, $clave)) !== null) {
                $valores[$clave] = $ruta;
            }
        }
        Plataforma::guardar($valores);

        return $this->volver('apariencia', 'Apariencia guardada.');
    }

    /**
     * Sube o quita un archivo (campo "quitar_{campo}"). Devuelve la ruta nueva, '' si se quitó o null si no cambió.
     */
    private function archivo(Request $request, string $campo, string $clave): ?string
    {
        $anterior = (string) Plataforma::get($clave, '');

        if ($request->hasFile($campo)) {
            $ruta = $request->file($campo)->store('plataforma', 'public');
            if ($anterior !== '') {
                Storage::disk('public')->delete($anterior);
            }

            return $ruta;
        }
        if ($request->boolean('quitar_' . $campo) && $anterior !== '') {
            Storage::disk('public')->delete($anterior);

            return '';
        }

        return null;
    }

    private function mensajesLogo(string $campo, string $sujeto): array
    {
        return [
            "$campo.image" => "$sujeto debe ser una imagen.",
            "$campo.mimes" => "$sujeto debe ser PNG, JPG o WebP.",
            "$campo.max" => "$sujeto no puede pesar más de 1 MB.",
        ];
    }

    private function volver(string $tab, string $mensaje): RedirectResponse
    {
        return redirect()->route('superadmin.configuracion', ['tab' => $tab])->with('ok', $mensaje);
    }
}
