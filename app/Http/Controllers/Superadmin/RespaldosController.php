<?php

namespace App\Http\Controllers\Superadmin;

use App\Http\Controllers\Controller;
use App\Models\LandingLead;
use App\Services\ExportadorExcel;
use App\Services\Respaldos;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Respaldos y Mantenimiento (solo superadmin: la base contiene a todos los negocios).
 * Restaurar exige escribir RESTAURAR y crea antes un respaldo automático.
 */
class RespaldosController extends Controller
{
    public const EXPORTACIONES = [
        'negocios' => 'Negocios',
        'suscripciones' => 'Suscripciones y pagos',
        'leads' => 'Leads de la landing',
        'ventas' => 'Ventas',
    ];

    private const MAX_FILAS = 20000;

    public function __construct(private Respaldos $respaldos) {}

    public function crear(Request $request): RedirectResponse
    {
        $tipo = $request->input('tipo') === 'completo' ? 'completo' : 'bd';
        @set_time_limit(300);

        try {
            $nombre = $this->respaldos->crear($tipo);
        } catch (\Throwable $e) {
            Log::error('Respaldo fallido', ['error' => $e->getMessage()]);

            return $this->volver()->withErrors(['respaldo' => 'No se pudo crear el respaldo: ' . $e->getMessage()]);
        }
        Log::info('Respaldo creado', ['usuario' => $request->user()->id, 'archivo' => $nombre]);

        return $this->volver()->with('ok', ($tipo === 'completo' ? 'Copia completa creada: ' : 'Respaldo creado: ') . $nombre);
    }

    public function restaurar(Request $request): RedirectResponse
    {
        $datos = $request->validate([
            'nombre' => ['required', 'string', 'max:120'],
            'confirmacion' => ['required', 'string'],
        ]);
        if ($datos['confirmacion'] !== 'RESTAURAR') {
            return $this->volver()->withErrors(['confirmacion' => 'Para restaurar escribe RESTAURAR en mayúsculas.']);
        }
        @set_time_limit(600);

        try {
            $previo = $this->respaldos->restaurar($datos['nombre']);
        } catch (\Throwable $e) {
            Log::error('Restauración fallida', ['archivo' => $datos['nombre'], 'error' => $e->getMessage()]);

            return $this->volver()->withErrors(['respaldo' => $e->getMessage() . ' Si algo quedó a medias, restaura el respaldo automático más reciente.']);
        }
        Log::warning('Base restaurada', ['usuario' => $request->user()?->id, 'archivo' => $datos['nombre'], 'previo' => $previo]);

        return $this->volver()->with('ok', "Restaurado desde {$datos['nombre']}. Antes guardamos el estado anterior en {$previo}.");
    }

    public function descargar(string $nombre): BinaryFileResponse
    {
        try {
            $ruta = $this->respaldos->rutaExistente($nombre);
        } catch (\Throwable) {
            abort(404);
        }

        return response()->download($ruta, $nombre);
    }

    public function eliminar(string $nombre): RedirectResponse
    {
        try {
            $this->respaldos->eliminar($nombre);
        } catch (\Throwable) {
            abort(404);
        }

        return $this->volver()->with('ok', "Respaldo {$nombre} eliminado.");
    }

    public function limpiarCache(): RedirectResponse
    {
        $this->respaldos->limpiarCache();

        return $this->volver()->with('ok', 'Caché limpia: vistas y datos guardados de la plataforma.');
    }

    public function exportar(string $tipo, ExportadorExcel $excel): BinaryFileResponse
    {
        abort_unless(array_key_exists($tipo, self::EXPORTACIONES), 404);
        [$columnas, $filas, $totales] = $this->{'datos' . ucfirst($tipo)}();

        return $excel->descargar(self::EXPORTACIONES[$tipo], $columnas, $filas, $totales);
    }

    // ---------------------------------------------------------------- exportaciones

    private function datosNegocios(): array
    {
        $usuarios = DB::table('users')->whereNotNull('tenant_id')->selectRaw('tenant_id, count(*) as n')->groupBy('tenant_id')->pluck('n', 'tenant_id');
        $filas = DB::table('tenants as t')
            ->leftJoin('planes_saas as p', 'p.id', '=', 't.plan_id')
            ->orderBy('t.id')->limit(self::MAX_FILAS)
            ->get(['t.id', 't.nombre_negocio', 't.ruc', 't.email', 't.telefono', 'p.nombre as plan', 't.estado', 't.trial_ends_at', 't.created_at'])
            ->map(fn ($n) => [$n->id, $n->nombre_negocio, $n->ruc, $n->email, $n->telefono, $n->plan ?? 'Sin plan', $n->estado,
                $this->fecha($n->trial_ends_at), $this->fecha($n->created_at), (int) ($usuarios[$n->id] ?? 0)])
            ->all();

        return [[
            ['titulo' => 'ID', 'tipo' => 'numero'], ['titulo' => 'Negocio'], ['titulo' => 'RUC'], ['titulo' => 'Correo'], ['titulo' => 'Teléfono'],
            ['titulo' => 'Plan'], ['titulo' => 'Estado'], ['titulo' => 'Prueba hasta'], ['titulo' => 'Registrado'], ['titulo' => 'Usuarios', 'tipo' => 'numero'],
        ], $filas, false];
    }

    private function datosSuscripciones(): array
    {
        $filas = [];
        if (Schema::hasTable('pagos_saas')) {
            $filas = DB::table('pagos_saas as g')
                ->leftJoin('tenants as t', 't.id', '=', 'g.tenant_id')
                ->orderByDesc('g.id')->limit(self::MAX_FILAS)
                ->get(['g.id', 'g.created_at', 'g.fecha_pago', 't.nombre_negocio', 'g.monto', 'g.pasarela', 'g.estado'])
                ->map(fn ($g) => [$g->id, $this->fecha($g->created_at), $this->fecha($g->fecha_pago), $g->nombre_negocio ?? '—', (float) $g->monto, $g->pasarela, $g->estado])
                ->all();
        }

        return [[
            ['titulo' => 'ID', 'tipo' => 'numero'], ['titulo' => 'Reportado'], ['titulo' => 'Fecha de pago'], ['titulo' => 'Negocio'],
            ['titulo' => 'Monto', 'tipo' => 'moneda'], ['titulo' => 'Medio'], ['titulo' => 'Estado'],
        ], $filas, true];
    }

    private function datosLeads(): array
    {
        $etapas = LandingLead::etapas();
        $claves = array_keys($etapas);
        $filas = LandingLead::query()->latest()->limit(self::MAX_FILAS)->get()
            ->map(fn ($l) => [$this->fecha($l->created_at), $l->nombre, $l->email, $l->telefono, $etapas[LandingLead::etapaDe($l->estado, $claves)] ?? $l->estado, $l->fuente, $l->oferta, $l->mensaje])
            ->all();

        return [[
            ['titulo' => 'Fecha'], ['titulo' => 'Nombre'], ['titulo' => 'Correo'], ['titulo' => 'Teléfono'],
            ['titulo' => 'Etapa'], ['titulo' => 'Origen'], ['titulo' => 'Oferta'], ['titulo' => 'Mensaje'],
        ], $filas, false];
    }

    /** Pedidos y ventas del POS de todos los negocios (sin TenantScope: consulta directa). */
    private function datosVentas(): array
    {
        $negocios = DB::table('tenants')->pluck('nombre_negocio', 'id');
        $pedidos = DB::table('pedidos')->orderByDesc('id')->limit(self::MAX_FILAS)
            ->get(['created_at', 'tenant_id', 'numero', 'canal', 'metodo_pago', 'estado', 'total'])
            ->map(fn ($p) => [$this->fecha($p->created_at), $negocios[$p->tenant_id] ?? '—', 'Pedido', $p->numero, $p->canal, $p->metodo_pago, $p->estado, (float) $p->total]);

        $pos = collect();
        if (Schema::hasTable('ventas_pos')) {
            $pos = DB::table('ventas_pos')->orderByDesc('id')->limit(self::MAX_FILAS)
                ->get(['created_at', 'tenant_id', 'numero', 'metodo_pago', 'total'])
                ->map(fn ($v) => [$this->fecha($v->created_at), $negocios[$v->tenant_id] ?? '—', 'Punto de venta', $v->numero, 'pos', $v->metodo_pago, 'pagado', (float) $v->total]);
        }

        $filas = $pedidos->concat($pos)->sortByDesc(fn ($f) => $f[0])->take(self::MAX_FILAS)->values()->all();

        return [[
            ['titulo' => 'Fecha'], ['titulo' => 'Negocio'], ['titulo' => 'Origen'], ['titulo' => 'Número'], ['titulo' => 'Canal'],
            ['titulo' => 'Método de pago'], ['titulo' => 'Estado'], ['titulo' => 'Total', 'tipo' => 'moneda'],
        ], $filas, true];
    }

    private function fecha(mixed $valor): string
    {
        return $valor ? \Illuminate\Support\Carbon::parse($valor)->timezone(config('app.timezone'))->format('Y-m-d H:i') : '';
    }

    private function volver(): RedirectResponse
    {
        return redirect()->route('superadmin.configuracion', ['tab' => 'respaldos']);
    }
}
