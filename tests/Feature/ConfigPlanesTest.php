<?php

namespace Tests\Feature;

use App\Models\Tenant;
use App\Models\User;
use App\Support\AjustesSuscripcion;
use App\Support\Plataforma;
use App\Support\PlantillasRubro;
use App\Support\Prueba;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/** Configuración general > Planes y Suscripciones: prueba gratis, avisos, gracia, precio anual y formulario de planes. */
class ConfigPlanesTest extends TestCase
{
    use RefreshDatabase;

    private User $super;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->super = User::where('email', 'admin@gestionahub.pe')->firstOrFail();
        Prueba::limpiarCache();
    }

    private function guardar(array $datos)
    {
        return $this->actingAs($this->super)->post('/superadmin/configuracion/planes', $datos + [
            'dias_prueba' => 14, 'avisos' => '7, 3, 1', 'gracia' => 3, 'meses_anual' => 10,
        ]);
    }

    public function test_pestana_abre_con_valores_por_defecto_y_tabla_de_planes(): void
    {
        $this->actingAs($this->super)->get('/superadmin/configuracion')->assertOk()
            ->assertSeeInOrder(['Leads', 'Planes y Suscripciones', 'Respaldos y Mantenimiento']);

        $html = $this->actingAs($this->super)->get('/superadmin/configuracion?tab=planes')->assertOk()
            ->assertSee('Prueba gratis')->assertSee('Solo aplica a los negocios que se registren desde ahora.')
            ->assertSee('Se aplica de inmediato a todos los negocios con pago vencido.')
            ->assertSee('value="14"', false)->assertSee('value="7, 3, 1"', false)
            ->assertSee('Editar planes')->assertSee(route('superadmin.panel', ['tab' => 'planes']), false)
            ->assertSee('Niubiz')->assertSee(route('superadmin.suscripciones'), false)
            ->getContent();

        foreach (DB::table('planes_saas')->pluck('nombre') as $nombre) {
            $this->assertStringContainsString($nombre, $html);
        }
        $this->assertStringContainsString('Todos', $html);
        $this->assertStringNotContainsString('type="color"', $html);
    }

    public function test_guarda_y_valida_los_ajustes(): void
    {
        $this->guardar(['dias_prueba' => 21, 'avisos' => '3,10, 1, 3', 'gracia' => 5, 'meses_anual' => 9])
            ->assertRedirect('/superadmin/configuracion?tab=planes')->assertSessionHasNoErrors();

        $this->assertSame(21, AjustesSuscripcion::diasPrueba());
        $this->assertSame([10, 3, 1], AjustesSuscripcion::avisos());
        $this->assertSame(5, AjustesSuscripcion::gracia());
        $this->assertSame(9.0, AjustesSuscripcion::mesesAnual());
        $this->assertSame(25, AjustesSuscripcion::descuentoAnual());
        $this->assertSame(3, AjustesSuscripcion::mesesGratis());

        // Sin avisos
        $this->guardar(['avisos' => ''])->assertSessionHasNoErrors();
        $this->assertSame([], AjustesSuscripcion::avisos());

        // Errores
        $this->guardar(['avisos' => 'siete, tres'])->assertSessionHasErrors('avisos');
        $this->guardar(['avisos' => '7, 0'])->assertSessionHasErrors('avisos');
        $this->guardar(['avisos' => '1,2,3,4,5,6'])->assertSessionHasErrors('avisos');
        $this->guardar(['dias_prueba' => 0])->assertSessionHasErrors('dias_prueba');
        $this->guardar(['dias_prueba' => 91])->assertSessionHasErrors('dias_prueba');
        $this->guardar(['gracia' => 31])->assertSessionHasErrors('gracia');
        $this->guardar(['meses_anual' => 13])->assertSessionHasErrors('meses_anual');
        $this->assertSame(14, AjustesSuscripcion::diasPrueba());

        // Valores fuera de rango guardados a mano se acotan al leerlos
        Plataforma::guardar(['suscripciones.dias_prueba' => 500, 'suscripciones.gracia' => -4, 'suscripciones.meses_anual' => 0, 'suscripciones.avisos' => [90, 5, 5, 'x']]);
        $this->assertSame(90, AjustesSuscripcion::diasPrueba());
        $this->assertSame(0, AjustesSuscripcion::gracia());
        $this->assertSame(1.0, AjustesSuscripcion::mesesAnual());
        $this->assertSame([5], AjustesSuscripcion::avisos());
    }

    public function test_quien_no_es_superadmin_no_puede_guardar(): void
    {
        $vendedor = User::where('email', 'vendedor@gestionahub.pe')->firstOrFail();
        $this->actingAs($vendedor)->post('/superadmin/configuracion/planes', [
            'dias_prueba' => 30, 'avisos' => '5', 'gracia' => 1, 'meses_anual' => 11,
        ])->assertForbidden();
        $this->assertSame(14, AjustesSuscripcion::diasPrueba());
    }

    public function test_registro_usa_los_dias_de_prueba_configurados(): void
    {
        $this->guardar(['dias_prueba' => 30])->assertSessionHasNoErrors();
        auth()->logout();

        $this->get('/registro')->assertOk()->assertSee('30 días gratis');
        $this->post('/registro', [
            'nombre_negocio' => 'Bodega Treinta', 'nombre' => 'Rosa', 'email' => 'rosa.treinta@test.pe',
            'password' => 'Secreto123', 'password_confirmation' => 'Secreto123',
            'plan' => DB::table('planes_saas')->where('activo', true)->value('slug'), 'terminos' => '1', 'rubro' => PlantillasRubro::claves()[0],
        ])->assertRedirect(route('admin.bienvenida'))->assertSessionHas('ok', fn ($m) => str_contains($m, '30 días'));

        $tenant = User::where('email', 'rosa.treinta@test.pe')->firstOrFail()->tenant;
        $this->assertEqualsWithDelta(now()->addDays(30)->timestamp, \Carbon\Carbon::parse($tenant->trial_ends_at)->timestamp, 120);
    }

    public function test_gracia_configurada_cambia_el_solo_lectura(): void
    {
        $t = Tenant::create(['nombre_negocio' => 'Taller Gracia', 'email' => 'gracia@test.pe', 'estado' => 'activo', 'suscripcion_hasta' => now()->subDays(2)]);

        $this->assertFalse(Prueba::de($t->fresh())['solo_lectura']); // gracia 3 por defecto

        $this->guardar(['gracia' => 1])->assertSessionHasNoErrors();
        $estado = Prueba::de($t->fresh());
        $this->assertTrue($estado['solo_lectura']);
        $this->assertSame('pago', $estado['motivo']);
    }

    public function test_avisos_configurados_se_envian_aunque_pasen_de_7_dias(): void
    {
        Mail::fake();
        Tenant::create(['nombre_negocio' => 'Café Diez', 'email' => 'diez@test.pe', 'estado' => 'trial', 'trial_ends_at' => now()->addDays(10)->subHour()]);

        $this->assertSame(0, Prueba::enviarAvisos()); // con [7, 3, 1] todavía no toca

        $this->guardar(['avisos' => '10'])->assertSessionHasNoErrors();
        $this->assertSame(1, Prueba::enviarAvisos());
        $this->assertSame(0, Prueba::enviarAvisos()); // una sola vez

        $this->guardar(['avisos' => ''])->assertSessionHasNoErrors();
        $this->assertSame(0, Prueba::enviarAvisos());
    }

    public function test_precio_anual_automatico_o_propio_en_el_formulario_de_planes(): void
    {
        $this->guardar(['meses_anual' => 9])->assertSessionHasNoErrors();

        // Sin precio anual: mensual x 9
        $this->actingAs($this->super)->postJson('/superadmin/planes', [
            'nombre' => 'Empresa', 'slug' => 'empresa', 'precio_mensual' => 200, 'max_sucursales' => 10, 'max_usuarios' => 25, 'activo' => true,
            'modulos' => ['tienda', 'admin.pos'],
        ])->assertOk()->assertJson(['success' => true]);
        $plan = DB::table('planes_saas')->where('slug', 'empresa')->first();
        $this->assertEquals(1800, $plan->precio_anual);
        $this->assertSame(25, (int) $plan->max_usuarios);
        $this->assertSame(['tienda', 'admin.pos'], json_decode($plan->modulos_json, true));

        // Con precio anual propio: se respeta; sin módulos marcados = todos (null)
        $this->actingAs($this->super)->putJson('/superadmin/planes/' . $plan->id, [
            'nombre' => 'Empresa', 'slug' => 'empresa', 'precio_mensual' => 200, 'precio_anual' => 1500, 'max_sucursales' => 10, 'max_usuarios' => 30, 'activo' => true,
            'modulos' => [],
        ])->assertOk();
        $plan = DB::table('planes_saas')->where('slug', 'empresa')->first();
        $this->assertEquals(1500, $plan->precio_anual);
        $this->assertSame(30, (int) $plan->max_usuarios);
        $this->assertNull($plan->modulos_json);

        // Validaciones nuevas
        $this->actingAs($this->super)->putJson('/superadmin/planes/' . $plan->id, [
            'nombre' => 'Empresa', 'slug' => 'empresa', 'precio_mensual' => 200, 'max_sucursales' => 128, 'max_usuarios' => 0, 'modulos' => ['no-existe'],
        ])->assertStatus(422)->assertJsonValidationErrors(['max_sucursales', 'max_usuarios', 'modulos.0']);

        // El panel muestra usuarios y precio anual
        $this->actingAs($this->super)->get('/superadmin')->assertOk()->assertSee('Precio anual')->assertSee('Usuarios')
            ->assertSee('Módulos del plan (informativo: todavía no bloquea el acceso)');
        $this->actingAs($this->super)->get('/superadmin/configuracion?tab=planes')->assertOk()->assertSee('1,500.00')->assertSee('Precio propio');
    }

    public function test_landing_usa_meses_gratis_y_precio_anual_propio(): void
    {
        $html = $this->get('/landing')->assertOk()->getContent();
        $this->assertStringContainsString('Anual (2 meses gratis)', $html);

        $this->guardar(['meses_anual' => 11, 'dias_prueba' => 20])->assertSessionHasNoErrors();
        auth()->logout();
        DB::table('planes_saas')->where('slug', 'pro')->update(['precio_anual' => 1234]);
        DB::table('planes_saas')->where('slug', 'negocio')->update(['precio_anual' => 0]);
        $mensualNegocio = (float) DB::table('planes_saas')->where('slug', 'negocio')->value('precio_mensual');

        $html = $this->get('/landing')->assertOk()->getContent();
        $this->assertStringContainsString('Anual (1 mes gratis)', $html);
        $this->assertStringContainsString('data-anual="S/ 1,234.00"', $html);
        $this->assertStringContainsString('data-anual="S/ ' . number_format($mensualNegocio * 11, 2) . '"', $html);
        $this->assertStringContainsString('gratis por 20 días', $html);

        $this->guardar(['meses_anual' => 12])->assertSessionHasNoErrors();
        auth()->logout();
        $this->assertSame('Anual', AjustesSuscripcion::textoAnual());
        $this->assertSame('Anual · 1.5 meses gratis', (function () { Plataforma::guardar(['suscripciones.meses_anual' => 10.5]); return AjustesSuscripcion::textoAnual(' · '); })());
    }

    public function test_cambiar_meses_del_plan_anual_recalcula_los_planes_automaticos(): void
    {
        $emprendedor = DB::table('planes_saas')->where('slug', 'emprendedor')->first();
        $mensual = (float) $emprendedor->precio_mensual;
        $this->assertEquals($mensual * 10, (float) $emprendedor->precio_anual);
        DB::table('planes_saas')->where('slug', 'pro')->update(['precio_anual' => 1234]);

        $this->guardar(['meses_anual' => 11])->assertSessionHasNoErrors();

        $emprendedor = DB::table('planes_saas')->where('slug', 'emprendedor')->first();
        $this->assertEquals(round($mensual * 11, 2), (float) $emprendedor->precio_anual);
        $this->assertEquals(round($mensual * 11, 2), \App\Support\Suscripciones::precio($emprendedor, 'anual'));
        // El precio propio no se toca
        $this->assertEquals(1234, (float) DB::table('planes_saas')->where('slug', 'pro')->value('precio_anual'));

        $planes = collect($this->actingAs($this->super)->get('/superadmin/configuracion?tab=planes')->assertOk()->viewData('planes'))->keyBy('slug');
        $this->assertNull($planes['emprendedor']['precio_anual_propio']);
        $this->assertEquals(1234, $planes['pro']['precio_anual_propio']);

        auth()->logout();
        $html = $this->get('/landing')->assertOk()->getContent();
        $this->assertStringContainsString('Anual (1 mes gratis)', $html);
        $this->assertStringContainsString('data-anual="S/ ' . number_format($mensual * 11, 2) . '"', $html);
    }

    public function test_precio_anual_cero_se_rechaza(): void
    {
        $this->actingAs($this->super)->postJson('/superadmin/planes', [
            'nombre' => 'Gratis', 'slug' => 'gratis', 'precio_mensual' => 10, 'precio_anual' => 0, 'max_sucursales' => 1, 'max_usuarios' => 1, 'activo' => true,
        ])->assertStatus(422)->assertJsonValidationErrors(['precio_anual'])
            ->assertJsonPath('errors.precio_anual.0', 'El precio anual debe ser mayor que 0; déjalo vacío para calcularlo automáticamente.');
        $this->assertFalse(DB::table('planes_saas')->where('slug', 'gratis')->exists());
    }
}
