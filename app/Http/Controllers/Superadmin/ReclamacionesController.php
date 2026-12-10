<?php

namespace App\Http\Controllers\Superadmin;

use App\Http\Controllers\Controller;
use App\Models\LibroReclamacion;
use App\Models\LibroReclamacionGestion;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** Libro de Reclamaciones de la landing (nivel plataforma, sin tenant): lista, detalle y respuesta. Solo superadmin. */
class ReclamacionesController extends Controller
{
    public function index(Request $request)
    {
        $estado = array_key_exists((string) $request->query('estado'), LibroReclamacionGestion::ESTADOS) ? (string) $request->query('estado') : null;
        $tipo = array_key_exists((string) $request->query('tipo'), LibroReclamacion::TIPOS) ? (string) $request->query('tipo') : null;
        $q = trim((string) $request->query('q'));

        $reclamos = LibroReclamacion::query()->with('gestion')
            ->when($estado, fn ($w) => $w->conEstado($estado))
            ->when($tipo, fn ($w) => $w->where('tipo', $tipo))
            ->when($q !== '', fn ($w) => $w->where(fn ($b) => $b->where('numero', 'like', "%{$q}%")
                ->orWhere('nombre', 'like', "%{$q}%")
                ->orWhere('documento', 'like', "%{$q}%")
                ->orWhere('email', 'like', "%{$q}%")))
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return view('superadmin.reclamaciones.index', [
            'reclamos' => $reclamos,
            'filtros' => ['estado' => $estado, 'tipo' => $tipo, 'q' => $q],
            'resumen' => [
                'total' => LibroReclamacion::count(),
                'sin_responder' => LibroReclamacion::sinResponder()->count(),
                'vencidos' => LibroReclamacion::vencidos()->count(),
            ],
        ]);
    }

    public function mostrar(int $reclamo)
    {
        return view('superadmin.reclamaciones.mostrar', [
            'r' => LibroReclamacion::with('gestion.usuario')->findOrFail($reclamo),
        ]);
    }

    public function actualizar(Request $request, int $reclamo): RedirectResponse
    {
        $r = LibroReclamacion::findOrFail($reclamo);
        $d = $request->validate([
            'estado' => ['required', 'in:' . implode(',', array_keys(LibroReclamacionGestion::ESTADOS))],
            'respuesta' => ['nullable', 'string', 'max:5000', 'required_if:estado,respondido'],
        ], [
            'respuesta.required_if' => 'Escribe la respuesta enviada al consumidor para marcarlo como respondido.',
            'respuesta.max' => 'La respuesta no puede pasar de 5000 caracteres.',
        ]);

        $gestion = $r->gestion ?? new LibroReclamacionGestion(['libro_reclamacion_id' => $r->id]);
        $gestion->estado = $d['estado'];
        $gestion->respuesta = trim((string) ($d['respuesta'] ?? '')) ?: null;
        if ($d['estado'] === 'respondido') {
            // Se conserva la fecha de la primera respuesta si solo se corrige el texto
            $gestion->respondido_at = $gestion->respondido_at ?? now();
            $gestion->user_id = $request->user()->id;
        } else {
            $gestion->respondido_at = null;
        }
        $gestion->save();

        return redirect()->route('superadmin.reclamaciones.mostrar', $r->id)->with('ok', 'Reclamo ' . $r->numero . ' actualizado.');
    }
}
