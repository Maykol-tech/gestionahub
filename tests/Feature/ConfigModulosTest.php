<?php

namespace Tests\Feature;

use App\Models\Tenant;
use App\Models\User;
use App\Support\AjustesNegocio;
use App\Support\PlantillasRubro;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Configuración general > Módulos: catálogo y módulos visibles en el menú de cada negocio. */
class ConfigModulosTest extends TestCase
{
    use RefreshDatabase;

    private User $super;

    private Tenant $tenant;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        Storage::fake('local');
        AjustesNegocio::limpiarCache();
        $this->super = User::where('email', 'admin@gestionahub.pe')->firstOrFail();

        $this->tenant = Tenant::create(['nombre_negocio' => 'Panadería Sol', 'email' => uniqid() . '@test.pe', 'estado' => 'trial']);
        $this->tenant->slug = 'panaderia-sol-' . uniqid();
        if (Schema::hasColumn('tenants', 'rubro')) {
            $this->tenant->rubro = 'cafeteria';
        }
        $this->tenant->save();
        $this->admin = User::create(['tenant_id' => $this->tenant->id, 'name' => 'Ana', 'email' => uniqid() . '@test.pe', 'password' => 'Secreto123!']);
        $this->admin->assignRole('admin');
    }

    protected function tearDown(): void
    {
        AjustesNegocio::limpiarCache();
        parent::tearDown();
    }

    private function guardar(array $datos)
    {
        return $this->actingAs($this->super)->post('/superadmin/configuracion/modulos', $datos);
    }

    public function test_pestana_muestra_el_catalogo_sin_emojis(): void
    {
        $this->actingAs($this->super)->get('/superadmin/configuracion')->assertOk()
            ->assertSeeInOrder(['Planes y Suscripciones', 'Módulos', 'Respaldos y Mantenimiento']);

        $html = $this->actingAs($this->super)->get('/superadmin/configuracion?tab=modulos')->assertOk()
            ->assertSee('Catálogo de módulos')->assertSee('Módulos por negocio')
            ->assertSee('Siempre visible')->assertSee('Opcional')->assertSee('Fuera del prototipo')
            ->assertSee('A Servicios')->assertSee('B Productos')->assertSee('Ambos')
            ->assertSee('Caja del día')->assertSee('Producción y recetas')->assertSee('Membresías')->assertSee('API y conexiones')
            ->assertSee('MODULOS_EXTRA=false')
            ->assertSee('Cafetería o panadería')->assertSee('Vendedor')->assertSee('Cajero')
            ->getContent();

        foreach (PlantillasRubro::CATALOGO as $rubro) {
            $this->assertStringNotContainsString($rubro['icono'], $html);
        }
        $this->assertStringNotContainsString('type="color"', $html);
        // Sin negocio elegido no hay formulario de guardado
        $this->assertStringNotContainsString(route('superadmin.configuracion.modulos'), $html);
    }

    public function test_al_elegir_negocio_las_casillas_reflejan_sus_modulos_ocultos(): void
    {
        AjustesNegocio::guardar($this->tenant->id, ['modulos_ocultos' => ['publicidad']]);
        AjustesNegocio::limpiarCache();

        $html = $this->actingAs($this->super)->get('/superadmin/configuracion?tab=modulos&negocio=' . $this->tenant->id)->assertOk()
            ->assertSee('Panadería Sol')
            ->assertSee(route('superadmin.configuracion.modulos'), false)
            ->assertSee('name="tenant_id" value="' . $this->tenant->id . '"', false)
            ->assertSee('Todavía no bloquea el acceso por URL ni depende del plan.')
            ->getContent();

        $this->assertMatchesRegularExpression('/value="proveedores" checked/', $html);
        $this->assertDoesNotMatchRegularExpression('/value="publicidad" checked/', $html);
        $this->assertStringContainsString('value="publicidad"', $html);
    }

    public function test_ocultar_un_modulo_lo_quita_del_menu_sin_tocar_otros_ajustes(): void
    {
        AjustesNegocio::guardar($this->tenant->id, [
            'onboarding_listo' => true, 'color_menu' => '#112233', 'fuente' => 'Lora', 'modulos_ocultos' => ['bot'],
        ]);
        AjustesNegocio::limpiarCache();
        $antes = AjustesNegocio::leer($this->tenant->id);
        $url = route('admin.modulo', 'publicidad');

        $this->actingAs($this->admin)->get('/admin')->assertOk()->assertSee($url, false);

        $visibles = array_values(array_diff(array_keys(PlantillasRubro::MODULOS_OPCIONALES), ['publicidad', 'bot']));
        $this->guardar(['tenant_id' => $this->tenant->id, 'visibles' => $visibles])
            ->assertRedirect(route('superadmin.configuracion', ['tab' => 'modulos', 'negocio' => $this->tenant->id]))
            ->assertSessionHas('ok', 'Módulos de Panadería Sol guardados.');

        AjustesNegocio::limpiarCache();
        $despues = AjustesNegocio::leer($this->tenant->id);
        $this->assertEqualsCanonicalizing(['publicidad', 'bot'], $despues['modulos_ocultos']);
        unset($antes['modulos_ocultos'], $despues['modulos_ocultos']);
        $this->assertSame($antes, $despues);
        $this->tenant->refresh();
        $this->assertSame('Panadería Sol', $this->tenant->nombre_negocio);
        if (Schema::hasColumn('tenants', 'rubro')) {
            $this->assertSame('cafeteria', $this->tenant->rubro);
        }

        $this->actingAs($this->admin)->get('/admin')->assertOk()->assertDontSee($url, false);

        // Volver a mostrarlo
        $this->guardar(['tenant_id' => $this->tenant->id, 'visibles' => array_merge($visibles, ['publicidad'])])->assertRedirect();
        AjustesNegocio::limpiarCache();
        $this->assertSame(['bot'], AjustesNegocio::leer($this->tenant->id)['modulos_ocultos']);
        $this->actingAs($this->admin)->get('/admin')->assertOk()->assertSee($url, false);
    }

    public function test_los_modulos_fuera_del_prototipo_conservan_su_estado(): void
    {
        config(['app.modulos_extra' => false]);
        AjustesNegocio::guardar($this->tenant->id, ['modulos_ocultos' => ['admin.mesas']]);
        AjustesNegocio::limpiarCache();

        $html = $this->actingAs($this->super)->get('/superadmin/configuracion?tab=modulos&negocio=' . $this->tenant->id)->assertOk()->getContent();
        $this->assertStringNotContainsString('value="admin.pos"', $html);
        $this->assertStringContainsString('Fuera del prototipo', $html);

        // Sin casillas para los del prototipo: admin.pos sigue visible y admin.mesas sigue oculto
        $this->guardar(['tenant_id' => $this->tenant->id, 'visibles' => ['tienda']])->assertRedirect();
        AjustesNegocio::limpiarCache();
        $ocultos = AjustesNegocio::leer($this->tenant->id)['modulos_ocultos'];
        $this->assertContains('admin.mesas', $ocultos);
        $this->assertNotContains('admin.pos', $ocultos);
        $this->assertNotContains('tienda', $ocultos);
        $this->assertContains('publicidad', $ocultos);
    }

    public function test_valida_modulo_y_negocio(): void
    {
        $this->guardar(['tenant_id' => $this->tenant->id, 'visibles' => ['tienda', 'no.existe']])->assertSessionHasErrors('visibles.1');
        $this->guardar(['tenant_id' => 999999, 'visibles' => ['tienda']])->assertSessionHasErrors('tenant_id');
        $this->guardar(['visibles' => ['tienda']])->assertSessionHasErrors('tenant_id');
        AjustesNegocio::limpiarCache();
        $this->assertSame([], AjustesNegocio::leer($this->tenant->id)['modulos_ocultos']);
    }

    public function test_solo_el_superadmin_entra(): void
    {
        $this->actingAs($this->admin)->get('/superadmin/configuracion?tab=modulos')->assertForbidden();
        $this->actingAs($this->admin)->post('/superadmin/configuracion/modulos', ['tenant_id' => $this->tenant->id, 'visibles' => []])->assertForbidden();
        AjustesNegocio::limpiarCache();
        $this->assertSame([], AjustesNegocio::leer($this->tenant->id)['modulos_ocultos']);
    }
}
