<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\PlantillasRubro;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** El superadmin recibe en el pulso el último negocio registrado, para avisar sin recargar la página. */
class AvisoSuperadminTest extends TestCase
{
    use RefreshDatabase;

    public function test_el_pulso_del_superadmin_trae_el_negocio_nuevo_y_el_de_un_vendedor_no(): void
    {
        $this->seed();
        $superadmin = User::where('email', 'admin@gestionahub.pe')->firstOrFail();
        $antes = $this->actingAs($superadmin)->getJson('/admin/pulso')->assertOk()->json('negocio.id');

        auth()->logout();
        $this->post('/registro', [
            'nombre_negocio' => 'Panaderia Nueva', 'nombre' => 'Luis', 'email' => 'luis.nuevo@example.com',
            'password' => 'ClaveSegura123', 'password_confirmation' => 'ClaveSegura123',
            'plan' => \Illuminate\Support\Facades\DB::table('planes_saas')->value('slug'), 'terminos' => '1', 'rubro' => PlantillasRubro::claves()[0],
        ])->assertRedirect();
        auth()->logout();

        $r = $this->actingAs($superadmin)->getJson('/admin/pulso')->assertOk();
        $this->assertGreaterThan($antes, $r->json('negocio.id'));
        $this->assertSame('Panaderia Nueva', $r->json('negocio.nombre'));

        $vendedor = User::where('email', 'vendedor@gestionahub.pe')->firstOrFail();
        $this->actingAs($vendedor)->getJson('/admin/pulso')->assertOk()->assertJsonMissingPath('negocio');
    }
}
