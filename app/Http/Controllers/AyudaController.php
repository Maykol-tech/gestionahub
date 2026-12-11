<?php

namespace App\Http\Controllers;

use App\Support\AjustesNegocio;
use App\Support\ModulosPrototipo;
use App\Support\Plataforma;
use App\Support\Roles;
use Barryvdh\DomPDF\Facade\Pdf;
use Dompdf\Canvas;
use Dompdf\FontMetrics;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/** Centro de Autoayuda y Manual de Uso (/admin/ayuda). El contenido está en config/ayuda.php. */
class AyudaController extends DashboardController
{
    public function pagina(Request $request)
    {
        // Sidebar y campanita como en el resto del panel (incluye los módulos que el negocio ocultó)
        $this->compartirLayout();

        $esSuper = (bool) $request->user()?->hasRole('superadmin');
        $modulos = $this->modulos($request, $esSuper);
        $urls = array_column($modulos, 'url', 'clave');

        // Accesos rápidos: los 4 primeros cuyo módulo está disponible; primero los que el usuario puede abrir con su rol
        $destacadas = collect(config('ayuda.destacadas', []))
            ->filter(fn ($d) => array_key_exists($d['modulo'], $urls))
            ->sortBy(fn ($d) => $urls[$d['modulo']] === null ? 1 : 0)
            ->take(4)->values()->all();

        return view('admin.ayuda', [
            'perfiles' => config('ayuda.perfiles'),
            'categorias' => config('ayuda.categorias'),
            'articulos' => config('ayuda.articulos'),
            'perfil' => $this->perfilDe($request),
            'modulos' => $modulos,
            'destacadas' => $destacadas,
            'faq' => array_values(config('ayuda.faq', [])),
            'esSuper' => $esSuper,
        ]);
    }

    /**
     * Módulos del Centro de Autoayuda que existen en esta instalación: se quitan los ocultos
     * (ModulosPrototipo y los que el negocio ocultó en su menú), los que no tienen ruta y los de
     * la plataforma si no es superadmin.
     * 'url' queda en null cuando el usuario no puede abrir el módulo con su rol.
     */
    private function modulos(Request $request, bool $esSuper): array
    {
        $tenantId = $request->user()?->tenant_id;
        $ocultos = array_merge(
            ModulosPrototipo::ocultos(),
            $tenantId ? (array) AjustesNegocio::leer((int) $tenantId)['modulos_ocultos'] : [],
        );
        $norm = fn (string $t) => Str::lower(Str::ascii($t));

        return collect(config('ayuda.modulos', []))->map(function (array $m) use ($ocultos, $esSuper, $norm, $request) {
            $destino = $m['destino'];
            $plataforma = str_starts_with($destino, 'superadmin.');
            if (in_array($destino, $ocultos, true) || ($plataforma && ! $esSuper)) {
                return null;
            }
            if ($plataforma || str_starts_with($destino, 'admin.')) {
                if (! Route::has($destino)) {
                    return null;
                }
                $url = ($plataforma || Roles::puede($request->user(), substr($destino, 6))) ? route($destino) : null;
            } else {
                $url = Roles::puede($request->user(), $destino) ? route('admin.modulo', $destino) : null;
            }

            $m['url'] = $url;
            $m['pantallas'] = collect($m['pantallas'])->map(function (array $p) use ($norm) {
                $p['acciones'] = collect($p['acciones'])->map(fn ($a) => $a + [
                    'texto_busqueda' => $norm($a['titulo'] . ' ' . $a['texto']),
                ])->values()->all();
                $p['texto_busqueda'] = $norm($p['nombre'] . ' ' . $p['resumen']);

                return $p;
            })->values()->all();
            $m['texto_busqueda'] = $norm($m['nombre'] . ' ' . $m['descripcion']);

            return $m;
        })->filter()->values()->all();
    }

    /** Manual en PDF: todos los artículos o solo los de un perfil. */
    public function manual(Request $request)
    {
        $perfiles = config('ayuda.perfiles');
        $perfil = array_key_exists($request->query('perfil'), $perfiles) ? $request->query('perfil') : null;

        $articulos = collect(config('ayuda.articulos'))
            ->when($perfil, fn ($c) => $c->filter(fn ($a) => in_array($perfil, $a['perfiles'], true)))
            ->groupBy('categoria');

        $nombre = Plataforma::nombre();
        $pie = (string) Plataforma::get('plataforma.pie_pdf', '');

        // dompdf guarda aquí las métricas de Inter (resources/fonts/inter) la primera vez
        File::ensureDirectoryExists(storage_path('fonts'));

        $pdf = Pdf::loadView('admin.ayuda-pdf', [
            'perfil' => $perfil ? $perfiles[$perfil] : null,
            'perfiles' => $perfiles,
            'categorias' => config('ayuda.categorias'),
            'grupos' => $articulos,
            'nombre' => $nombre,
            'pie' => $pie,
            'logo' => $this->logoLocal(),
        ])->setPaper('a4')->setOption('isFontSubsettingEnabled', true);

        // Encabezado, pie y "Página X de Y" desde la página 2: la portada queda limpia
        $titulo = $nombre . ' · Manual de uso' . ($perfil ? ' · ' . $perfiles[$perfil] : '');
        $pdf->render();
        $pdf->getDomPDF()->getCanvas()->page_script(function (int $pagina, int $total, Canvas $canvas, FontMetrics $fm) use ($titulo, $pie, $nombre) {
            if ($pagina === 1) {
                return;
            }
            $fuente = $fm->getFont('Inter') ?? $fm->getFont('sans-serif');
            $gris = [0.58, 0.64, 0.72];
            $linea = [0.89, 0.91, 0.94];
            [$ancho, $alto] = [$canvas->get_width(), $canvas->get_height()];
            $canvas->text(52, 34, $titulo, $fuente, 8, $gris);
            $canvas->line(52, 48, $ancho - 52, 48, $linea, 0.6);
            $canvas->line(52, $alto - 46, $ancho - 52, $alto - 46, $linea, 0.6);
            $canvas->text(52, $alto - 38, $pie ?: $nombre, $fuente, 8, $gris);
            $numero = 'Página ' . $pagina . ' de ' . $total;
            $canvas->text($ancho - 52 - $fm->getTextWidth($numero, $fuente, 8), $alto - 38, $numero, $fuente, 8, $gris);
        });

        $archivo = 'manual-' . Str::slug(Plataforma::nombre()) . ($perfil ? '-' . $perfil : '') . '.pdf';

        return $pdf->download($archivo);
    }

    /**
     * Logo para la portada como ruta local para dompdf: el del negocio (Configuración general > Negocio)
     * o, si falta, el de Apariencia. Null si no hay ninguno o el archivo no existe.
     */
    private function logoLocal(): ?string
    {
        foreach (['plataforma.logo', 'apariencia.logo'] as $clave) {
            $ruta = (string) Plataforma::get($clave, '');
            if ($ruta !== '' && Storage::disk('public')->exists($ruta)) {
                return str_replace('\\', '/', Storage::disk('public')->path($ruta));
            }
        }

        return null;
    }

    /** Perfil con el que se abre la página: el rol del usuario (el superadmin ve lo del administrador). */
    private function perfilDe(Request $request): string
    {
        $pedido = $request->query('perfil');
        if ($pedido === 'todos' || array_key_exists($pedido, config('ayuda.perfiles'))) {
            return $pedido;
        }
        $rol = Roles::rol($request->user());

        return array_key_exists($rol, config('ayuda.perfiles')) ? $rol : 'admin';
    }
}
