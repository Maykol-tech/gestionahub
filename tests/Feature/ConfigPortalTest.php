<?php

namespace Tests\Feature;

use App\Models\LandingContenido;
use App\Models\LibroReclamacion;
use App\Models\User;
use App\Support\Plataforma;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Configuración general > Portal público: registro, páginas legales, Libro de Reclamaciones y RUC único. */
class ConfigPortalTest extends TestCase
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

    private function cerrarRegistro(string $mensaje = ''): void
    {
        Plataforma::guardar(['portal.registro_abierto' => false, 'portal.registro_mensaje' => $mensaje]);
    }

    private function reclamo(array $datos = []): LibroReclamacion
    {
        static $n = 0;
        $n++;

        return LibroReclamacion::create($datos + [
            'numero' => 'LR-' . str_pad((string) $n, 6, '0', STR_PAD_LEFT), 'tipo' => 'reclamo', 'nombre' => 'Ana Torres',
            'documento_tipo' => 'DNI', 'documento' => '45678912', 'email' => 'ana@correo.pe', 'detalle' => 'No llegó mi pedido.',
        ]);
    }

    public function test_la_pestana_muestra_sus_secciones(): void
    {
        $this->actingAs($this->super)->get('/superadmin/configuracion?tab=portal')->assertOk()
            ->assertSeeInOrder(['Apariencia', 'Portal público', 'Respaldos y Mantenimiento'])
            ->assertSee('Accesos del portal')->assertSee('Registro de nuevos negocios')
            ->assertSee('Páginas legales')->assertSee('Libro de Reclamaciones')
            ->assertSee('name="privacidad"', false)->assertSee('name="terminos"', false)
            ->assertSee('name="reclamos_correo"', false)->assertSee(route('superadmin.reclamaciones'), false);
        // La privacidad ya no está en Negocio
        $this->actingAs($this->super)->get('/superadmin/configuracion?tab=negocio')->assertOk()->assertDontSee('name="privacidad"', false);
    }

    public function test_guarda_el_portal_y_negocio_no_borra_la_privacidad(): void
    {
        $this->actingAs($this->super)->post('/superadmin/configuracion/portal', [
            'registro_abierto' => '0', 'registro_mensaje' => 'Volvemos en enero.',
            'privacidad' => 'Texto de privacidad', 'terminos' => 'Texto de términos', 'reclamos_correo' => 'reclamos@ejemplo.pe',
        ])->assertRedirect('/superadmin/configuracion?tab=portal')->assertSessionHasNoErrors();

        $this->assertFalse(Plataforma::registroAbierto());
        $this->assertSame('Volvemos en enero.', Plataforma::get('portal.registro_mensaje'));
        $this->assertSame('Texto de privacidad', Plataforma::get('plataforma.privacidad'));
        $this->assertSame('Texto de términos', Plataforma::get('portal.terminos'));
        $this->assertSame('reclamos@ejemplo.pe', Plataforma::get('portal.reclamos_correo'));

        // Guardar Negocio no toca la privacidad
        $this->actingAs($this->super)->post('/superadmin/configuracion/plataforma', ['nombre_sistema' => 'GH', 'nombre' => 'GH SAC'])->assertSessionHasNoErrors();
        $this->assertSame('Texto de privacidad', Plataforma::get('plataforma.privacidad'));

        $this->actingAs($this->super)->post('/superadmin/configuracion/portal', ['registro_abierto' => '1', 'reclamos_correo' => 'no-es-correo'])
            ->assertSessionHasErrors('reclamos_correo');
        $this->actingAs($this->super)->post('/superadmin/configuracion/portal', ['registro_abierto' => '1'])->assertSessionHasNoErrors();
        $this->assertTrue(Plataforma::registroAbierto());
    }

    public function test_pagina_de_terminos(): void
    {
        // Sin texto ni URL: 404
        $this->get('/terminos')->assertNotFound();

        // Sin texto con URL externa: redirige
        LandingContenido::guardar('empresa', ['terminos_url' => 'https://ejemplo.pe/terminos']);
        $this->get('/terminos')->assertRedirect('https://ejemplo.pe/terminos');

        // Con texto: página propia, sin las líneas de la Ley 29733
        Plataforma::guardar(['portal.terminos' => 'Condiciones del servicio de prueba.']);
        $this->get('/terminos')->assertOk()->assertSee('Términos y condiciones')->assertSee('Condiciones del servicio de prueba.')
            ->assertDontSee('Ley N.° 29733');
    }

    public function test_la_landing_y_el_registro_enlazan_las_paginas_legales(): void
    {
        // Sin texto ni URL: no hay enlace
        $this->get('/landing')->assertOk()->assertDontSee('Política de privacidad</a>', false);

        Plataforma::guardar(['plataforma.privacidad' => 'Política propia.']);
        LandingContenido::guardar('empresa', ['terminos_url' => 'https://ejemplo.pe/terminos']);
        $this->get('/landing')->assertOk()
            ->assertSee('<a href="' . route('privacidad') . '" target="_blank" rel="noopener">Política de privacidad</a>', false)
            ->assertSee('<a href="https://ejemplo.pe/terminos" target="_blank" rel="noopener">Términos y condiciones</a>', false);
        $this->get('/registro')->assertOk()->assertSee('href="' . route('privacidad') . '"', false)->assertSee('https://ejemplo.pe/terminos', false);
    }

    public function test_registro_cerrado_para_visitantes(): void
    {
        $this->cerrarRegistro();
        $this->get('/registro')->assertOk()
            ->assertSee('Por ahora no estamos abriendo cuentas nuevas.')->assertSee(route('landing') . '#contacto', false)
            ->assertDontSee('name="nombre_negocio"', false)->assertDontSee('Empezar prueba gratis');

        $this->cerrarRegistro('Volvemos en enero.');
        $this->get('/registro?plan=pro')->assertOk()->assertSee('Volvemos en enero.');

        $tenants = DB::table('tenants')->count();
        $usuarios = User::count();
        $this->post('/registro', [
            'nombre_negocio' => 'Bodega Luz', 'nombre' => 'Luz', 'email' => 'luz@test.pe', 'password' => 'Secreto123', 'password_confirmation' => 'Secreto123',
            'plan' => DB::table('planes_saas')->value('slug') ?? 'emprendedor', 'terminos' => '1', 'rubro' => \App\Support\PlantillasRubro::claves()[0],
        ])->assertRedirect(route('registro'))->assertSessionHasErrors('registro');
        $this->assertSame($tenants, DB::table('tenants')->count());
        $this->assertSame($usuarios, User::count());
        $this->assertGuest();

        $this->postJson('/api/public/registro', ['nombre' => 'Luz', 'negocio' => 'Bodega', 'email' => 'luz2@test.pe', 'password' => 'Secreto123'])
            ->assertForbidden()->assertExactJson(['success' => false, 'data' => null, 'message' => 'El registro de nuevas cuentas está cerrado.']);
        $this->assertSame($tenants, DB::table('tenants')->count());
    }

    public function test_google_no_crea_cuentas_con_el_registro_cerrado_pero_deja_entrar_a_las_existentes(): void
    {
        config(['services.google' => ['client_id' => 'id', 'client_secret' => 's', 'redirect' => '/auth/google/callback']]);
        $this->cerrarRegistro();
        $falso = new \Laravel\Socialite\Two\User();
        $falso->user = ['email_verified' => true];
        $proveedor = \Mockery::mock(\Laravel\Socialite\Contracts\Provider::class);
        $proveedor->shouldReceive('user')->andReturnUsing(fn () => $falso);
        \Laravel\Socialite\Facades\Socialite::shouldReceive('driver')->with('google')->andReturn($proveedor);

        // Correo nuevo: no se crea nada
        $falso->map(['id' => 'g-9', 'name' => 'Nueva Persona', 'email' => 'nueva@gmail.com', 'avatar' => null]);
        $tenants = DB::table('tenants')->count();
        $this->get('/auth/google/callback')->assertRedirect(route('login'))->assertSessionHasErrors('email');
        $this->assertSame($tenants, DB::table('tenants')->count());
        $this->assertFalse(User::where('email', 'nueva@gmail.com')->exists());
        $this->assertGuest();

        // Usuario existente: entra normalmente
        $vendedor = User::where('email', 'vendedor@gestionahub.pe')->firstOrFail();
        $falso->map(['id' => 'g-10', 'name' => $vendedor->name, 'email' => $vendedor->email, 'avatar' => null]);
        $this->get('/auth/google/callback')->assertRedirect();
        $this->assertAuthenticatedAs($vendedor);
    }

    public function test_el_superadmin_ve_el_formulario_con_aviso_cuando_esta_cerrado(): void
    {
        $this->actingAs($this->super)->get('/registro')->assertOk()->assertDontSee('El registro está cerrado');
        $this->cerrarRegistro();
        $this->actingAs($this->super)->get('/registro')->assertOk()
            ->assertSee('El registro está cerrado:')->assertSee('los visitantes ven un aviso en lugar del formulario.')
            ->assertSee('name="nombre_negocio"', false);
    }

    public function test_los_botones_de_la_landing_van_al_contacto_con_el_registro_cerrado(): void
    {
        $this->get('/landing')->assertOk()->assertSee('href="' . route('registro') . '"', false);

        $this->cerrarRegistro();
        $html = $this->get('/landing')->assertOk()->getContent();
        $this->assertStringNotContainsString('href="' . route('registro') . '"', $html);
        $this->assertStringNotContainsString(route('registro') . '?plan=', $html);
        $this->assertStringContainsString('href="' . route('landing') . '#contacto"', $html);

        $this->get('/blog/' . LandingContenido::blogEjemplo()[0]['slug'])->assertOk()
            ->assertDontSee('href="' . route('registro') . '"', false)->assertSee('href="' . route('landing') . '#contacto"', false);
    }

    public function test_un_reclamo_nuevo_envia_aviso_por_correo(): void
    {
        config(['mail.default' => 'array']);
        Plataforma::guardar(['portal.reclamos_correo' => 'reclamos@ejemplo.pe']);

        $this->post('/landing/reclamaciones', [
            'tipo' => 'queja', 'nombre' => 'Pedro Ruiz', 'documento_tipo' => 'DNI', 'documento' => '12345678',
            'email' => 'pedro@correo.pe', 'detalle' => 'Me atendieron mal.',
        ])->assertRedirect();

        $r = LibroReclamacion::firstOrFail();
        $mensajes = app('mail.manager')->mailer('array')->getSymfonyTransport()->messages();
        $this->assertCount(1, $mensajes);
        $correo = $mensajes[0]->getOriginalMessage();
        $this->assertSame('reclamos@ejemplo.pe', $correo->getTo()[0]->getAddress());
        $this->assertSame("Nuevo reclamo {$r->numero} en el Libro de Reclamaciones", $correo->getSubject());
        $this->assertStringContainsString('Pedro Ruiz', $correo->getTextBody());
        $this->assertStringContainsString($r->plazo()->format('d/m/Y'), $correo->getTextBody());

        // Sin correo del portal se usa el de la plataforma; sin ninguno no se envía nada
        Plataforma::guardar(['portal.reclamos_correo' => '', 'plataforma.correo' => '']);
        $this->post('/landing/reclamaciones', [
            'tipo' => 'reclamo', 'nombre' => 'Sin aviso', 'documento_tipo' => 'DNI', 'documento' => '87654321',
            'email' => 'x@correo.pe', 'detalle' => 'Prueba.',
        ])->assertRedirect();
        $this->assertCount(1, app('mail.manager')->mailer('array')->getSymfonyTransport()->messages());
        $this->assertSame(2, LibroReclamacion::count());
    }

    public function test_lista_detalle_y_respuesta_de_reclamaciones(): void
    {
        $viejo = $this->reclamo(['nombre' => 'Carla Vencida']);
        $viejo->forceFill(['created_at' => now()->subDays(40)])->save();
        $nuevo = $this->reclamo(['nombre' => 'Diego Nuevo', 'tipo' => 'queja', 'documento' => '11112222']);

        $this->actingAs($this->super)->get('/superadmin/reclamaciones')->assertOk()
            ->assertSee('Carla Vencida')->assertSee('Diego Nuevo')->assertSee('Vencido')->assertSee('30 días')
            ->assertSee(route('superadmin.configuracion', ['tab' => 'portal']), false);
        $this->actingAs($this->super)->get('/superadmin/reclamaciones?q=11112222')->assertOk()->assertSee('Diego Nuevo')->assertDontSee('Carla Vencida');
        $this->actingAs($this->super)->get('/superadmin/reclamaciones?tipo=queja')->assertOk()->assertSee('Diego Nuevo')->assertDontSee('Carla Vencida');
        $this->actingAs($this->super)->get('/superadmin/configuracion?tab=portal')->assertOk()->assertSee('Fuera de plazo');

        $this->actingAs($this->super)->get('/superadmin/reclamaciones/' . $nuevo->id)->assertOk()
            ->assertSee($nuevo->numero)->assertSee('No llegó mi pedido.')->assertSee('11112222');

        // Respondido exige respuesta
        $this->actingAs($this->super)->patch('/superadmin/reclamaciones/' . $nuevo->id, ['estado' => 'respondido', 'respuesta' => ''])
            ->assertSessionHasErrors('respuesta');
        $this->actingAs($this->super)->patch('/superadmin/reclamaciones/' . $nuevo->id, ['estado' => 'otro'])->assertSessionHasErrors('estado');

        $this->actingAs($this->super)->patch('/superadmin/reclamaciones/' . $nuevo->id, ['estado' => 'en_proceso'])
            ->assertRedirect('/superadmin/reclamaciones/' . $nuevo->id)->assertSessionHasNoErrors();
        $this->assertSame('en_proceso', $nuevo->fresh()->estado());

        $this->actingAs($this->super)->patch('/superadmin/reclamaciones/' . $nuevo->id, ['estado' => 'respondido', 'respuesta' => 'Le devolvimos el dinero.'])
            ->assertSessionHasNoErrors();
        $g = $nuevo->fresh()->gestion;
        $this->assertSame('respondido', $g->estado);
        $this->assertSame('Le devolvimos el dinero.', $g->respuesta);
        $this->assertNotNull($g->respondido_at);
        $this->assertSame($this->super->id, $g->user_id);
        $this->assertSame(1, DB::table('libro_reclamaciones_gestion')->count());

        $this->actingAs($this->super)->get('/superadmin/reclamaciones?estado=respondido')->assertOk()->assertSee('Diego Nuevo')->assertDontSee('Carla Vencida');
        $this->actingAs($this->super)->get('/superadmin/reclamaciones?estado=pendiente')->assertOk()->assertSee('Carla Vencida')->assertDontSee('Diego Nuevo');
        $this->actingAs($this->super)->get('/superadmin/reclamaciones/999999')->assertNotFound();
    }

    public function test_fuera_de_plazo_usa_dias_calendario_igual_que_la_fila(): void
    {
        $this->travelTo(now()->setDate(2026, 12, 10)->setTime(15, 0));
        $hoy = $this->reclamo(['nombre' => 'Vence Hoy']);
        $hoy->forceFill(['created_at' => now()->setDate(2026, 11, 10)->setTime(10, 0)])->save();

        $this->assertSame(0, $hoy->fresh()->diasRestantes());
        $this->assertFalse($hoy->fresh()->vencido());
        $this->assertSame(0, LibroReclamacion::vencidos()->count());

        $this->travelTo(now()->setDate(2026, 12, 11)->setTime(8, 0));
        $this->assertTrue($hoy->fresh()->vencido());
        $this->assertSame(1, LibroReclamacion::vencidos()->count());
    }

    public function test_solo_el_superadmin_ve_las_reclamaciones(): void
    {
        $r = $this->reclamo();
        $vendedor = User::where('email', 'vendedor@gestionahub.pe')->firstOrFail();
        $this->actingAs($vendedor)->get('/superadmin/reclamaciones')->assertForbidden();
        $this->actingAs($vendedor)->get('/superadmin/reclamaciones/' . $r->id)->assertForbidden();
        $this->actingAs($vendedor)->patch('/superadmin/reclamaciones/' . $r->id, ['estado' => 'respondido', 'respuesta' => 'x'])->assertForbidden();
        $this->actingAs($vendedor)->post('/superadmin/configuracion/portal', ['registro_abierto' => '0'])->assertForbidden();
        $this->assertNull($r->fresh()->gestion);
        $this->assertTrue(Plataforma::registroAbierto());
    }

    public function test_el_ruc_sale_de_configuracion_con_respaldo_en_la_landing(): void
    {
        LandingContenido::guardar('empresa', ['razon_social' => 'Intelecta Lab S.A.C.', 'ruc' => '20111111111']);
        $this->assertSame('20111111111', Plataforma::ruc());
        $this->actingAs($this->super)->get('/superadmin/configuracion?tab=negocio')->assertOk()->assertSee('value="20111111111"', false);

        Plataforma::guardar(['plataforma.ruc' => '20622222222']);
        $this->assertSame('20622222222', Plataforma::ruc());
        auth()->logout();
        $this->get('/landing')->assertOk()->assertSee('RUC 20622222222')->assertDontSee('20111111111');
    }

    public function test_el_editor_de_la_landing_no_borra_los_datos_de_la_empresa(): void
    {
        LandingContenido::guardar('empresa', [
            'razon_social' => 'Intelecta Lab S.A.C.', 'ruc' => '20111111111', 'whatsapp' => '51987654321',
            'video_url' => 'https://youtube.com/watch?v=demo', 'terminos_url' => 'https://ejemplo.pe/t', 'privacidad_url' => 'https://ejemplo.pe/p',
        ]);
        $base = ['hero_titulo' => 'Hola', 'hero_subtitulo' => 'Sub', 'hero_cta' => 'Probar', 'pie_texto' => '© GH',
            'beneficio' => array_fill(0, 3, ['titulo' => 'T', 'texto' => 'X'])];

        // Formulario de SEO y analítica: no manda los datos de la empresa
        $this->actingAs($this->super)->post('/superadmin/landing', $base + ['gtm_id' => 'GTM-ABC123'])->assertSessionHasNoErrors();
        $emp = LandingContenido::todo()['empresa'];
        $this->assertSame('Intelecta Lab S.A.C.', $emp['razon_social']);
        $this->assertSame('51987654321', $emp['whatsapp']);
        $this->assertSame('https://ejemplo.pe/p', $emp['privacidad_url']);
        $this->assertSame('20111111111', $emp['ruc']);

        // Formulario de textos: cambia lo que llega; el RUC ya no se valida ni se escribe aquí
        $this->actingAs($this->super)->post('/superadmin/landing', $base + [
            'razon_social' => 'Otra S.A.C.', 'ruc' => '123', 'whatsapp' => '+51 900 111 222', 'video_url' => '', 'terminos_url' => '', 'privacidad_url' => '',
        ])->assertSessionHasNoErrors();
        $emp = LandingContenido::todo()['empresa'];
        $this->assertSame('Otra S.A.C.', $emp['razon_social']);
        $this->assertSame('51900111222', $emp['whatsapp']);
        $this->assertSame('', $emp['privacidad_url']);
        $this->assertSame('20111111111', $emp['ruc']);

        $this->actingAs($this->super)->get('/superadmin/landing')->assertOk()
            ->assertSee('Se edita en Configuración general &gt; Negocio', false)->assertDontSee('name="ruc"', false);
    }
}
