<?php

namespace Tests\Feature;

use App\Models\Setting;
use App\Models\User;
use App\Support\ConsultaDocumento;
use App\Support\Plataforma;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** Configuración general > Consultas externas: token cifrado, endpoint de RUC/DNI y botón "Buscar". */
class ConfigConsultasTest extends TestCase
{
    use RefreshDatabase;

    private const TOKEN = 'tok_SECRETO_1234567890abcdef';

    private User $super;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->super = User::where('email', 'admin@gestionahub.pe')->firstOrFail();
        Http::preventStrayRequests();
    }

    private function configurar(string $proveedor = 'apisnet', bool $activo = true, string $token = self::TOKEN): void
    {
        Plataforma::guardar([
            'consultas.activo' => $activo,
            'consultas.proveedor' => $proveedor,
            'consultas.token_cifrado' => $token !== '' ? Crypt::encryptString($token) : '',
        ]);
    }

    private function crudo(): string
    {
        return (string) Setting::where('clave', 'consultas.token_cifrado')->value('valor');
    }

    // ---------------- Pestaña ----------------

    public function test_la_pestana_muestra_sus_secciones_y_proveedores(): void
    {
        $this->actingAs($this->super)->get('/superadmin/configuracion?tab=consultas')->assertOk()
            ->assertSeeInOrder(['Módulos', 'Consultas externas', 'Respaldos y Mantenimiento'])
            ->assertSee('Consulta de RUC y DNI')->assertSee('Probar consulta')
            ->assertSee('apis.net.pe')->assertSee('Decolecta')->assertSee('Factiliza')
            ->assertSee('Configurado: No')->assertSee('Falta el token del proveedor')
            ->assertSee('name="token"', false)->assertSee('type="password"', false)
            ->assertSee('consultas\\/documento', false);
    }

    public function test_guarda_activo_y_proveedor_con_token_cifrado(): void
    {
        $this->actingAs($this->super)->post('/superadmin/configuracion/consultas', [
            'activo' => '1', 'proveedor' => 'decolecta', 'token' => '  ' . self::TOKEN . '  ',
        ])->assertRedirect('/superadmin/configuracion?tab=consultas')->assertSessionHasNoErrors();

        $this->assertTrue(ConsultaDocumento::activo());
        $this->assertSame('decolecta', ConsultaDocumento::proveedor());
        $this->assertTrue(ConsultaDocumento::disponible());

        $crudo = $this->crudo();
        $this->assertNotSame('', $crudo);
        $this->assertStringNotContainsString(self::TOKEN, $crudo);
        $this->assertSame(self::TOKEN, Crypt::decryptString($crudo));

        // Ni el token ni el cifrado aparecen en la página
        $html = $this->actingAs($this->super)->get('/superadmin/configuracion?tab=consultas')->assertOk()->assertSee('Configurado: Sí')->getContent();
        $this->assertStringNotContainsString(self::TOKEN, $html);
        $this->assertStringNotContainsString($crudo, $html);
        // Tampoco en otras pestañas (la vista recibe todos los settings)
        foreach (['negocio', 'portal', 'respaldos'] as $tab) {
            $otra = $this->actingAs($this->super)->get('/superadmin/configuracion?tab=' . $tab)->getContent();
            $this->assertStringNotContainsString(self::TOKEN, $otra);
            $this->assertStringNotContainsString($crudo, $otra);
        }
    }

    public function test_token_en_blanco_conserva_y_quitar_token_lo_borra(): void
    {
        $this->configurar('apisnet');
        $antes = $this->crudo();

        $this->actingAs($this->super)->post('/superadmin/configuracion/consultas', [
            'activo' => '1', 'proveedor' => 'factiliza', 'token' => '',
        ])->assertSessionHasNoErrors();
        $this->assertSame($antes, $this->crudo());
        $this->assertSame('factiliza', ConsultaDocumento::proveedor());

        $this->actingAs($this->super)->post('/superadmin/configuracion/consultas', [
            'activo' => '0', 'proveedor' => 'factiliza', 'token' => '', 'quitar_token' => '1',
        ])->assertSessionHasNoErrors();
        $this->assertSame('', $this->crudo());
        $this->assertFalse(ConsultaDocumento::tokenConfigurado());
        $this->assertFalse(ConsultaDocumento::activo());
    }

    public function test_no_se_puede_activar_sin_token_ni_proveedor(): void
    {
        $this->actingAs($this->super)->post('/superadmin/configuracion/consultas', [
            'activo' => '1', 'proveedor' => 'apisnet', 'token' => '',
        ])->assertSessionHasErrors(['token' => 'Para activar la consulta, pega el token del proveedor.']);
        $this->assertFalse(ConsultaDocumento::activo());

        $this->actingAs($this->super)->post('/superadmin/configuracion/consultas', [
            'activo' => '1', 'proveedor' => '', 'token' => self::TOKEN,
        ])->assertSessionHasErrors('proveedor');

        $this->actingAs($this->super)->post('/superadmin/configuracion/consultas', [
            'activo' => '0', 'proveedor' => 'otro', 'token' => '',
        ])->assertSessionHasErrors('proveedor');

        // Quitar el token con la consulta encendida tampoco se permite
        $this->configurar('apisnet');
        $this->actingAs($this->super)->post('/superadmin/configuracion/consultas', [
            'activo' => '1', 'proveedor' => 'apisnet', 'quitar_token' => '1',
        ])->assertSessionHasErrors('token');
        $this->assertTrue(ConsultaDocumento::tokenConfigurado());
    }

    public function test_con_error_el_token_no_queda_en_la_sesion(): void
    {
        // Falla de reglas (falta proveedor) y falla posterior (activar sin token): ninguna guarda el token en old()
        $this->actingAs($this->super)->post('/superadmin/configuracion/consultas', [
            'activo' => '1', 'proveedor' => '', 'token' => self::TOKEN,
        ])->assertSessionHasErrors('proveedor')->assertSessionHasInput('activo');
        $this->assertArrayNotHasKey('token', (array) session('_old_input'));
        $this->assertStringNotContainsString(self::TOKEN, serialize(session()->all()));

        $this->actingAs($this->super)->post('/superadmin/configuracion/consultas', [
            'activo' => '1', 'proveedor' => 'apisnet', 'token' => str_repeat('a', 501),
        ])->assertSessionHasErrors('token');
        $this->assertArrayNotHasKey('token', (array) session('_old_input'));
        $this->assertSame('', $this->crudo());
    }

    public function test_negocio_suspendido_o_cancelado_no_consulta(): void
    {
        $this->configurar('apisnet');
        Http::fake(['*' => Http::response(['razonSocial' => 'BODEGA EL SOL S.A.C.'], 200)]);
        $vendedor = User::where('email', 'vendedor@gestionahub.pe')->firstOrFail();
        foreach (['suspendido', 'cancelado'] as $estado) {
            \App\Models\Tenant::withoutGlobalScopes()->whereKey($vendedor->tenant_id)->update(['estado' => $estado]);
            $this->actingAs($vendedor->fresh())->postJson(route('consultas.documento'), ['tipo' => 'ruc', 'numero' => '20123456789'])
                ->assertStatus(403)->assertJson(['ok' => false, 'message' => 'El negocio no está activo.']);
        }
        Http::assertNothingSent();

        // El superadmin consulta aunque su propio negocio esté suspendido
        \App\Models\Tenant::withoutGlobalScopes()->whereKey($this->super->tenant_id)->update(['estado' => 'suspendido']);
        $this->actingAs($this->super->fresh())->postJson(route('consultas.documento'), ['tipo' => 'ruc', 'numero' => '20123456789'])
            ->assertOk()->assertJsonPath('data.razon_social', 'BODEGA EL SOL S.A.C.');
    }

    public function test_solo_el_superadmin_guarda_la_configuracion(): void
    {
        $vendedor = User::where('email', 'vendedor@gestionahub.pe')->firstOrFail();
        $this->actingAs($vendedor)->post('/superadmin/configuracion/consultas', [
            'activo' => '0', 'proveedor' => 'apisnet', 'token' => 'x',
        ])->assertForbidden();
        $this->assertSame('', $this->crudo());
    }

    // ---------------- Endpoint ----------------

    public function test_endpoint_valida_formato(): void
    {
        $this->configurar();
        foreach ([['ruc', '123'], ['ruc', '30123456789'], ['ruc', '2012345678A'], ['dni', '1234567'], ['dni', '123456789'], ['otro', '12345678']] as [$tipo, $numero]) {
            $this->actingAs($this->super)->postJson(route('consultas.documento'), ['tipo' => $tipo, 'numero' => $numero])
                ->assertStatus(422)->assertJsonPath('ok', false);
        }
        Http::assertNothingSent();
    }

    public function test_endpoint_responde_403_si_esta_apagado_o_sin_token(): void
    {
        $this->actingAs($this->super)->postJson(route('consultas.documento'), ['tipo' => 'ruc', 'numero' => '20123456789'])
            ->assertStatus(403)->assertJson(['ok' => false, 'message' => 'La consulta de documentos no está activada.']);

        $this->configurar('apisnet', false);
        $this->actingAs($this->super)->postJson(route('consultas.documento'), ['tipo' => 'ruc', 'numero' => '20123456789'])->assertStatus(403);

        $this->configurar('apisnet', true, '');
        $this->actingAs($this->super)->postJson(route('consultas.documento'), ['tipo' => 'ruc', 'numero' => '20123456789'])->assertStatus(403);

        // Token que ya no se puede descifrar (p. ej. tras cambiar APP_KEY): se trata como no configurado
        Plataforma::guardar(['consultas.token_cifrado' => 'no-es-un-cifrado-valido', 'consultas.activo' => true]);
        $this->assertFalse(ConsultaDocumento::tokenConfigurado());
        $this->actingAs($this->super)->postJson(route('consultas.documento'), ['tipo' => 'ruc', 'numero' => '20123456789'])->assertStatus(403);
        Http::assertNothingSent();
    }

    public static function proveedores(): array
    {
        return [
            'apisnet ruc' => ['apisnet', 'ruc', '20123456789', 'api.apis.net.pe/v2/sunat/ruc?numero=20123456789',
                ['razonSocial' => 'BODEGA EL SOL S.A.C.', 'numeroDocumento' => '20123456789', 'estado' => 'ACTIVO', 'condicion' => 'HABIDO', 'direccion' => 'AV. LIMA 123 LIMA'],
                ['razon_social' => 'BODEGA EL SOL S.A.C.', 'direccion' => 'AV. LIMA 123 LIMA', 'estado' => 'ACTIVO', 'condicion' => 'HABIDO']],
            'apisnet dni' => ['apisnet', 'dni', '45678912', 'api.apis.net.pe/v2/reniec/dni?numero=45678912',
                ['nombres' => 'ANA MARIA', 'apellidoPaterno' => 'TORRES', 'apellidoMaterno' => 'DIAZ', 'numeroDocumento' => '45678912'],
                ['nombre' => 'ANA MARIA TORRES DIAZ']],
            'decolecta ruc' => ['decolecta', 'ruc', '10456789123', 'api.decolecta.com/v1/sunat/ruc?numero=10456789123',
                ['razon_social' => 'TORRES DIAZ ANA MARIA', 'numero_documento' => '10456789123', 'estado' => 'ACTIVO', 'condicion' => 'HABIDO', 'direccion' => '-'],
                ['razon_social' => 'TORRES DIAZ ANA MARIA', 'direccion' => null, 'estado' => 'ACTIVO']],
            'decolecta dni' => ['decolecta', 'dni', '45678912', 'api.decolecta.com/v1/reniec/dni?numero=45678912',
                ['first_name' => 'ANA MARIA', 'first_last_name' => 'TORRES', 'second_last_name' => 'DIAZ', 'full_name' => 'TORRES DIAZ ANA MARIA', 'document_number' => '45678912'],
                ['nombre' => 'ANA MARIA TORRES DIAZ']],
            'factiliza ruc' => ['factiliza', 'ruc', '20601234567', 'api.factiliza.com/v1/ruc/info/20601234567',
                ['success' => true, 'data' => ['numero' => '20601234567', 'nombre_o_razon_social' => 'FERRETERIA CENTRAL E.I.R.L.', 'estado' => 'ACTIVO', 'condicion' => 'HABIDO', 'direccion' => 'JR. UNION 456']],
                ['razon_social' => 'FERRETERIA CENTRAL E.I.R.L.', 'direccion' => 'JR. UNION 456']],
            'factiliza dni' => ['factiliza', 'dni', '45678912', 'api.factiliza.com/v1/dni/info/45678912',
                ['success' => true, 'data' => ['numero' => '45678912', 'nombres' => 'ANA MARIA', 'apellido_paterno' => 'TORRES', 'apellido_materno' => 'DIAZ', 'nombre_completo' => 'TORRES DIAZ, ANA MARIA']],
                ['nombre' => 'ANA MARIA TORRES DIAZ']],
        ];
    }

    #[DataProvider('proveedores')]
    public function test_endpoint_normaliza_cada_proveedor(string $proveedor, string $tipo, string $numero, string $url, array $respuesta, array $esperado): void
    {
        $this->configurar($proveedor);
        Http::fake(['*' => Http::response($respuesta, 200)]);

        $r = $this->actingAs($this->super)->postJson(route('consultas.documento'), ['tipo' => $tipo, 'numero' => $numero])
            ->assertOk()->assertJsonPath('ok', true)
            ->assertJsonPath('data.tipo', $tipo)->assertJsonPath('data.documento', $numero);
        foreach ($esperado as $campo => $valor) {
            $r->assertJsonPath('data.' . $campo, $valor);
        }
        $this->assertStringNotContainsString(self::TOKEN, $r->getContent());

        Http::assertSent(fn (HttpRequest $req) => str_contains($req->url(), $url)
            && $req->hasHeader('Authorization', 'Bearer ' . self::TOKEN));
        Http::assertSentCount(1);

        // RUC: la segunda consulta sale de la caché. DNI: dato personal, no se guarda y vuelve a consultar.
        $this->actingAs($this->super)->postJson(route('consultas.documento'), ['tipo' => $tipo, 'numero' => $numero])->assertOk();
        Http::assertSentCount($tipo === 'ruc' ? 1 : 2);
    }

    public function test_el_dni_no_se_guarda_en_cache_y_el_ruc_si(): void
    {
        $this->configurar('apisnet');
        Http::fake([
            '*reniec*' => Http::response(['nombres' => 'ANA', 'apellidoPaterno' => 'PEREZ', 'apellidoMaterno' => 'DIAZ', 'numeroDocumento' => '12345678'], 200),
            '*sunat*' => Http::response(['razonSocial' => 'EMPRESA SAC', 'numeroDocumento' => '20123456789'], 200),
        ]);

        $this->assertNotNull(ConsultaDocumento::consultarDni('12345678'));
        $this->assertNotNull(ConsultaDocumento::consultarRuc('20123456789'));

        $this->assertFalse(\Illuminate\Support\Facades\Cache::has('consulta_documento_apisnet_dni_12345678'));
        $this->assertTrue(\Illuminate\Support\Facades\Cache::has('consulta_documento_apisnet_ruc_20123456789'));
    }

    public function test_error_500_del_proveedor_es_falla_controlada_y_no_registra_el_token(): void
    {
        $this->configurar('apisnet');
        Log::spy();
        Http::fake(['*' => Http::response(['message' => 'error'], 500)]);

        $r = $this->actingAs($this->super)->postJson(route('consultas.documento'), ['tipo' => 'ruc', 'numero' => '20123456789'])
            ->assertStatus(404)->assertJson(['ok' => false, 'message' => 'No se encontró el documento o el servicio no respondió.']);
        $this->assertStringNotContainsString(self::TOKEN, $r->getContent());

        Log::shouldHaveReceived('warning')->once();
        Log::shouldNotHaveReceived('warning', [\Mockery::on(fn ($m) => str_contains((string) $m, self::TOKEN)), \Mockery::any()]);
        Log::shouldNotHaveReceived('warning', [\Mockery::any(), \Mockery::on(fn ($ctx) => str_contains((string) json_encode($ctx), self::TOKEN))]);
    }

    public function test_sin_conexion_con_el_proveedor_es_falla_controlada(): void
    {
        $this->configurar('decolecta');
        Log::spy();
        Http::fake(fn () => throw new ConnectionException('Connection timed out'));

        $r = $this->actingAs($this->super)->postJson(route('consultas.documento'), ['tipo' => 'dni', 'numero' => '45678912'])
            ->assertStatus(404)->assertJsonPath('ok', false);
        $this->assertStringNotContainsString(self::TOKEN, $r->getContent());
        Log::shouldHaveReceived('warning')->once();
        Log::shouldNotHaveReceived('warning', [\Mockery::any(), \Mockery::on(fn ($ctx) => str_contains((string) json_encode($ctx), self::TOKEN))]);
    }

    public function test_success_false_es_no_encontrado(): void
    {
        $this->configurar('factiliza');
        Http::fake(['*' => Http::response(['success' => false, 'message' => 'No encontrado'], 200)]);
        $this->actingAs($this->super)->postJson(route('consultas.documento'), ['tipo' => 'ruc', 'numero' => '20123456789'])->assertStatus(404);
    }

    public function test_404_del_proveedor_es_no_encontrado_sin_aviso_en_el_log(): void
    {
        $this->configurar('apisnet');
        Log::spy();
        Http::fake(['*' => Http::response(['message' => 'not found'], 404)]);
        $this->assertNull(ConsultaDocumento::consultarDni('45678912'));
        Log::shouldNotHaveReceived('warning');
    }

    public function test_sin_sesion_no_consulta_y_los_roles_del_negocio_si(): void
    {
        $this->configurar('apisnet');
        $this->postJson(route('consultas.documento'), ['tipo' => 'ruc', 'numero' => '20123456789'])->assertStatus(401);
        $this->post(route('consultas.documento'), ['tipo' => 'ruc', 'numero' => '20123456789'])->assertRedirect();

        Http::fake(['*' => Http::response(['razonSocial' => 'BODEGA EL SOL S.A.C.'], 200)]);
        foreach (['vendedor@gestionahub.pe', 'cajero@gestionahub.pe'] as $correo) {
            $u = User::where('email', $correo)->firstOrFail();
            $this->actingAs($u)->postJson(route('consultas.documento'), ['tipo' => 'ruc', 'numero' => '20123456789'])
                ->assertOk()->assertJsonPath('data.razon_social', 'BODEGA EL SOL S.A.C.');
        }
    }

    // ---------------- Botón "Buscar" ----------------

    public function test_el_boton_buscar_aparece_solo_si_esta_activo_y_configurado(): void
    {
        $paginas = [route('admin.clientes'), route('admin.comprobantes'), '/superadmin/configuracion?tab=negocio'];

        foreach ($paginas as $url) {
            $this->actingAs($this->super)->get($url)->assertOk()->assertDontSee('data-buscar-doc', false)->assertDontSee('ghBuscarDocumento', false);
        }

        // Activo pero sin token: tampoco
        $this->configurar('apisnet', true, '');
        foreach ($paginas as $url) {
            $this->actingAs($this->super)->get($url)->assertOk()->assertDontSee('data-buscar-doc', false);
        }

        $this->configurar('apisnet');
        foreach ($paginas as $url) {
            $html = $this->actingAs($this->super)->get($url)->assertOk()
                ->assertSee('data-buscar-doc', false)->assertSee('ghBuscarDocumento', false)
                ->assertSee('consultas\\/documento', false)->getContent();
            $this->assertStringNotContainsString(self::TOKEN, $html);
        }
        $this->actingAs($this->super)->get(route('admin.clientes'))->assertSee('data-fill-nombre="#cli-nombre"', false);
        $this->actingAs($this->super)->get(route('admin.comprobantes'))->assertSee(':data-fill-direccion="tipo === \'01\' ? \'input[name=direccion]\' : \'\'"', false)
            ->assertSee(':disabled="tipo !== \'01\'"', false); // en boleta la dirección no se llena ni se envía
        $this->actingAs($this->super)->get('/superadmin/configuracion?tab=negocio')->assertSee('data-fill-nombre="#nombre"', false);
    }
}
