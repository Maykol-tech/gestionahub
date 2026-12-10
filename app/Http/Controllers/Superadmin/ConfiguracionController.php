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
        'plataforma' => 'Plataforma',
        'portada' => 'Portada y Login',
        'apariencia' => 'Apariencia',
        'respaldos' => 'Respaldos y Mantenimiento',
    ];

    public function pagina(Request $request, Respaldos $respaldos)
    {
        $tab = array_key_exists($request->query('tab'), self::PESTANAS) ? $request->query('tab') : 'plataforma';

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
            'pie_texto' => ['nullable', 'string', 'max:120'],
            'pie_url' => ['nullable', 'url', 'max:255'],
            'pie_pdf' => ['nullable', 'string', 'max:200'],
            'privacidad' => ['nullable', 'string', 'max:20000'],
        ], [
            'ruc.digits' => 'El RUC debe tener 11 dígitos.',
            'telefono.regex' => 'El teléfono solo puede tener números, espacios y los signos + ( ) -.',
        ]);

        Plataforma::guardar(collect($d)->mapWithKeys(fn ($v, $k) => ["plataforma.$k" => trim((string) $v)])->all());

        return $this->volver('plataforma', 'Datos de la plataforma guardados.');
    }

    public function guardarPortada(Request $request): RedirectResponse
    {
        $d = $request->validate([
            'titulo' => ['required', 'string', 'max:80'],
            'resaltado' => ['nullable', 'string', 'max:80'],
            'texto' => ['nullable', 'string', 'max:300'],
            'pie' => ['nullable', 'string', 'max:120'],
            'imagen' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ], ['imagen.max' => 'La imagen del login no puede pesar más de 2 MB.']);

        $valores = [
            'login.titulo' => trim($d['titulo']),
            'login.resaltado' => trim((string) ($d['resaltado'] ?? '')),
            'login.texto' => trim((string) ($d['texto'] ?? '')),
            'login.pie' => trim((string) ($d['pie'] ?? '')),
        ];
        if (($ruta = $this->archivo($request, 'imagen', 'login.imagen')) !== null) {
            $valores['login.imagen'] = $ruta;
        }
        Plataforma::guardar($valores);

        return $this->volver('portada', 'Portada del login guardada.');
    }

    public function guardarApariencia(Request $request): RedirectResponse
    {
        $request->validate([
            'logo' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:1024'],
            'favicon' => ['nullable', 'file', 'mimes:png,ico,webp', 'max:256'],
        ], [
            'logo.max' => 'El logo no puede pesar más de 1 MB.',
            'logo.mimes' => 'El logo debe ser PNG, JPG o WebP.',
            'favicon.max' => 'El favicon no puede pesar más de 256 KB.',
        ]);

        $valores = [];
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

    private function volver(string $tab, string $mensaje): RedirectResponse
    {
        return redirect()->route('superadmin.configuracion', ['tab' => $tab])->with('ok', $mensaje);
    }
}
