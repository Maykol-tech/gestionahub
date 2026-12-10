<?php

namespace App\Http\Controllers;

use App\Models\BlogArticulo;
use App\Models\LandingContenido;
use App\Models\LandingLead;
use App\Models\LibroReclamacion;
use App\Support\BlogWordpress;
use App\Http\Middleware\CapturarUtm;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/** Landing publica de GestionaHub: planes, captura de leads y libro de reclamaciones. */
class LandingController extends Controller
{
    public function inicio()
    {
        \App\Support\Suscripciones::asegurarPlanes();
        $planes = DB::table('planes_saas')->where('activo', true)->orderBy('precio_mensual')
            ->get(['slug', 'nombre', 'precio_mensual', 'max_sucursales'])
            ->map(fn ($p) => [
                'slug' => $p->slug,
                'nombre' => $p->nombre,
                'mensual' => (float) $p->precio_mensual,
                // Precio anual = 10 meses (2 meses de descuento). Ajustar si el plan anual es otro.
                'anual' => round((float) $p->precio_mensual * 10, 2),
                'sucursales' => (int) $p->max_sucursales,
            ])->values();

        $contenido = LandingContenido::todo();

        return view('publico.landing', [
            'contenido' => $contenido,
            'planes' => $planes,
            'blog' => $this->entradasBlog($contenido),
            'superadmin' => $this->resumenSuperadmin(),
        ]);
    }

    /** Página de un artículo del blog (/blog/{slug}): primero los del editor del superadmin; si no hay ninguno, los de ejemplo. */
    public function articulo(string $slug)
    {
        $propio = BlogArticulo::visibles()->where('slug', $slug)->first();
        if ($propio) {
            $post = $propio->tarjeta();
        } else {
            abort_if(BlogArticulo::query()->exists(), 404);
            $post = collect(LandingContenido::blogEjemplo())->firstWhere('slug', $slug);
            abort_unless($post, 404);
        }

        return view('publico.articulo', [
            'post' => $post,
            'contenido' => LandingContenido::todo(),
            'relacionados' => $this->relacionados($slug),
        ]);
    }

    /** Política de privacidad (Ley 29733) escrita en Configuración general; si no hay texto, la página externa o 404. */
    public function privacidad()
    {
        $texto = trim((string) \App\Support\Plataforma::get('plataforma.privacidad', ''));
        if ($texto === '') {
            $externa = LandingContenido::todo()['empresa']['privacidad_url'] ?? '';
            abort_unless($externa, 404);

            return redirect()->away($externa);
        }

        return view('publico.privacidad', ['texto' => $texto, 'p' => \App\Support\Plataforma::get('plataforma')]);
    }

    /** Otros 3 artículos para "Sigue leyendo". */
    private function relacionados(string $slug): array
    {
        $propios = BlogArticulo::visibles()->where('slug', '!=', $slug)->latest('publicado_en')->take(3)->get();
        if ($propios->isNotEmpty() || BlogArticulo::query()->exists()) {
            return $propios->map->tarjeta()->all();
        }

        return collect(LandingContenido::blogEjemplo())->reject(fn ($p) => $p['slug'] === $slug)->take(3)->values()->all();
    }

    /**
     * Entradas del blog: si el superadmin configuró un blog WordPress y responde, sus artículos;
     * si no, los del editor del superadmin (tabla blog_articulos); si tampoco hay, los ejemplos.
     */
    private function entradasBlog(array $contenido): array
    {
        if (! ($contenido['secciones']['blog']['visible'] ?? true)) {
            return [];
        }

        if (trim((string) ($contenido['blog']['url'] ?? '')) !== '') {
            $entradas = BlogWordpress::entradas($contenido['blog']['url'], (int) ($contenido['blog']['cantidad'] ?? 3));
            if ($entradas) {
                return $entradas;
            }
        }

        $propios = BlogArticulo::visibles()->latest('publicado_en')->take(9)->get();

        return $propios->isNotEmpty() ? $propios->map->tarjeta()->all() : LandingContenido::blogEjemplo();
    }

    /** GEST-100: datos rápidos para la barra del superadmin cuando mira su landing. */
    private function resumenSuperadmin(): ?array
    {
        $u = auth()->user();
        if (! $u || ! $u->hasRole('superadmin') || request()->boolean('visitante')) {
            return null;
        }

        return [
            'leads_hoy' => LandingLead::whereDate('created_at', today())->count(),
            'leads_nuevos' => LandingLead::where('estado', 'nuevo')->count(),
            'pagos_pendientes' => DB::table('pagos_saas')->where('estado', 'pendiente')->whereNotNull('metodo')->where('metodo', '!=', 'tarjeta')->count(),
            'pruebas' => DB::table('tenants')->where('estado', 'trial')->count(),
        ];
    }

    public function contacto(Request $request): RedirectResponse
    {
        $datos = $request->validate([
            'nombre' => ['required', 'string', 'max:150'],
            'email' => ['nullable', 'email', 'max:150'],
            'telefono' => ['nullable', 'string', 'max:30'],
            'mensaje' => ['nullable', 'string', 'max:1000'],
            'utm_source' => ['nullable', 'string', 'max:100'],
            'utm_medium' => ['nullable', 'string', 'max:100'],
            'utm_campaign' => ['nullable', 'string', 'max:100'],
            'fuente' => ['nullable', 'in:' . implode(',', LandingLead::FUENTES)],
            'oferta' => ['nullable', 'string', 'max:40'],
            'empresa' => ['nullable', 'string', 'max:150'],
            'ancla' => ['nullable', 'in:contacto,partners'],
        ]);

        if (empty($datos['email']) && empty($datos['telefono'])) {
            return back()->withErrors(['email' => 'Déjanos un correo o un teléfono para contactarte.'])->withInput();
        }

        $mensaje = $datos['mensaje'] ?? null;
        if (! empty($datos['empresa'])) {
            $mensaje = 'Estudio/agencia: ' . $datos['empresa'] . ($mensaje ? ' — ' . $mensaje : '');
        }

        LandingLead::registrar([
            'nombre' => $datos['nombre'],
            'email' => $datos['email'] ?? null,
            'telefono' => $datos['telefono'] ?? null,
            'mensaje' => $mensaje,
            'fuente' => $datos['fuente'] ?? 'landing',
            'oferta' => $datos['oferta'] ?? null,
        ], (LandingContenido::todo()['analitica']['utm_activo'] ?? true) ? CapturarUtm::leer($request) : []);
        session()->flash('evento', 'lead_enviado');

        $ancla = $datos['ancla'] ?? 'contacto';

        return redirect()->to(url('/landing') . '#' . $ancla)->with('ok', '¡Gracias! Te contactaremos pronto.');
    }

    public function reclamacion(Request $request): RedirectResponse
    {
        $datos = $request->validate([
            'tipo' => ['required', 'in:' . implode(',', array_keys(LibroReclamacion::TIPOS))],
            'nombre' => ['required', 'string', 'max:150'],
            'documento_tipo' => ['required', 'in:' . implode(',', LibroReclamacion::DOCUMENTOS)],
            'documento' => ['required', 'string', 'max:20'],
            'email' => ['required', 'email', 'max:150'],
            'telefono' => ['nullable', 'string', 'max:30'],
            'pedido' => ['nullable', 'string', 'max:255'],
            'detalle' => ['required', 'string', 'max:2000'],
        ]);

        // Numero correlativo LR-000001, bloqueando la tabla para que dos envios no tomen el mismo numero
        $reclamo = DB::transaction(function () use ($datos, $request) {
            $ultimo = LibroReclamacion::query()->lockForUpdate()->max('id') ?? 0;

            return LibroReclamacion::create($datos + [
                'numero' => 'LR-' . str_pad((string) ($ultimo + 1), 6, '0', STR_PAD_LEFT),
                'ip' => $request->ip(),
            ]);
        });

        Log::info('Libro de reclamaciones: nuevo registro ' . $reclamo->numero);

        return redirect()->to(url('/landing') . '#reclamos')
            ->with('ok', "Tu hoja de reclamación fue registrada con el número {$reclamo->numero}. Te responderemos en un plazo máximo de 30 días.");
    }
}
