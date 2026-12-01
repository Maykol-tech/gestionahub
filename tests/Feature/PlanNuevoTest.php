<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** El superadmin puede crear más planes además de los 3 iniciales, y se ven en la landing y en Planes. */
class PlanNuevoTest extends TestCase
{
    use RefreshDatabase;

    public function test_superadmin_crea_un_cuarto_plan_y_se_puede_contratar(): void
    {
        $this->seed();
        $admin = User::where('email', 'admin@gestionahub.pe')->firstOrFail();
        $this->assertSame(3, DB::table('planes_saas')->count());

        $this->actingAs($admin)->postJson('/superadmin/planes', [
            'nombre' => 'Empresa', 'slug' => 'empresa', 'precio_mensual' => 249, 'max_sucursales' => 10, 'activo' => true,
        ])->assertOk()->assertJson(['success' => true]);

        $this->assertSame(4, DB::table('planes_saas')->count());
        $this->assertEquals(2490, DB::table('planes_saas')->where('slug', 'empresa')->value('precio_anual'));
        $this->actingAs($admin)->get('/admin/planes')->assertOk()->assertSee('Empresa')->assertSee('10 sucursales');
        $this->actingAs($admin)->get('/admin/planes/empresa/checkout?ciclo=mensual')->assertOk();
        auth()->logout();
        $this->get('/landing')->assertOk()->assertSee('Empresa');
    }

    public function test_un_admin_que_no_es_superadmin_no_puede_crear_planes(): void
    {
        $this->seed();
        $vendedor = User::where('email', 'vendedor@gestionahub.pe')->first();
        $this->assertNotNull($vendedor);
        $this->actingAs($vendedor)->postJson('/superadmin/planes', [
            'nombre' => 'X', 'slug' => 'x', 'precio_mensual' => 1, 'max_sucursales' => 1,
        ])->assertForbidden();
        $this->assertSame(3, DB::table('planes_saas')->count());
    }
}
