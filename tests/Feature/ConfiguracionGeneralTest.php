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
        foreach (['plataforma', 'portada', 'apariencia', 'respaldos'] as $tab) {
            $this->actingAs($this->super)->get('/superadmin/configuracion?tab=' . $tab)->assertOk();
        }
    }

    public function test_guarda_los_datos_de_la_plataforma(): void
    {
        $this->actingAs($this->super)->post('/superadmin/configuracion/plataforma', [
            'nombre_sistema' => 'Mi Plataforma', 'nombre' => 'Intelecta SAC', 'sigla' => 'MP', 'ruc' => '20612345678',
            'telefono' => '+51 987 654 321', 'correo' => 'hola@ejemplo.pe', 'direccion' => 'Av. Lima 123',
            'pie_texto' => 'Intelecta Lab', 'pie_url' => 'https://intelecta.pe', 'pie_pdf' => 'Pie del manual',
            'privacidad' => "Tus datos se usan solo para el servicio.\nPuedes pedir su eliminación.",
        ])->assertRedirect('/superadmin/configuracion?tab=plataforma')->assertSessionHasNoErrors();

        $this->assertSame('Mi Plataforma', Plataforma::nombre());
        $this->assertSame('20612345678', Plataforma::get('plataforma.ruc'));
        $this->actingAs($this->super)->get('/superadmin')->assertSee('Mi Plataforma');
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
            'imagen' => UploadedFile::fake()->image('fondo.jpg', 1600, 900),
        ])->assertSessionHasNoErrors();
        auth()->logout();

        $this->get('/login')->assertOk()
            ->assertSee('Bienvenido a tu')->assertSee('centro de control')->assertSee('Texto propio del login')->assertSee('Hecho en Perú')
            ->assertSee(Storage::disk('public')->url(Plataforma::get('login.imagen')), false)
            // El formulario, el CSRF y el aviso de intentos siguen igual
            ->assertSee('id="form-login"', false)->assertSee('name="_token"', false)
            ->assertSee('name="email"', false)->assertSee('name="password"', false);
    }

    public function test_solo_el_superadmin_entra(): void
    {
        $vendedor = User::where('email', 'vendedor@gestionahub.pe')->firstOrFail();
        $this->actingAs($vendedor)->get('/superadmin/configuracion')->assertForbidden();
        $this->actingAs($vendedor)->post('/superadmin/configuracion/plataforma', ['nombre_sistema' => 'X', 'nombre' => 'X'])->assertForbidden();
        $this->assertSame('GestionaHub', Plataforma::nombre());
    }
}
