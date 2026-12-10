<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\Plataforma;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;

/** Registro publico de un negocio con prueba gratis de 14 dias (GEST-91). */
class RegistroController extends Controller
{
    public const DIAS_PRUEBA = 14;

    /** Texto por defecto cuando el superadmin cierra el registro (Configuración > Portal público). */
    public const MENSAJE_CERRADO = 'Por ahora no estamos abriendo cuentas nuevas. Escríbenos y te avisamos cuando abramos.';

    public function mostrar(Request $request): Response
    {
        $abierto = Plataforma::registroAbierto();
        $superadmin = (bool) $request->user()?->hasRole('superadmin');

        return response()->view('publico.registro', [
            'planes' => $this->planes(),
            'plan' => $request->query('plan'),
            // Cerrado: el visitante ve un aviso; el superadmin sigue viendo el formulario como vista previa
            'cerrado' => ! $abierto && ! $superadmin,
            'avisoCerrado' => ! $abierto && $superadmin,
            'mensajeCerrado' => trim((string) Plataforma::get('portal.registro_mensaje', '')) ?: self::MENSAJE_CERRADO,
        ]);
    }

    public function registrar(Request $request): RedirectResponse
    {
        if (! Plataforma::registroAbierto()) {
            return redirect()->route('registro')->withErrors(['registro' => 'El registro de nuevas cuentas está cerrado.']);
        }

        $datos = $request->validate([
            'nombre_negocio' => ['required', 'string', 'max:120'],
            'nombre' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'plan' => ['required', 'string', 'exists:planes_saas,slug'],
            'terminos' => ['accepted'],
            'rubro' => ['required', 'in:' . implode(',', \App\Support\PlantillasRubro::claves())],
        ]);

        $plan = DB::table('planes_saas')->where('slug', $datos['plan'])->where('activo', true)->first();
        if (! $plan) {
            return back()->withErrors(['plan' => 'Ese plan ya no está disponible.'])->withInput();
        }

        $usuario = DB::transaction(function () use ($datos, $plan) {
            $ahora = now();

            $tenantDatos = [
                'nombre_negocio' => $datos['nombre_negocio'],
                'email' => $datos['email'],
                // GEST-91: prueba gratis con fecha de fin; al vencer el panel queda en solo lectura
                'estado' => 'trial',
                'trial_ends_at' => $ahora->copy()->addDays(\App\Support\AjustesSuscripcion::diasPrueba()),
                'rubro' => $datos['rubro'],
                'plan_id' => $plan->id,
                'suscripcion_hasta' => $ahora->copy()->addDays(\App\Support\AjustesSuscripcion::diasPrueba())->toDateString(),
                'created_at' => $ahora,
                'updated_at' => $ahora,
            ];

            if (Schema::hasColumn('tenants', 'slug')) {
                $tenantDatos['slug'] = $this->slugUnico($datos['nombre_negocio']);
            }

            $tenantId = DB::table('tenants')->insertGetId($tenantDatos);

            // forceFill evita depender de $fillable del modelo User
            $usuario = new User();
            $usuario->forceFill([
                'tenant_id' => $tenantId,
                'name' => $datos['nombre'],
                'email' => $datos['email'],
                'password' => Hash::make($datos['password']),
                'email_verified_at' => $ahora,
            ])->save();

            $usuario->assignRole(Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']));

            return $usuario;
        });

        Auth::login($usuario);
        $request->session()->regenerate();

        self::registrarLead($usuario, $datos['nombre_negocio'], 'registro', \App\Http\Middleware\CapturarUtm::leer($request));
        session()->flash('evento', 'registro_completo');
        session()->flash('evento_datos', ['plan' => $datos['plan']]);

        // GEST-82: el asistente de bienvenida prepara el panel según el rubro
        return redirect()->route('admin.bienvenida')
            ->with('ok', 'Tu prueba gratis de ' . \App\Support\AjustesSuscripcion::diasPrueba() . ' días empezó. Configura tu negocio para comenzar.');
    }

    /** GEST-90/99: cada registro entra al CRM de la plataforma como lead en etapa "Demo", con sus UTM. */
    public static function registrarLead(User $usuario, string $negocio, string $fuente, array $utm = []): void
    {
        try {
            $lead = \App\Models\LandingLead::registrar([
                'nombre' => $usuario->name, 'email' => $usuario->email, 'fuente' => $fuente,
                'mensaje' => 'Creó la cuenta: ' . $negocio, 'tenant_id' => $usuario->tenant_id,
            ], $utm);
            if (! in_array($lead->etapa, ['ganado'], true)) {
                $lead->update(['estado' => 'demo', 'tenant_id' => $usuario->tenant_id]);
            }
        } catch (\Throwable $e) {
            report($e); // el registro nunca falla por el CRM
        }
    }

    private function planes()
    {
        return DB::table('planes_saas')->where('activo', true)->orderBy('precio_mensual')
            ->get(['slug', 'nombre', 'precio_mensual']);
    }

    private function slugUnico(string $nombre): string
    {
        $base = Str::slug($nombre) ?: 'negocio';
        $slug = $base;
        $n = 2;

        while (DB::table('tenants')->where('slug', $slug)->exists()) {
            $slug = $base . '-' . $n++;
        }

        return $slug;
    }
}
