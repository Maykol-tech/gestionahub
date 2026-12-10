<?php

namespace App\Http\Controllers;

use App\Models\BlogArticulo;
use App\Models\LandingContenido;
use App\Models\LandingLead;
use App\Services\SeoIaService;
use App\Support\Cms;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/** Editor de la landing SaaS y CRM de leads, solo para el superadmin. */
class LandingEditorController extends Controller
{
    /** Pestañas del editor (la que se abre se puede pedir con ?tab=). */
    public const PESTANAS = ['textos' => 'Textos y portada', 'secciones' => 'Secciones', 'faqs' => 'Preguntas', 'testimonios' => 'Testimonios',
        'logos' => 'Logos', 'blog' => 'Blog', 'seo' => 'SEO y analítica'];

    public function pagina(Request $request): Response
    {
        $c = LandingContenido::todo();
        $tab = (string) $request->query('tab');

        return response()->view('superadmin.landing_editor', [
            'c' => $c,
            // GEST-98: listas editables (si aún no hay filas en las tablas CMS, se parte de los textos actuales)
            'cms' => [
                'faqs' => Cms::lista('faqs', soloVisibles: false) ?: array_map(fn ($f) => $f + ['visible' => true], $c['faq']['items'] ?? []),
                'testimonios' => Cms::lista('testimonios', soloVisibles: false) ?: array_map(fn ($t) => $t + ['visible' => true, 'estrellas' => 5, 'foto_url' => ''], $c['testimonios']['items'] ?? []),
                'logos' => Cms::lista('logos', soloVisibles: false),
                'secciones' => collect(Cms::secciones())->map(fn ($s, $k) => $s + ['clave' => $k])->values(),
            ],
            'leadsNuevos' => LandingLead::where('estado', 'nuevo')->count(),
            'ok' => session('ok'),
            'pestanas' => self::PESTANAS,
            'tabInicial' => array_key_exists($tab, self::PESTANAS) ? $tab : 'textos',
            'blog' => $this->pestanaBlog($request, $c),
        ]);
    }

    /** Pestaña Blog: configuración de la sección (fila "blog" de landing_contenido) y lista de artículos. */
    private function pestanaBlog(Request $request, array $c): array
    {
        $estado = $request->query('estado');
        $estado = in_array($estado, array_keys(BlogArticulo::ESTADOS), true) ? $estado : null;

        return [
            'articulos' => BlogArticulo::query()
                ->when($estado, fn ($q) => $q->where('estado', $estado))
                ->orderByRaw('publicado_en IS NULL DESC')
                ->latest('publicado_en')->latest('id')
                ->paginate(20)->appends(array_filter(['tab' => 'blog', 'estado' => $estado])),
            'estado' => $estado,
            'totales' => BlogArticulo::query()->selectRaw('estado, count(*) as n')->groupBy('estado')->pluck('n', 'estado'),
            'seccion' => [
                'titulo' => (string) ($c['blog']['titulo'] ?? ''),
                'cantidad' => LandingContenido::cantidadBlog($c),
                // Un título puesto en la pestaña Secciones tiene prioridad en la landing
                'titulo_secciones' => (string) ($c['secciones']['blog']['titulo'] ?? ''),
            ],
        ];
    }

    public function guardar(Request $request): RedirectResponse
    {
        $datos = $request->validate([
            'hero_titulo' => ['required', 'string', 'max:160'],
            'hero_subtitulo' => ['required', 'string', 'max:400'],
            'hero_cta' => ['required', 'string', 'max:60'],
            'beneficio' => ['required', 'array', 'size:3'],
            'beneficio.*.titulo' => ['required', 'string', 'max:80'],
            'beneficio.*.texto' => ['required', 'string', 'max:250'],
            'pie_texto' => ['required', 'string', 'max:200'],
            'pie_email' => ['nullable', 'email', 'max:150'],
            'gtm_id' => ['nullable', 'regex:/^GTM-[A-Z0-9]{4,12}$/'],
            'utm_activo' => ['sometimes', 'boolean'],
            'popup_activo' => ['sometimes', 'boolean'],
            'popup_titulo' => ['nullable', 'string', 'max:120'],
            'popup_texto' => ['nullable', 'string', 'max:250'],
            'popup_segundos' => ['nullable', 'integer', 'min:5', 'max:120'],
            'popup_oferta' => ['nullable', 'string', 'max:40'],
            // GEST-101: cifras y datos reales de la empresa
            'cifras_mostrar' => ['sometimes', 'boolean'],
            'cifra' => ['sometimes', 'array', 'size:4'],
            'cifra.*.valor' => ['nullable', 'integer', 'min:0', 'max:999999'],
            'cifra.*.sufijo' => ['nullable', 'string', 'max:8'],
            'cifra.*.texto' => ['nullable', 'string', 'max:60'],
            'razon_social' => ['nullable', 'string', 'max:150'],
            'whatsapp' => ['nullable', 'regex:/^\+?[0-9 ]{9,16}$/'],
            'video_url' => ['nullable', 'url', 'max:255'],
            'terminos_url' => ['nullable', 'url', 'max:255'],
            'privacidad_url' => ['nullable', 'url', 'max:255'],
        ], [
            'whatsapp.regex' => 'Escribe el WhatsApp solo con números, por ejemplo 51987654321.',
        ]);

        LandingContenido::guardar('hero', [
            'titulo' => $datos['hero_titulo'],
            'subtitulo' => $datos['hero_subtitulo'],
            'cta' => $datos['hero_cta'],
        ]);
        LandingContenido::guardar('beneficios', ['items' => array_values($datos['beneficio'])]);
        LandingContenido::guardar('pie', ['texto' => $datos['pie_texto'], 'email' => $datos['pie_email'] ?? '']);
        LandingContenido::guardar('analitica', [
            'gtm_id' => $datos['gtm_id'] ?? '',
            'utm_activo' => (bool) ($datos['utm_activo'] ?? false),
        ]);
        LandingContenido::guardar('popup', [
            'activo' => (bool) ($datos['popup_activo'] ?? false),
            'titulo' => $datos['popup_titulo'] ?? '',
            'texto' => $datos['popup_texto'] ?? '',
            'segundos' => (int) ($datos['popup_segundos'] ?? 30),
            'oferta' => $datos['popup_oferta'] ?? 'POPUP50',
        ]);

        if (isset($datos['cifra'])) {
            LandingContenido::guardar('cifras', [
                'mostrar' => (bool) ($datos['cifras_mostrar'] ?? false),
                'items' => array_map(fn ($c) => [
                    'valor' => (int) ($c['valor'] ?? 0), 'sufijo' => (string) ($c['sufijo'] ?? ''), 'texto' => (string) ($c['texto'] ?? ''),
                ], array_values($datos['cifra'])),
            ]);
        }
        // Datos de la empresa: solo se cambian los campos que llegan en el formulario (el de SEO y analítica
        // no los envía y antes los borraba). El RUC se edita en Configuración general > Negocio; el guardado aquí se conserva.
        $empresa = (array) (LandingContenido::query()->where('seccion', 'empresa')->first()?->contenido ?? []);
        foreach (['razon_social', 'whatsapp', 'video_url', 'terminos_url', 'privacidad_url'] as $campo) {
            if ($request->exists($campo)) {
                $valor = (string) ($datos[$campo] ?? '');
                // Solo digitos, listo para wa.me
                $empresa[$campo] = $campo === 'whatsapp' ? preg_replace('/\D/', '', $valor) : $valor;
            }
        }
        LandingContenido::guardar('empresa', $empresa);

        return back()->with('ok', 'Landing actualizada.');
    }

    /** Genera el SEO de la landing con IA (o con el texto del hero si no hay clave) y lo guarda. */
    public function seo(SeoIaService $seo): RedirectResponse
    {
        $hero = LandingContenido::todo()['hero'];
        $resultado = $seo->generar($hero);

        LandingContenido::guardar('seo', $resultado);

        $mensaje = $resultado['origen'] === 'openai'
            ? 'SEO generado con IA.'
            : 'SEO generado a partir del titular (sin clave de OpenAI o sin respuesta).';

        return back()->with('ok', $mensaje);
    }

    /** GEST-98: guarda una lista del CMS (preguntas, testimonios, logos) o el orden de secciones. */
    public function guardarCms(Request $request): JsonResponse
    {
        $tipo = $request->validate(['tipo' => ['required', 'in:faqs,testimonios,logos,secciones']])['tipo'];

        $reglas = [
            'faqs' => ['items.*.pregunta' => ['required', 'string', 'max:255'], 'items.*.respuesta' => ['required', 'string', 'max:2000']],
            'testimonios' => ['items.*.nombre' => ['required', 'string', 'max:120'], 'items.*.negocio' => ['nullable', 'string', 'max:160'],
                'items.*.texto' => ['required', 'string', 'max:600'], 'items.*.foto_url' => ['nullable', 'url', 'max:255'], 'items.*.estrellas' => ['nullable', 'integer', 'min:1', 'max:5']],
            'logos' => ['items.*.nombre' => ['required', 'string', 'max:120'], 'items.*.imagen_url' => ['nullable', 'url', 'max:255'], 'items.*.enlace' => ['nullable', 'url', 'max:255']],
            'secciones' => ['items.*.clave' => ['required', 'in:' . implode(',', array_keys(Cms::SECCIONES_SAAS))],
                'items.*.titulo' => ['nullable', 'string', 'max:160'], 'items.*.subtitulo' => ['nullable', 'string', 'max:255']],
        ][$tipo];
        $d = $request->validate(['items' => ['present', 'array', 'max:40'], 'items.*.visible' => ['sometimes', 'boolean']] + $reglas, [], [
            'items.*.pregunta' => 'pregunta', 'items.*.respuesta' => 'respuesta', 'items.*.nombre' => 'nombre', 'items.*.texto' => 'texto',
            'items.*.foto_url' => 'foto', 'items.*.imagen_url' => 'imagen', 'items.*.enlace' => 'enlace',
        ]);

        if ($tipo === 'secciones') {
            Cms::guardarSecciones(collect($d['items'])->keyBy('clave')->all());
        } else {
            Cms::reemplazar($tipo, $d['items']);
        }

        return response()->json(['ok' => true, 'message' => 'Guardado. Ya se ve en la landing.']);
    }

    public function estadoLead(Request $request, LandingLead $lead): RedirectResponse
    {
        $datos = $request->validate(['estado' => ['required', 'string', \Illuminate\Validation\Rule::in(LandingLead::claves())]]);

        $lead->update(['estado' => $datos['estado']]);

        return back()->with('ok', 'Estado del lead actualizado.');
    }
}
