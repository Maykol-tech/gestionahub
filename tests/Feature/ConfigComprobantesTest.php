<?php

namespace Tests\Feature;

use App\Models\ComprobanteElectronico;
use App\Models\Pedido;
use App\Models\PedidoItem;
use App\Models\SunatConfiguracion;
use App\Models\Tenant;
use App\Models\User;
use App\Support\Plataforma;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/** Configuración general > Comprobantes: valores por defecto, resumen por negocio y bloqueo de doble factura por pedido. */
class ConfigComprobantesTest extends TestCase
{
    use RefreshDatabase;

    private const TOKEN = 'tok_NUBEFACT_SECRETO_998877';

    private User $super;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->super = User::where('email', 'admin@gestionahub.pe')->firstOrFail();
    }

    private function negocio(string $nombre): Tenant
    {
        return Tenant::create(['nombre_negocio' => $nombre, 'email' => uniqid() . '@test.pe', 'estado' => 'activo']);
    }

    private function config(Tenant $t, string $ambiente, ?string $token = null, ?string $ruta = 'https://api.nubefact.test/x'): SunatConfiguracion
    {
        $c = new SunatConfiguracion(['ruta' => $ruta, 'serie_factura' => 'F002', 'serie_boleta' => 'B002', 'ambiente' => $ambiente, 'activo' => true]);
        $c->tenant_id = $t->id;
        if ($token !== null) {
            $c->guardarToken($token);
        }
        $c->save();

        return $c;
    }

    private function comprobante(Tenant $t, string $estado, int $numero, ?int $pedidoId = null, string $tipo = '03'): ComprobanteElectronico
    {
        return ComprobanteElectronico::withoutGlobalScopes()->create([
            'tenant_id' => $t->id, 'pedido_id' => $pedidoId, 'tipo' => $tipo, 'serie' => 'B001', 'numero' => $numero,
            'cliente_nombre' => 'Cliente Prueba', 'subtotal' => 10, 'igv' => 1.8, 'total' => 11.8,
            'estado' => $estado, 'aceptado' => $estado === 'aceptado',
        ]);
    }

    // ---------------- Pestaña y guardado ----------------

    public function test_la_pestana_muestra_formulario_y_resumen(): void
    {
        $this->actingAs($this->super)->get('/superadmin/configuracion?tab=comprobantes')->assertOk()
            ->assertSeeInOrder(['Consultas externas', 'Comprobantes', 'Respaldos y Mantenimiento'])
            ->assertSee('Valores para negocios nuevos')->assertSee('name="ambiente_defecto"', false)
            ->assertSee('value="F001"', false)->assertSee('value="B001"', false)
            ->assertSee('Facturación por negocio')->assertSee('Sin configurar')
            ->assertSee('Cada negocio configura su propio emisor');
    }

    public function test_guarda_los_valores_por_defecto_y_valida(): void
    {
        $this->actingAs($this->super)->post('/superadmin/configuracion/comprobantes', [
            'ambiente_defecto' => 'demo', 'serie_factura_defecto' => 'f00a', 'serie_boleta_defecto' => ' b010 ',
        ])->assertRedirect('/superadmin/configuracion?tab=comprobantes')->assertSessionHasNoErrors();

        $this->assertSame('demo', Plataforma::get('comprobantes.ambiente_defecto'));
        $this->assertSame('F00A', Plataforma::get('comprobantes.serie_factura_defecto'));
        $this->assertSame('B010', Plataforma::get('comprobantes.serie_boleta_defecto'));

        foreach ([
            ['ambiente_defecto' => 'real', 'serie_factura_defecto' => 'F001', 'serie_boleta_defecto' => 'B001'],
            ['ambiente_defecto' => 'demo', 'serie_factura_defecto' => 'B001', 'serie_boleta_defecto' => 'B001'],
            ['ambiente_defecto' => 'demo', 'serie_factura_defecto' => 'F001', 'serie_boleta_defecto' => 'B0011'],
            ['ambiente_defecto' => 'demo', 'serie_factura_defecto' => 'F-01', 'serie_boleta_defecto' => 'B001'],
        ] as $malo) {
            $this->actingAs($this->super)->post('/superadmin/configuracion/comprobantes', $malo)->assertSessionHasErrors();
        }
        // Nada inválido llegó a guardarse
        $this->assertSame('demo', Plataforma::get('comprobantes.ambiente_defecto'));
        $this->assertSame('F00A', Plataforma::get('comprobantes.serie_factura_defecto'));

        // Producción se permite, con aviso
        $this->actingAs($this->super)->post('/superadmin/configuracion/comprobantes', [
            'ambiente_defecto' => 'produccion', 'serie_factura_defecto' => 'F001', 'serie_boleta_defecto' => 'B001',
        ])->assertSessionHasNoErrors();
        $this->actingAs($this->super)->get('/superadmin/configuracion?tab=comprobantes')
            ->assertSee('van a SUNAT de verdad');
    }

    public function test_solo_el_superadmin_entra(): void
    {
        $vendedor = User::where('email', 'vendedor@gestionahub.pe')->firstOrFail();
        $this->actingAs($vendedor)->get('/superadmin/configuracion?tab=comprobantes')->assertForbidden();
        $this->actingAs($vendedor)->post('/superadmin/configuracion/comprobantes', [
            'ambiente_defecto' => 'produccion', 'serie_factura_defecto' => 'F009', 'serie_boleta_defecto' => 'B009',
        ])->assertForbidden();
        $this->assertSame('simulado', Plataforma::get('comprobantes.ambiente_defecto'));
    }

    // ---------------- Valores iniciales de un negocio ----------------

    public function test_negocio_nuevo_toma_los_valores_y_el_existente_no_cambia(): void
    {
        $viejo = $this->negocio('Negocio Viejo');
        $existente = $this->config($viejo, 'simulado');

        Plataforma::guardar([
            'comprobantes.ambiente_defecto' => 'demo',
            'comprobantes.serie_factura_defecto' => 'F777',
            'comprobantes.serie_boleta_defecto' => 'B777',
        ]);

        $nuevo = SunatConfiguracion::delNegocio($this->negocio('Negocio Nuevo')->id);
        $this->assertSame('demo', $nuevo->ambiente);
        $this->assertSame('F777', $nuevo->serie_factura);
        $this->assertSame('B777', $nuevo->serie_boleta);
        $this->assertTrue($nuevo->activo);

        $mismo = SunatConfiguracion::delNegocio($viejo->id);
        $this->assertSame($existente->id, $mismo->id);
        $this->assertSame('simulado', $mismo->fresh()->ambiente);
        $this->assertSame('F002', $mismo->fresh()->serie_factura);
        $this->assertSame('B002', $mismo->fresh()->serie_boleta);
    }

    public function test_formulario_del_negocio_sin_configuracion_parte_de_los_valores_por_defecto(): void
    {
        SunatConfiguracion::withoutGlobalScopes()->where('tenant_id', $this->super->tenant_id)->delete();
        Plataforma::guardar([
            'comprobantes.ambiente_defecto' => 'demo',
            'comprobantes.serie_factura_defecto' => 'F777',
            'comprobantes.serie_boleta_defecto' => 'B777',
        ]);

        $this->actingAs($this->super)->get(route('admin.comprobantes'))->assertOk()
            ->assertSee('value="F777"', false)->assertSee('value="B777"', false)
            ->assertSee("amb: 'demo'", false)
            ->assertDontSee('value="F001"', false)->assertDontSee('value="B001"', false);
    }

    public function test_valores_guardados_invalidos_usan_los_de_siempre(): void
    {
        Plataforma::guardar([
            'comprobantes.ambiente_defecto' => 'otro',
            'comprobantes.serie_factura_defecto' => 'X1',
            'comprobantes.serie_boleta_defecto' => null,
        ]);

        $c = SunatConfiguracion::delNegocio($this->negocio('Negocio Respaldo')->id);
        $this->assertSame('simulado', $c->ambiente);
        $this->assertSame('F001', $c->serie_factura);
        $this->assertSame('B001', $c->serie_boleta);
    }

    // ---------------- Resumen por negocio ----------------

    public function test_resumen_lista_todos_los_negocios_y_no_muestra_el_token(): void
    {
        $this->assertNotNull($this->super->tenant_id, 'El superadmin sembrado tiene tenant_id: el TenantScope no debe ocultar a los demás');

        $a = $this->negocio('Panaderia Alfa');
        $b = $this->negocio('Ferreteria Beta');
        $c = $this->negocio('Salon Gamma');
        $confA = $this->config($a, 'produccion', self::TOKEN);
        $this->config($b, 'produccion', null);
        $this->config($c, 'demo', self::TOKEN, null);

        $this->comprobante($a, 'aceptado', 1);
        $this->comprobante($a, 'aceptado', 2);
        $this->comprobante($a, 'error', 3);
        $this->comprobante($b, 'rechazado', 1);
        $viejo = $this->comprobante($b, 'aceptado', 2);
        $viejo->forceFill(['created_at' => now()->subMonthsNoOverflow(2)])->saveQuietly();

        $r = $this->actingAs($this->super)->get('/superadmin/configuracion?tab=comprobantes')->assertOk()
            ->assertSee('Panaderia Alfa')->assertSee('Ferreteria Beta')->assertSee('Salon Gamma')
            ->assertSee('Producción')->assertSee('Incompleto');

        $html = $r->getContent();
        $this->assertStringNotContainsString(self::TOKEN, $html);
        $this->assertStringNotContainsString((string) $confA->getRawOriginal('token'), $html);

        $filas = collect($r->viewData('comprobantes')['filas'])->keyBy('nombre');
        $this->assertSame(['aceptados' => 2, 'errores' => 1, 'rechazados' => 0], collect($filas['Panaderia Alfa'])->only('aceptados', 'errores', 'rechazados')->all());
        $this->assertSame(['aceptados' => 0, 'errores' => 0, 'rechazados' => 1], collect($filas['Ferreteria Beta'])->only('aceptados', 'errores', 'rechazados')->all());
        $this->assertTrue($filas['Panaderia Alfa']['token']);
        $this->assertFalse($filas['Panaderia Alfa']['incompleto']);
        $this->assertFalse($filas['Ferreteria Beta']['token']);
        $this->assertTrue($filas['Ferreteria Beta']['incompleto']);
        $this->assertFalse($filas['Salon Gamma']['incompleto'], 'Demo sin ruta no se marca: solo producción');
        foreach ($filas as $f) {
            $this->assertIsBool($f['token']);
        }

        $datos = $r->viewData('comprobantes');
        $this->assertSame(Tenant::count(), $datos['total']);
        $this->assertSame(2, $datos['produccion']);
        $this->assertSame(SunatConfiguracion::withoutGlobalScopes()->count(), $datos['configurados']);
        $this->assertSame(2, $datos['mes_aceptados']);
        $this->assertSame(2, $datos['mes_errores']);
    }

    // ---------------- Doble factura por pedido (corrección) ----------------

    private function adminConPedido(): array
    {
        foreach (['admin', 'vendedor', 'cajero', 'repartidor'] as $rol) {
            Role::firstOrCreate(['name' => $rol, 'guard_name' => 'web']);
        }
        $t = $this->negocio('Bodega Pedidos');
        $admin = User::create(['tenant_id' => $t->id, 'name' => 'Ana Admin', 'email' => uniqid() . '@test.pe', 'password' => 'Secreto123!']);
        $admin->assignRole('admin');
        $this->config($t, 'demo', 'token-prueba');
        $pedido = Pedido::withoutGlobalScopes()->create([
            'tenant_id' => $t->id, 'numero' => 'P-0001', 'canal' => 'manual', 'estado' => 'entregado', 'tipo' => 'recojo',
            'subtotal' => 20, 'total' => 20, 'metodo_pago' => 'efectivo', 'pagado' => true,
        ]);
        PedidoItem::withoutGlobalScopes()->create([
            'tenant_id' => $t->id, 'pedido_id' => $pedido->id, 'nombre' => 'Pan', 'cantidad' => 2, 'precio_unitario' => 10, 'precio_unit' => 10, 'subtotal' => 20,
        ]);

        return [$t, $admin, $pedido];
    }

    public function test_no_se_emite_dos_veces_el_mismo_pedido(): void
    {
        [$t, $admin, $pedido] = $this->adminConPedido();
        $this->comprobante($t, 'aceptado', 1, $pedido->id);
        Http::fake();

        $this->actingAs($admin)->from('/admin/comprobantes')
            ->post(route('admin.comprobantes.emitir', $pedido->id), ['tipo' => '03'])
            ->assertSessionHasErrors(['config' => 'El pedido ya tiene un comprobante aceptado.']);

        Http::assertNothingSent();
        $this->assertSame(1, ComprobanteElectronico::withoutGlobalScopes()->where('pedido_id', $pedido->id)->count());
    }

    public function test_pedido_con_comprobante_en_error_o_rechazado_se_puede_reemitir(): void
    {
        [$t, $admin, $pedido] = $this->adminConPedido();
        $this->comprobante($t, 'error', 1, $pedido->id);
        $this->comprobante($t, 'rechazado', 2, $pedido->id);
        Http::fake(['*' => Http::response(['aceptada_por_sunat' => true, 'sunat_description' => 'Aceptada'], 200)]);

        $this->actingAs($admin)->from('/admin/comprobantes')
            ->post(route('admin.comprobantes.emitir', $pedido->id), ['tipo' => '03'])
            ->assertSessionHasNoErrors()->assertSessionHas('ok');

        Http::assertSentCount(1);
        $this->assertSame(3, ComprobanteElectronico::withoutGlobalScopes()->where('pedido_id', $pedido->id)->count());
        $this->assertSame(1, ComprobanteElectronico::withoutGlobalScopes()->where('pedido_id', $pedido->id)->where('estado', 'aceptado')->count());

        // Ya aceptado: el siguiente intento se rechaza sin llamar a Nubefact
        $this->actingAs($admin)->from('/admin/comprobantes')
            ->post(route('admin.comprobantes.emitir', $pedido->id), ['tipo' => '03'])
            ->assertSessionHasErrors('config');
        Http::assertSentCount(1);
    }

    public function test_una_nota_de_credito_aceptada_no_bloquea_el_pedido(): void
    {
        [$t, $admin, $pedido] = $this->adminConPedido();
        $this->comprobante($t, 'aceptado', 1, $pedido->id, '07');
        Http::fake(['*' => Http::response(['aceptada_por_sunat' => true], 200)]);

        $this->actingAs($admin)->from('/admin/comprobantes')
            ->post(route('admin.comprobantes.emitir', $pedido->id), ['tipo' => '03'])
            ->assertSessionHasNoErrors();
        Http::assertSentCount(1);
    }
}
