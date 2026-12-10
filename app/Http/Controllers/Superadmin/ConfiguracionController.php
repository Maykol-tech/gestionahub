<?php

namespace App\Http\Controllers\Superadmin;

use App\Http\Controllers\Controller;
use App\Models\LandingLead;
use App\Models\LibroReclamacion;
use App\Models\Tenant;
use App\Services\Respaldos;
use App\Http\Controllers\SuperadminController;
use App\Support\AjustesNegocio;
use App\Support\AjustesSuscripcion;
use App\Support\CatalogoModulos;
use App\Support\ModulosPrototipo;
use App\Support\PlantillasRubro;
use App\Support\Plataforma;
use App\Support\Prueba;
use App\Support\Suscripciones;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/** Configuración General de la plataforma (solo superadmin). Los datos van a la tabla settings vía App\Support\Plataforma. */
class ConfiguracionController extends Controller
{
    public const PESTANAS = [
        'negocio' => 'Negocio',
        'portada' => 'Portada y Login',
        'apariencia' => 'Apariencia',
        'portal' => 'Portal público',
        'leads' => 'Leads',
        'planes' => 'Planes y Suscripciones',
        'modulos' => 'Módulos',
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
            'portal' => $tab === 'portal' ? $this->resumenPortal() : [],
            'leadsEtapas' => $tab === 'leads' ? $this->resumenLeads() : [],
            'planes' => $tab === 'planes' ? $this->resumenPlanes() : [],
            'mod' => $tab === 'modulos' ? $this->resumenModulos($request) : [],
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

    /** Portal público: registro de negocios, páginas legales y correo del Libro de Reclamaciones. */
    public function guardarPortal(Request $request): RedirectResponse
    {
        $d = $request->validate([
            'registro_abierto' => ['required', 'boolean'],
            'registro_mensaje' => ['nullable', 'string', 'max:300'],
            'privacidad' => ['nullable', 'string', 'max:20000'],
            'terminos' => ['nullable', 'string', 'max:20000'],
            'reclamos_correo' => ['nullable', 'email', 'max:150'],
        ], [
            'reclamos_correo.email' => 'El correo del Libro de Reclamaciones no es válido.',
            'registro_mensaje.max' => 'El mensaje de registro cerrado no puede pasar de 300 caracteres.',
        ]);

        Plataforma::guardar([
            'portal.registro_abierto' => (bool) $d['registro_abierto'],
            'portal.registro_mensaje' => trim((string) ($d['registro_mensaje'] ?? '')),
            'plataforma.privacidad' => trim((string) ($d['privacidad'] ?? '')),
            'portal.terminos' => trim((string) ($d['terminos'] ?? '')),
            'portal.reclamos_correo' => trim((string) ($d['reclamos_correo'] ?? '')),
        ]);

        return $this->volver('portal', 'Portal público guardado.');
    }

    /** Leads: etapas del embudo (renombrar, ordenar, agregar, quitar las propias) y aviso de lead nuevo por correo. */
    public function guardarLeads(Request $request): RedirectResponse
    {
        $d = $request->validate([
            'etapas' => ['required', 'array', 'min:2', 'max:12'],
            'etapas.*' => ['array'],
            'etapas.*.nombre' => ['required', 'string', 'max:40'],
            'etapas.*.clave' => ['nullable', 'string', 'max:15', 'regex:/^[a-z0-9_]{1,15}$/'],
            'aviso_activo' => ['nullable', 'boolean'],
            'aviso_correo' => ['nullable', 'email', 'max:150'],
        ], [
            'etapas.required' => 'Agrega al menos dos etapas.',
            'etapas.min' => 'El embudo necesita al menos dos etapas.',
            'etapas.max' => 'El embudo puede tener hasta 12 etapas.',
            'etapas.*.nombre.required' => 'Cada etapa necesita un nombre.',
            'etapas.*.nombre.max' => 'El nombre de una etapa no puede pasar de 40 caracteres.',
            'etapas.*.clave.regex' => 'Una etapa tiene un identificador no válido.',
            'etapas.*.clave.max' => 'Una etapa tiene un identificador no válido.',
            'aviso_correo.email' => 'El correo para los avisos de leads no es válido.',
        ]);

        $actuales = LandingLead::etapas();
        $errores = [];
        $nombres = [];
        $usadas = [];
        $lista = [];
        foreach (array_values($d['etapas']) as $e) {
            $nombre = trim((string) $e['nombre']);
            $clave = (string) ($e['clave'] ?? '');
            $llave = mb_strtolower($nombre);
            if ($nombre === '') {
                $errores[] = 'Cada etapa necesita un nombre.';
                continue;
            }
            if (isset($nombres[$llave])) {
                $errores[] = "Hay dos etapas llamadas «{$nombre}»: usa nombres distintos.";
                continue;
            }
            $nombres[$llave] = true;
            // Las claves existentes se conservan; las nuevas salen del nombre
            if ($clave === '' || ! array_key_exists($clave, $actuales) || isset($usadas[$clave])) {
                // Los estados antiguos (interesado, cerrado, descartado) quedan ocupados: se muestran en otra etapa
                $clave = $this->claveEtapa($nombre, array_merge(array_keys($actuales), array_keys($usadas), array_keys(LandingLead::EQUIVALENTES)));
            }
            $usadas[$clave] = true;
            $lista[] = ['clave' => $clave, 'nombre' => $nombre];
        }

        foreach (LandingLead::SISTEMA as $clave) {
            if (! isset($usadas[$clave])) {
                $errores[] = 'No se puede quitar la etapa ' . ($actuales[$clave] ?? LandingLead::NOMBRES_ESTADO[$clave]) . ': la usa el sistema.';
            }
        }
        foreach ($actuales as $clave => $nombre) {
            if (isset($usadas[$clave]) || in_array($clave, LandingLead::SISTEMA, true)) {
                continue;
            }
            $n = LandingLead::query()->where('estado', $clave)->count();
            if ($n > 0) {
                $errores[] = "La etapa «{$nombre}» tiene {$n} " . ($n === 1 ? 'lead' : 'leads') . ': muévelos a otra etapa antes de quitarla.';
            }
        }
        if ($errores) {
            throw ValidationException::withMessages(['etapas' => array_values(array_unique($errores))]);
        }

        Plataforma::guardar([
            'leads.etapas' => $lista,
            'leads.aviso_activo' => (bool) ($d['aviso_activo'] ?? false),
            'leads.aviso_correo' => trim((string) ($d['aviso_correo'] ?? '')),
        ]);

        return $this->volver('leads', 'Configuración de leads guardada.');
    }

    /** Planes y Suscripciones: días de prueba, avisos, gracia y meses cobrados en el plan anual. */
    public function guardarSuscripciones(Request $request): RedirectResponse
    {
        $d = $request->validate([
            'dias_prueba' => ['required', 'integer', 'between:1,90'],
            'avisos' => ['nullable', 'string', 'max:40', 'regex:/^\s*\d{1,2}(\s*,\s*\d{1,2})*\s*,?\s*$/'],
            'gracia' => ['required', 'integer', 'between:0,30'],
            'meses_anual' => ['required', 'numeric', 'between:1,12'],
        ], [
            'dias_prueba.required' => 'Escribe los días de prueba gratis.',
            'dias_prueba.integer' => 'Los días de prueba deben ser un número entero.',
            'dias_prueba.between' => 'Los días de prueba deben estar entre 1 y 90.',
            'avisos.regex' => 'Escribe los días de aviso como números separados por comas, por ejemplo: 7, 3, 1.',
            'avisos.max' => 'Escribe los días de aviso como números separados por comas, por ejemplo: 7, 3, 1.',
            'gracia.required' => 'Escribe los días de gracia.',
            'gracia.integer' => 'Los días de gracia deben ser un número entero.',
            'gracia.between' => 'Los días de gracia deben estar entre 0 y 30.',
            'meses_anual.required' => 'Escribe cuántos meses se cobran en el plan anual.',
            'meses_anual.numeric' => 'Los meses del plan anual deben ser un número.',
            'meses_anual.between' => 'Los meses del plan anual deben estar entre 1 y 12.',
        ]);

        $lista = AjustesSuscripcion::leerLista((string) ($d['avisos'] ?? '')) ?? [];
        $errores = [];
        if (collect($lista)->contains(fn ($x) => $x < 1 || $x > 60)) {
            $errores[] = 'Cada día de aviso debe estar entre 1 y 60.';
        }
        $avisos = AjustesSuscripcion::limpiarLista($lista);
        if (count(array_unique($lista)) > 5) {
            $errores[] = 'Puedes poner hasta 5 avisos.';
        }
        if ($errores) {
            throw ValidationException::withMessages(['avisos' => $errores]);
        }

        // Medio mes como mínimo de precisión: 10, 10.5, 11...
        $mesesAntes = AjustesSuscripcion::mesesAnual();
        $meses = round(((float) $d['meses_anual']) * 2) / 2;
        DB::transaction(function () use ($d, $avisos, $meses, $mesesAntes) {
            if (abs($meses - $mesesAntes) >= 0.001) {
                $this->recalcularPreciosAnuales($mesesAntes, $meses);
            }
            Plataforma::guardar([
                'suscripciones.dias_prueba' => (int) $d['dias_prueba'],
                'suscripciones.avisos' => $avisos,
                'suscripciones.gracia' => (int) $d['gracia'],
                'suscripciones.meses_anual' => $meses,
            ]);
        });
        Prueba::limpiarCache();

        return $this->volver('planes', 'Planes y suscripciones guardados.');
    }

    /**
     * Los planes con precio anual automático (mensual x meses de antes) pasan a mensual x meses nuevos.
     * Los que tienen un precio anual propio no se tocan.
     */
    private function recalcularPreciosAnuales(float $antes, float $nuevo): void
    {
        if (! Schema::hasTable('planes_saas') || ! Schema::hasColumn('planes_saas', 'precio_anual')) {
            return;
        }
        foreach (DB::table('planes_saas')->get(['id', 'precio_mensual', 'precio_anual']) as $p) {
            $mensual = (float) $p->precio_mensual;
            if (abs((float) $p->precio_anual - round($mensual * $antes, 2)) < 0.005) {
                DB::table('planes_saas')->where('id', $p->id)->update(['precio_anual' => round($mensual * $nuevo, 2)]);
            }
        }
    }

    /**
     * Módulos: qué módulos opcionales ve en el menú un negocio. Solo cambia "modulos_ocultos" de sus ajustes;
     * los módulos fuera del prototipo no tienen casilla y conservan el estado que ya tenían.
     */
    public function guardarModulos(Request $request): RedirectResponse
    {
        $d = $request->validate([
            'tenant_id' => ['required', 'integer', 'exists:tenants,id'],
            'visibles' => ['nullable', 'array'],
            'visibles.*' => PlantillasRubro::reglaModulos(),
        ], [
            'tenant_id.required' => 'Elige un negocio.',
            'tenant_id.integer' => 'El negocio elegido no existe.',
            'tenant_id.exists' => 'El negocio elegido no existe.',
            'visibles.*.in' => 'Uno de los módulos elegidos no existe.',
        ]);

        $tenant = Tenant::query()->findOrFail((int) $d['tenant_id']);
        // Las casillas de los módulos fuera del prototipo van deshabilitadas: se respeta lo que ya tenían
        $fuera = ModulosPrototipo::ocultos();
        $ocultosAntes = (array) (AjustesNegocio::leer($tenant->id)['modulos_ocultos'] ?? []);
        $visibles = array_diff($d['visibles'] ?? [], $fuera);
        foreach ($fuera as $clave) {
            if (! in_array($clave, $ocultosAntes, true)) {
                $visibles[] = $clave;
            }
        }
        $visibles = array_values(array_unique($visibles));

        AjustesNegocio::guardar($tenant->id, ['modulos_ocultos' => PlantillasRubro::ocultosSegun($visibles)]);
        AjustesNegocio::limpiarCache();

        return $this->volver('modulos', 'Módulos de ' . $tenant->nombre_negocio . ' guardados.', ['negocio' => $tenant->id]);
    }

    /** Catálogo de módulos y, si se eligió un negocio, sus módulos ocultos. */
    private function resumenModulos(Request $request): array
    {
        $conRubro = Schema::hasColumn('tenants', 'rubro');
        $negocios = Tenant::query()->orderBy('nombre_negocio')->get(array_merge(['id', 'nombre_negocio'], $conRubro ? ['rubro'] : []));
        $id = (int) $request->query('negocio', 0);
        $negocio = $id > 0 ? $negocios->firstWhere('id', $id) : null;

        return [
            'catalogo' => CatalogoModulos::todos(),
            'negocios' => $negocios->map(fn ($t) => [
                'id' => $t->id,
                'nombre' => $t->nombre_negocio,
                'rubro' => $conRubro && $t->rubro ? (PlantillasRubro::CATALOGO[$t->rubro]['nombre'] ?? $t->rubro) : '',
            ])->all(),
            'negocio' => $negocio ? ['id' => $negocio->id, 'nombre' => $negocio->nombre_negocio] : null,
            'ocultos' => $negocio ? (array) (AjustesNegocio::leer($negocio->id)['modulos_ocultos'] ?? []) : [],
        ];
    }

    /** Planes para la tabla de solo lectura de la pestaña Planes y Suscripciones. */
    private function resumenPlanes(): array
    {
        try {
            Suscripciones::asegurarPlanes();

            return DB::table('planes_saas')->orderBy('precio_mensual')->get()
                ->map(fn ($p) => SuperadminController::datosPlan($p))->values()->all();
        } catch (\Throwable) {
            return [];
        }
    }

    /** Clave para una etapa nueva: el nombre en minúsculas con "_", hasta 15 caracteres y sin repetir. */
    private function claveEtapa(string $nombre, array $ocupadas): string
    {
        $base = substr(trim(Str::slug($nombre, '_'), '_'), 0, 15) ?: 'etapa';
        // Una clave solo de números se volvería entero como llave de arreglo: se le antepone "e_"
        if (ctype_digit($base)) {
            $base = substr('e_' . $base, 0, 15);
        }
        $ocupadas = array_map('strval', $ocupadas);
        $clave = $base;
        for ($i = 2; in_array($clave, $ocupadas, true); $i++) {
            $sufijo = '_' . $i;
            $clave = rtrim(substr($base, 0, 15 - strlen($sufijo)), '_') . $sufijo;
        }

        return $clave;
    }

    /** Etapas para la pestaña Leads, con cuántos leads hay en cada una y si es del sistema. */
    private function resumenLeads(): array
    {
        $claves = LandingLead::claves();
        try {
            $porEtapa = LandingLead::query()->selectRaw('estado, COUNT(*) as n')->groupBy('estado')->pluck('n', 'estado')
                ->reduce(function ($acc, $n, $estado) use ($claves) {
                    $etapa = LandingLead::etapaDe((string) $estado, $claves);
                    $acc[$etapa] = ($acc[$etapa] ?? 0) + (int) $n;

                    return $acc;
                }, []);
        } catch (\Throwable) {
            $porEtapa = [];
        }

        return collect(LandingLead::etapas())->map(fn ($nombre, $clave) => [
            'clave' => $clave,
            'nombre' => $nombre,
            'sistema' => in_array($clave, LandingLead::SISTEMA, true),
            'leads' => $porEtapa[$clave] ?? 0,
        ])->values()->all();
    }

    /** Cifras del Libro de Reclamaciones para la pestaña Portal público. */
    private function resumenPortal(): array
    {
        try {
            return [
                'pendientes' => LibroReclamacion::query()->sinResponder()->count(),
                'vencidos' => LibroReclamacion::query()->vencidos()->count(),
            ];
        } catch (\Throwable) {
            return ['pendientes' => 0, 'vencidos' => 0];
        }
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

    private function volver(string $tab, string $mensaje, array $extra = []): RedirectResponse
    {
        return redirect()->route('superadmin.configuracion', ['tab' => $tab] + $extra)->with('ok', $mensaje);
    }
}
