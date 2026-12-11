<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\Plataforma;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Configuración general (superadmin): datos, logo, portada del login y permisos. */
class ConfiguracionGeneralTest extends TestCase
{
    use RefreshDatabase;

    private User $super;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->super = User::where('email', 'admin@gestionahub.pe')->firstOrFail();
        Storage::fake('public');
    }

    public function test_cada_pestana_abre(): void
    {
        foreach (['negocio', 'portada', 'apariencia', 'portal', 'consultas', 'comprobantes', 'respaldos'] as $tab) {
            $this->actingAs($this->super)->get('/superadmin/configuracion?tab=' . $tab)->assertOk();
        }
        // Pestañas en orden y el nombre anterior "plataforma" abre Negocio
        $this->actingAs($this->super)->get('/superadmin/configuracion')->assertOk()
            ->assertSeeInOrder(['Negocio', 'Portada y Login', 'Apariencia', 'Consultas externas', 'Comprobantes', 'Respaldos y Mantenimiento'])->assertSee('Nombre del desarrollador');
        $this->actingAs($this->super)->get('/superadmin/configuracion?tab=plataforma')->assertOk()->assertSee('Nombre del desarrollador');
        // Sin selector de colores ni modo oscuro
        $html = $this->actingAs($this->super)->get('/superadmin/configuracion?tab=apariencia')->assertOk()->getContent();
        $this->assertStringNotContainsString('type="color"', $html);
        $this->assertStringNotContainsString('name="tema"', $html);
        $this->assertStringNotContainsString('name="color', $html);
    }

    public function test_guarda_los_datos_de_la_plataforma(): void
    {
        $this->actingAs($this->super)->post('/superadmin/configuracion/plataforma', [
            'nombre_sistema' => 'Mi Plataforma', 'nombre' => 'Intelecta SAC', 'sigla' => 'MP', 'ruc' => '20612345678',
            'telefono' => '+51 987 654 321', 'correo' => 'hola@ejemplo.pe', 'direccion' => 'Av. Lima 123',
            'pie' => 'Soporte: soporte@ejemplo.pe', 'pie_texto' => 'Intelecta Lab', 'pie_url' => 'https://intelecta.pe', 'pie_pdf' => 'Pie del manual',
            'logo' => UploadedFile::fake()->image('negocio.png', 300, 100),
        ])->assertRedirect('/superadmin/configuracion?tab=negocio')->assertSessionHasNoErrors();
        // La política de privacidad se edita ahora en la pestaña Portal público
        $this->actingAs($this->super)->post('/superadmin/configuracion/portal', [
            'registro_abierto' => '1',
            'privacidad' => "Tus datos se usan solo para el servicio.\nPuedes pedir su eliminación.",
        ])->assertRedirect('/superadmin/configuracion?tab=portal')->assertSessionHasNoErrors();

        $this->assertSame('Mi Plataforma', Plataforma::nombre());
        $this->assertSame('20612345678', Plataforma::get('plataforma.ruc'));
        $this->actingAs($this->super)->get('/superadmin')->assertSee('Mi Plataforma')
            // Pie del panel: negocio, texto libre y crédito con enlace al desarrollador
            ->assertSee('© ' . date('Y') . ' Intelecta SAC · Soporte: soporte@ejemplo.pe')
            ->assertSee('Desarrollado por <a href="https://intelecta.pe" target="_blank" rel="noopener">Intelecta Lab</a>', false);
        Storage::disk('public')->assertExists(Plataforma::get('plataforma.logo'));
        auth()->logout();
        $this->get('/privacidad')->assertOk()->assertSee('Tus datos se usan solo para el servicio.')->assertSee('Ley N.° 29733');
    }

    public function test_valida_ruc_y_correo(): void
    {
        $this->actingAs($this->super)->post('/superadmin/configuracion/plataforma', [
            'nombre_sistema' => 'X', 'nombre' => 'X', 'ruc' => '123', 'correo' => 'no-es-correo',
        ])->assertSessionHasErrors(['ruc', 'correo']);
    }

    public function test_sube_cambia_y_quita_el_logo(): void
    {
        $this->actingAs($this->super)->post('/superadmin/configuracion/apariencia', [
            'logo' => UploadedFile::fake()->image('logo.png', 300, 100),
        ])->assertSessionHasNoErrors();
        $ruta = Plataforma::get('apariencia.logo');
        Storage::disk('public')->assertExists($ruta);
        $this->actingAs($this->super)->get('/superadmin')->assertSee(Storage::disk('public')->url($ruta), false);

        // Más de 1 MB: rechazado
        $this->actingAs($this->super)->post('/superadmin/configuracion/apariencia', [
            'logo' => UploadedFile::fake()->image('grande.png')->size(1500),
        ])->assertSessionHasErrors('logo');

        $this->actingAs($this->super)->post('/superadmin/configuracion/apariencia', ['quitar_logo' => 1])->assertSessionHasNoErrors();
        $this->assertSame('', Plataforma::get('apariencia.logo'));
        Storage::disk('public')->assertMissing($ruta);
    }

    public function test_el_login_muestra_la_portada_y_conserva_el_formulario(): void
    {
        $this->actingAs($this->super)->post('/superadmin/configuracion/portada', [
            'titulo' => 'Bienvenido a tu', 'resaltado' => 'centro de control', 'texto' => 'Texto propio del login', 'pie' => 'Hecho en Perú',
            'form_titulo' => 'Entra a tu tienda', 'form_subtitulo' => 'Usa el correo de tu negocio.', 'mensaje' => 'Mantenimiento el sábado de 22:00 a 23:00.',
            'imagen' => UploadedFile::fake()->image('fondo.jpg', 1600, 900),
            'logo' => UploadedFile::fake()->image('logo-login.png', 200, 200),
        ])->assertRedirect('/superadmin/configuracion?tab=portada')->assertSessionHasNoErrors();
        auth()->logout();

        $this->get('/login')->assertOk()
            ->assertSee('Bienvenido a tu')->assertSee('centro de control')->assertSee('Texto propio del login')->assertSee('Hecho en Perú')
            ->assertSee(Storage::disk('public')->url(Plataforma::get('login.imagen')), false)
            ->assertSee('Entra a tu tienda')->assertSee('Usa el correo de tu negocio.')->assertSee('Mantenimiento el sábado de 22:00 a 23:00.')
            ->assertSee(Storage::disk('public')->url(Plataforma::get('login.logo')), false)
            // El formulario, el CSRF y el aviso de intentos siguen igual
            ->assertSee('id="form-login"', false)->assertSee('name="_token"', false)
            ->assertSee('name="email"', false)->assertSee('name="password"', false);
    }

    public function test_el_titulo_del_formulario_es_obligatorio_y_el_login_usa_los_valores_por_defecto(): void
    {
        $this->get('/login')->assertOk()->assertSee('Ingresa a tu panel')->assertSee('Administra tu negocio desde cualquier lugar.')->assertDontSee('class="alert alert-info"', false);
        $this->actingAs($this->super)->post('/superadmin/configuracion/portada', ['titulo' => 'Hola', 'form_titulo' => ''])->assertSessionHasErrors('form_titulo');
    }

    public function test_apariencia_guarda_el_nombre_mostrado_y_el_login_usa_el_logo_de_apariencia_si_no_tiene_propio(): void
    {
        $this->actingAs($this->super)->post('/superadmin/configuracion/apariencia', [
            'nombre_mostrado' => 'GH Retail', 'logo' => UploadedFile::fake()->image('logo.png', 300, 100),
        ])->assertRedirect('/superadmin/configuracion?tab=apariencia')->assertSessionHasNoErrors();

        $this->assertSame('GH Retail', Plataforma::nombreMostrado());
        $this->assertSame('GestionaHub', Plataforma::nombre());
        $this->actingAs($this->super)->get('/superadmin')->assertSee('GH Retail <small>Panel de control</small>', false);
        auth()->logout();
        $this->get('/login')->assertSee('GH Retail')->assertSee('<title>Ingresar · GestionaHub</title>', false)
            ->assertSee(Storage::disk('public')->url(Plataforma::get('apariencia.logo')), false);

        // Vacío: vuelve al nombre del sistema
        $this->actingAs($this->super)->post('/superadmin/configuracion/apariencia', ['nombre_mostrado' => ''])->assertSessionHasNoErrors();
        $this->assertSame('GestionaHub', Plataforma::nombreMostrado());
    }

    public function test_solo_el_superadmin_entra(): void
    {
        $vendedor = User::where('email', 'vendedor@gestionahub.pe')->firstOrFail();
        $this->actingAs($vendedor)->get('/superadmin/configuracion')->assertForbidden();
        $this->actingAs($vendedor)->post('/superadmin/configuracion/plataforma', ['nombre_sistema' => 'X', 'nombre' => 'X'])->assertForbidden();
        $this->assertSame('GestionaHub', Plataforma::nombre());
    }
}
