<?php

namespace App\Http\Controllers;

use App\Models\Tenant;
use App\Support\AjustesSuscripcion;
use App\Support\PlantillasRubro;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;

/** Panel del dueno de la plataforma: negocios, estados de suscripcion y planes. Solo rol superadmin. */
class SuperadminController extends Controller
{
    public const ESTADOS = ['activo' => 'Activo', 'suspendido' => 'Suspendido', 'cancelado' => 'Cancelado'];

    public function pagina()
    {
        \App\Support\Suscripciones::asegurarPlanes();
        $negocios = Tenant::query()
            ->leftJoin('planes_saas', 'planes_saas.id', '=', 'tenants.plan_id')
            ->orderByDesc('tenants.created_at')
            ->limit(500)
            ->get(['tenants.id', 'tenants.nombre_negocio', 'tenants.email', 'tenants.estado',
                'tenants.suscripcion_hasta', 'tenants.created_at', 'tenants.plan_id', 'planes_saas.nombre as plan_nombre']);

        $sucursales = \Illuminate\Support\Facades\Schema::hasTable('sucursales')
            ? DB::table('sucursales')->selectRaw('tenant_id, COUNT(*) as n')->groupBy('tenant_id')->pluck('n', 'tenant_id') : collect();

        $negocios = $negocios->map(fn ($t) => [
            'sucursales' => max(1, (int) ($sucursales[$t->id] ?? 0)),
            'id' => $t->id,
            'nombre' => $t->nombre_negocio,
            'email' => $t->email,
            'estado' => $t->estado,
            'plan_id' => $t->plan_id,
            'plan' => $t->plan_nombre ?? 'Sin plan',
            'vence' => $t->suscripcion_hasta ? \Carbon\Carbon::parse($t->suscripcion_hasta)->format('Y-m-d') : '',
            'vence_label' => $t->suscripcion_hasta ? \Carbon\Carbon::parse($t->suscripcion_hasta)->format('d/m/Y') : 'Sin fecha',
            'alta' => \Carbon\Carbon::parse($t->created_at)->format('d/m/Y'),
        ])->values();

        $planes = DB::table('planes_saas')->orderBy('precio_mensual')->get()->map(fn ($p) => self::datosPlan($p) + [
            'negocios' => Tenant::query()->where('plan_id', $p->id)->count(),
        ])->values();

        $ingresos = (float) Tenant::query()->where('tenants.estado', 'activo')
            ->join('planes_saas', 'planes_saas.id', '=', 'tenants.plan_id')
            ->sum('planes_saas.precio_mensual');

        return view('superadmin.panel', [
            'titulo' => 'Superadmin',
            'subtitulo' => 'Negocios, suscripciones y planes de la plataforma',
            'modulo' => 'superadmin',
            'negocios' => $negocios,
            'planes' => $planes,
            'estados' => self::ESTADOS,
            'stats' => [
                'total' => $negocios->count(),
                'activos' => $negocios->where('estado', 'activo')->count(),
                'suspendidos' => $negocios->where('estado', 'suspendido')->count(),
                'por_vencer' => $negocios->filter(fn ($n) => $n['vence'] !== '' && $n['vence'] >= now()->toDateString()
                    && $n['vence'] <= now()->addDays(7)->toDateString() && $n['estado'] === 'activo')->count(),
                'ingresos_mensuales' => $ingresos,
                'nuevos_mes' => Tenant::query()->where('created_at', '>=', now()->startOfMonth())->count(),
                'pedidos_hoy' => \Illuminate\Support\Facades\Schema::hasTable('pedidos') ? DB::table('pedidos')->whereDate('created_at', today())->count() : 0,
                'pagos_revision' => \Illuminate\Support\Facades\Schema::hasTable('pagos_saas') ? DB::table('pagos_saas')->where('estado', 'pendiente')->count() : 0,
                'pagos_revision_monto' => \Illuminate\Support\Facades\Schema::hasTable('pagos_saas') ? (float) DB::table('pagos_saas')->where('estado', 'pendiente')->sum('monto') : 0,
            ],
            // Distribución de negocios activos por plan (como el prototipo)
            'distribucion' => $planes->map(fn ($p) => [
                'nombre' => $p['nombre'],
                'precio' => $p['precio_mensual'],
                'negocios' => $n = Tenant::query()->where('plan_id', $p['id'])->where('estado', 'activo')->count(),
                'monto' => $n * $p['precio_mensual'],
            ])->values(),
        ]);
    }

    /**
     * Datos de un plan para el panel y Configuración > Planes y Suscripciones.
     * precio_anual_propio solo trae valor si el plan tiene un precio anual distinto del automático (mensual x meses cobrados).
     */
    public static function datosPlan(object $p): array
    {
        $mensual = (float) $p->precio_mensual;
        $guardado = (float) ($p->precio_anual ?? 0);
        $auto = AjustesSuscripcion::precioAnualDe($mensual);
        $modulos = json_decode((string) ($p->modulos_json ?? ''), true);
        $modulos = is_array($modulos) ? array_values(array_intersect($modulos, array_keys(PlantillasRubro::MODULOS_OPCIONALES))) : [];

        return [
            'id' => $p->id,
            'slug' => $p->slug,
            'nombre' => $p->nombre,
            'precio_mensual' => $mensual,
            'precio_anual' => $guardado > 0 ? $guardado : $auto,
            'precio_anual_propio' => $guardado > 0 && abs($guardado - $auto) >= 0.005 ? $guardado : null,
            'max_usuarios' => (int) ($p->max_usuarios ?? 0),
            'max_sucursales' => (int) $p->max_sucursales,
            'modulos' => $modulos,
            'activo' => (bool) $p->activo,
        ];
    }

    public function cambiarEstado(Request $request, int $id): JsonResponse
    {
        $datos = $request->validate(['estado' => ['required', Rule::in(array_keys(self::ESTADOS))]]);

        Tenant::query()->findOrFail($id)->update(['estado' => $datos['estado']]);

        return response()->json([
            'success' => true,
            'message' => 'Negocio marcado como ' . strtolower(self::ESTADOS[$datos['estado']]) . '.',
        ]);
    }

    public function extender(Request $request, int $id): JsonResponse
    {
        $datos = $request->validate([
            'dias' => ['required', 'integer', 'between:1,365'],
            'plan_id' => ['nullable', 'integer', 'exists:planes_saas,id'],
        ], ['dias.between' => 'Los días deben estar entre 1 y 365.']);

        $negocio = Tenant::query()->findOrFail($id);

        // Se suma desde lo que ya tenga pagado (suscripción o extensión anterior) o, si ya venció, desde hoy
        $pagado = \App\Support\Prueba::finPagado($negocio);
        $base = $pagado && $pagado->isFuture() ? $pagado : now();

        $cambios = ['suscripcion_hasta' => $base->copy()->addDays((int) $datos['dias']), 'estado' => 'activo'];

        if (! empty($datos['plan_id'])) {
            $cambios['plan_id'] = $datos['plan_id'];
        }

        $negocio->update($cambios);
        \App\Support\Prueba::limpiarCache();

        return response()->json([
            'success' => true,
            'message' => 'Suscripción extendida hasta ' . $cambios['suscripcion_hasta']->format('d/m/Y') . '.',
        ]);
    }

    public function guardarPlan(Request $request): JsonResponse
    {
        return $this->grabarPlan($request, null);
    }

    public function actualizarPlan(Request $request, int $id): JsonResponse
    {
        return $this->grabarPlan($request, $id);
    }

    private function grabarPlan(Request $request, ?int $id): JsonResponse
    {
        $datos = $request->validate([
            'nombre' => ['required', 'string', 'max:80'],
            'slug' => ['required', 'string', 'max:60', 'alpha_dash', Rule::unique('planes_saas', 'slug')->ignore($id)],
            'precio_mensual' => ['required', 'numeric', 'min:0', 'max:99999'],
            // tinyint en la base: hasta 127
            'max_sucursales' => ['required', 'integer', 'between:1,127'],
            // "sometimes": los clientes antiguos que no lo envían dejan el valor por defecto de la base
            'max_usuarios' => ['sometimes', 'required', 'integer', 'between:1,1000'],
            'precio_anual' => ['nullable', 'numeric', 'gt:0', 'max:999999'],
            'modulos' => ['sometimes', 'nullable', 'array'],
            'modulos.*' => ['string', Rule::in(array_keys(PlantillasRubro::MODULOS_OPCIONALES))],
            'activo' => ['sometimes', 'boolean'],
        ], [
            'required' => 'Este campo es obligatorio.',
            'max_sucursales.between' => 'Las sucursales deben estar entre 1 y 127.',
            'max_usuarios.between' => 'Los usuarios deben estar entre 1 y 1000.',
            'max_usuarios.integer' => 'Los usuarios deben ser un número entero.',
            'precio_anual.numeric' => 'El precio anual debe ser un número.',
            'precio_anual.max' => 'El precio anual es demasiado alto.',
            'precio_anual.gt' => 'El precio anual debe ser mayor que 0; déjalo vacío para calcularlo automáticamente.',
            'modulos.*.in' => 'Uno de los módulos elegidos no existe.',
            'slug.unique' => 'Ya existe un plan con ese identificador.',
            'slug.alpha_dash' => 'El identificador solo puede tener letras, números, guiones y guiones bajos.',
        ]);

        $datos['activo'] = (bool) ($datos['activo'] ?? true);
        // Precio anual: el escrito en el formulario; vacío = mensual x meses cobrados (Configuración > Planes y Suscripciones)
        $anual = $datos['precio_anual'] ?? null;
        unset($datos['precio_anual'], $datos['modulos']);
        if (Schema::hasColumn('planes_saas', 'precio_anual')) {
            $datos['precio_anual'] = $anual !== null && $anual !== ''
                ? round((float) $anual, 2)
                : AjustesSuscripcion::precioAnualDe((float) $datos['precio_mensual']);
        }
        if (isset($datos['max_usuarios']) && ! Schema::hasColumn('planes_saas', 'max_usuarios')) {
            unset($datos['max_usuarios']);
        }
        // Módulos del plan (informativo): ninguno marcado = null, que significa "todos"
        if ($request->exists('modulos') && Schema::hasColumn('planes_saas', 'modulos_json')) {
            $modulos = array_values(array_unique(array_filter((array) $request->input('modulos', []))));
            $datos['modulos_json'] = $modulos ? json_encode($modulos) : null;
        }
        // Algunas bases no tienen columnas de fecha en planes_saas
        if (Schema::hasColumn('planes_saas', 'updated_at')) {
            $datos['updated_at'] = now();
        }

        if ($id) {
            DB::table('planes_saas')->where('id', $id)->update($datos);
            $mensaje = 'Plan actualizado.';
        } else {
            if (Schema::hasColumn('planes_saas', 'created_at')) {
                $datos['created_at'] = now();
            }
            DB::table('planes_saas')->insert($datos);
            $mensaje = 'Plan creado.';
        }

        return response()->json(['success' => true, 'message' => $mensaje]);
    }
}
