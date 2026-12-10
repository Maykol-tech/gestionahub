<?php

namespace App\Http\Controllers;

use App\Models\BlogArticulo;
use App\Models\LandingContenido;
use App\Models\LandingLead;
use App\Models\LibroReclamacion;
use App\Http\Middleware\CapturarUtm;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use App\Support\Plataforma;

/** Landing publica de GestionaHub: planes, captura de leads y libro de reclamaciones. */
class LandingController extends Controller
{
    public function inicio()
    {
        \App\Support\Suscripciones::asegurarPlanes();
        $planes = DB::table('planes_saas')->where('activo', true)->orderBy('precio_mensual')
            ->get(['slug', 'nombre', 'precio_mensual', 'precio_anual', 'max_sucursales'])
            ->map(fn ($p) => [
                'slug' => $p->slug,
                'nombre' => $p->nombre,
                'mensual' => (float) $p->precio_mensual,
                // Precio anual propio del plan; si no tiene, mensual x meses cobrados (Configuración > Planes y Suscripciones)
                'anual' => (float) $p->precio_anual > 0 ? (float) $p->precio_anual : \App\Support\AjustesSuscripcion::precioAnualDe((float) $p->precio_mensual),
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

    /** Términos y condiciones escritos en Configuración > Portal público; si no hay texto, la página externa o 404. */
    public function terminos()
    {
        $texto = trim((string) \App\Support\Plataforma::get('portal.terminos', ''));
        if ($texto === '') {
            $externa = LandingContenido::todo()['empresa']['terminos_url'] ?? '';
            abort_unless($externa, 404);

            return redirect()->away($externa);
        }

        return view('publico.privacidad', [
            'texto' => $texto,
            'p' => \App\Support\Plataforma::get('plataforma'),
            'titulo' => 'Términos y condiciones',
            'legal' => false,
        ]);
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
     * Entradas del blog: los artículos publicados del módulo Blog (tabla blog_articulos);
     * si todavía no hay ninguno, los de ejemplo. Muestra tantas como diga la configuración de la sección.
     */
    private function entradasBlog(array $contenido): array
    {
        if (! ($contenido['secciones']['blog']['visible'] ?? true)) {
            return [];
        }

        $cantidad = LandingContenido::cantidadBlog($contenido);
        $propios = BlogArticulo::visibles()->latest('publicado_en')->take($cantidad)->get();

        return $propios->isNotEmpty()
            ? $propios->map->tarjeta()->all()
            : array_slice(LandingContenido::blogEjemplo(), 0, $cantidad);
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
        $this->avisarReclamo($reclamo);

        return redirect()->to(url('/landing') . '#reclamos')
            ->with('ok', "Tu hoja de reclamación fue registrada con el número {$reclamo->numero}. Te responderemos en un plazo máximo de 30 días.");
    }

    /** Aviso por correo del nuevo reclamo (correo del Portal público o, si falta, el de la plataforma). Nunca rompe el registro. */
    private function avisarReclamo(LibroReclamacion $reclamo): void
    {
        $correo = trim((string) Plataforma::get('portal.reclamos_correo', '')) ?: trim((string) Plataforma::get('plataforma.correo', ''));
        if ($correo === '') {
            return;
        }

        $texto = implode("\n", [
            'Se registró una nueva hoja en el Libro de Reclamaciones.',
            '',
            'Número: ' . $reclamo->numero,
            'Tipo: ' . (LibroReclamacion::TIPOS[$reclamo->tipo] ?? $reclamo->tipo),
            'Fecha: ' . $reclamo->created_at->timezone(config('app.timezone'))->format('d/m/Y H:i'),
            'Consumidor: ' . $reclamo->nombre,
            'Documento: ' . $reclamo->documento_tipo . ' ' . $reclamo->documento,
            'Correo: ' . $reclamo->email,
            'Teléfono: ' . ($reclamo->telefono ?: '-'),
            'Pedido o servicio: ' . ($reclamo->pedido ?: '-'),
            '',
            'Detalle:',
            $reclamo->detalle,
            '',
            'Plazo para responder: hasta el ' . $reclamo->plazo()->format('d/m/Y') . ' (' . LibroReclamacion::PLAZO_DIAS . ' días calendario).',
            'Revísalo en: ' . route('superadmin.reclamaciones.mostrar', $reclamo->id),
        ]);

        try {
            Mail::raw($texto, fn ($m) => $m->to($correo)->subject("Nuevo reclamo {$reclamo->numero} en el Libro de Reclamaciones"));
        } catch (\Throwable $e) {
            Log::warning('Aviso de reclamo no enviado', ['reclamo' => $reclamo->numero, 'error' => $e->getMessage()]);
        }
    }
}
