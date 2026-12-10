<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Centro de Autoayuda y manual en PDF. */
class AyudaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_cada_rol_del_panel_abre_la_ayuda_con_su_perfil(): void
    {
        $vendedor = User::where('email', 'vendedor@gestionahub.pe')->firstOrFail();
        $this->actingAs($vendedor)->get('/admin/ayuda')->assertOk()
            ->assertSee('Centro de ayuda')->assertSee("perfil: 'vendedor'", false)->assertSee('Registra un pedido a mano');

        $cajero = User::where('email', 'cajero@gestionahub.pe')->firstOrFail();
        $this->actingAs($cajero)->get('/admin/ayuda')->assertOk()->assertSee("perfil: 'cajero'", false);

        $super = User::where('email', 'admin@gestionahub.pe')->firstOrFail();
        $this->actingAs($super)->get('/admin/ayuda')->assertOk()->assertSee("perfil: 'admin'", false);
    }

    public function test_el_menu_muestra_el_centro_de_ayuda(): void
    {
        $vendedor = User::where('email', 'vendedor@gestionahub.pe')->firstOrFail();
        $this->actingAs($vendedor)->get('/admin/ayuda')->assertSee(route('admin.ayuda'), false);
    }

    public function test_descarga_el_manual_en_pdf(): void
    {
        $cajero = User::where('email', 'cajero@gestionahub.pe')->firstOrFail();
        $r = $this->actingAs($cajero)->get('/admin/ayuda/manual?perfil=cajero')->assertOk();
        $this->assertSame('application/pdf', $r->headers->get('content-type'));
        $this->assertStringStartsWith('%PDF', $r->getContent());
        $this->assertStringContainsString('manual-gestionahub-cajero.pdf', (string) $r->headers->get('content-disposition'));

        $this->actingAs($cajero)->get('/admin/ayuda/manual')->assertOk();
    }

    public function test_el_manual_usa_inter_y_el_logo_subido_si_existe(): void
    {
        $cajero = User::where('email', 'cajero@gestionahub.pe')->firstOrFail();
        $pdf = $this->actingAs($cajero)->get('/admin/ayuda/manual')->assertOk()->getContent();
        $this->assertMatchesRegularExpression('#/BaseFont /[A-Z]{6}\+Inter#', $pdf);
        $this->assertDoesNotMatchRegularExpression('#/Subtype /Image#', $pdf);

        // Con un logo cargado en Configuración general, la portada lo usa como imagen
        \Illuminate\Support\Facades\Storage::fake('public');
        \Illuminate\Support\Facades\Storage::disk('public')->putFileAs('apariencia', \Illuminate\Http\UploadedFile::fake()->image('logo.png', 400, 120), 'logo.png');
        \App\Support\Plataforma::guardar(['apariencia.logo' => 'apariencia/logo.png']);
        $pdf = $this->actingAs($cajero)->get('/admin/ayuda/manual')->assertOk()->getContent();
        $this->assertMatchesRegularExpression('#/Subtype /Image#', $pdf);
    }

    public function test_sin_sesion_no_entra(): void
    {
        $this->get('/admin/ayuda')->assertRedirect();
    }
}
