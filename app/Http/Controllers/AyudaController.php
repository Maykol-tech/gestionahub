<?php

namespace App\Http\Controllers;

use App\Support\Plataforma;
use App\Support\Roles;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/** Centro de Autoayuda y Manual de Uso (/admin/ayuda). El contenido está en config/ayuda.php. */
class AyudaController extends Controller
{
    public function pagina(Request $request)
    {
        return view('admin.ayuda', [
            'perfiles' => config('ayuda.perfiles'),
            'categorias' => config('ayuda.categorias'),
            'articulos' => config('ayuda.articulos'),
            'perfil' => $this->perfilDe($request),
        ]);
    }

    /** Manual en PDF: todos los artículos o solo los de un perfil. */
    public function manual(Request $request)
    {
        $perfiles = config('ayuda.perfiles');
        $perfil = array_key_exists($request->query('perfil'), $perfiles) ? $request->query('perfil') : null;

        $articulos = collect(config('ayuda.articulos'))
            ->when($perfil, fn ($c) => $c->filter(fn ($a) => in_array($perfil, $a['perfiles'], true)))
            ->groupBy('categoria');

        $pdf = Pdf::loadView('admin.ayuda-pdf', [
            'perfil' => $perfil ? $perfiles[$perfil] : null,
            'perfiles' => $perfiles,
            'categorias' => config('ayuda.categorias'),
            'grupos' => $articulos,
            'nombre' => Plataforma::nombre(),
            'pie' => (string) Plataforma::get('plataforma.pie_pdf', ''),
        ])->setPaper('a4')->setOption('isFontSubsettingEnabled', true);

        $archivo = 'manual-' . Str::slug(Plataforma::nombre()) . ($perfil ? '-' . $perfil : '') . '.pdf';

        return $pdf->download($archivo);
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
