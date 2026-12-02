<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\PlantillasRubro;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Recorrido completo: registro con prueba gratis, pago por Yape con captura y aprobación del superadmin. */
class RecorridoClienteTest extends TestCase
{
    use RefreshDatabase;

    public function test_cliente_se_registra_paga_con_yape_y_el_superadmin_activa_su_plan(): void
    {
        $this->seed();
        Storage::fake('local');
        $plan = DB::table('planes_saas')->where('activo', true)->orderBy('precio_mensual')->first();

        $this->post('/registro', [
            'nombre_negocio' => 'Bodega Prueba', 'nombre' => 'Ana Cliente', 'email' => 'ana.cliente@example.com',
            'password' => 'ClaveSegura123', 'password_confirmation' => 'ClaveSegura123',
            'plan' => $plan->slug, 'terminos' => '1', 'rubro' => PlantillasRubro::claves()[0],
        ])->assertRedirect(route('admin.bienvenida'));

        $cliente = User::where('email', 'ana.cliente@example.com')->firstOrFail();
        $tenant = DB::table('tenants')->find($cliente->tenant_id);
        $this->assertSame('trial', $tenant->estado);
        $this->assertNotNull($tenant->trial_ends_at);

        $this->actingAs($cliente)->get("/admin/planes/{$plan->slug}/checkout?ciclo=mensual")->assertOk();
        $this->actingAs($cliente)->post("/admin/planes/{$plan->slug}/pagar", [
            'metodo' => 'yape', 'numero_operacion' => 'OP123456',
            'captura' => UploadedFile::fake()->image('captura.png'),
        ])->assertRedirect()->assertSessionHas('ok');

        $pago = DB::table('pagos_saas')->where('tenant_id', $cliente->tenant_id)->first();
        $this->assertSame('pendiente', $pago->estado);
        $this->assertSame('trial', DB::table('tenants')->where('id', $cliente->tenant_id)->value('estado'));

        $superadmin = User::where('email', 'admin@gestionahub.pe')->firstOrFail();
        $this->actingAs($superadmin)->get('/superadmin/suscripciones')->assertOk();
        $this->actingAs($superadmin)->post("/superadmin/suscripciones/pagos/{$pago->id}/aprobar")->assertRedirect();

        $this->assertSame('pagado', DB::table('pagos_saas')->where('id', $pago->id)->value('estado'));
        $tenant = DB::table('tenants')->find($cliente->tenant_id);
        $this->assertSame('activo', $tenant->estado);
        $this->assertEquals($plan->id, $tenant->plan_id);
        $this->assertSame('activa', DB::table('suscripciones_saas')->where('tenant_id', $cliente->tenant_id)->value('estado'));
    }
}
