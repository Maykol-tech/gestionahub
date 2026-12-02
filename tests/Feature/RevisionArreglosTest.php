<?php

namespace Tests\Feature;

use App\Models\AperturaCaja;
use App\Models\CrmCliente;
use App\Models\FormaEntrega;
use App\Models\Pedido;
use App\Models\Producto;
use App\Models\ProductoVariante;
use App\Models\Tenant;
use App\Models\User;
use App\Models\VentaPos;
use App\Models\WhatsappMensaje;
use App\Support\Caja;
use App\Support\Cupones;
use App\Support\Horarios;
use App\Support\Hoy;
use App\Support\Prueba;
use App\Support\TiendaPedido;
use Database\Seeders\GestionaHubSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/** Arreglos de la revisión: aislamiento, vencimiento de planes, hora de Lima, stock, roles y enlaces firmados. */
class RevisionArreglosTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        foreach (['superadmin', 'admin', 'vendedor', 'cajero'] as $rol) {
            Role::firstOrCreate(['name' => $rol, 'guard_name' => 'web']);
        }
    }

    private function negocio(array $datos = [], ?string $slug = null): Tenant
    {
        $t = Tenant::create($datos + ['nombre_negocio' => 'Bodega ' . uniqid(), 'email' => uniqid() . '@test.pe', 'estado' => 'activo']);
        if ($slug) {
            $t->slug = $slug;
            $t->save();
        }

        return $t;
    }

    private function usuario(Tenant $t, string $rol = 'admin'): User
    {
        $u = User::create(['tenant_id' => $t->id, 'name' => ucfirst($rol), 'email' => uniqid() . '@test.pe', 'password' => 'Secreto123!']);
        $u->assignRole($rol);

        return $u;
    }

    private function suscripcion(Tenant $t, Carbon $vence, string $estado = 'activa'): void
    {
        $plan = DB::table('planes_saas')->insertGetId(['nombre' => 'Negocio', 'slug' => 'negocio-' . uniqid(), 'precio_mensual' => 89, 'precio_anual' => 890,
            'max_usuarios' => 5, 'max_sucursales' => 1, 'activo' => true]);
        DB::table('suscripciones_saas')->insert(['tenant_id' => $t->id, 'plan_id' => $plan, 'ciclo' => 'mensual', 'monto' => 89, 'pasarela' => 'manual',
            'estado' => $estado, 'vence_at' => $vence, 'inicio_at' => $vence->copy()->subMonth(), 'created_at' => now(), 'updated_at' => now()]);
    }

    // 1) Bandeja de WhatsApp: un negocio no ve los mensajes de otro con el mismo cliente

    public function test_bandeja_whatsapp_solo_muestra_mensajes_del_negocio(): void
    {
        $a = $this->negocio();
        $b = $this->negocio();
        WhatsappMensaje::withoutGlobalScopes()->create(['tenant_id' => $a->id, 'direccion' => 'entrante', 'telefono' => '51987654321', 'tipo' => 'texto', 'texto' => 'Mensaje para A', 'estado' => 'recibido']);
        WhatsappMensaje::withoutGlobalScopes()->create(['tenant_id' => $b->id, 'direccion' => 'saliente', 'telefono' => '51987654321', 'tipo' => 'texto', 'texto' => 'Direccion secreta de B', 'estado' => 'enviado']);

        $this->actingAs($this->usuario($a))->get(route('admin.whatsapp.inbox', ['telefono' => '51987654321']))
            ->assertOk()->assertSee('Mensaje para A')->assertDontSee('Direccion secreta de B');

        // El modelo también filtra por negocio
        $this->assertSame(['Mensaje para A'], WhatsappMensaje::query()->pluck('texto')->all());
    }

    // 2) Plan pagado con Yape/Plin/transferencia vence; demo y extendidos a mano no

    public function test_plan_manual_vencido_pasa_a_solo_lectura_despues_de_la_gracia(): void
    {
        $vencio = now()->subDays(Prueba::GRACIA + 1);
        $t = $this->negocio(['suscripcion_hasta' => $vencio]);
        $this->suscripcion($t, $vencio); // sigue "activa": nadie la marcó como vencida

        $estado = Prueba::de($t->fresh());
        $this->assertTrue($estado['solo_lectura']);
        $this->assertSame('pago', $estado['motivo']);

        // Y el panel realmente no deja guardar
        $this->actingAs($this->usuario($t))->postJson(route('admin.tienda.cupones.guardar'), ['codigo' => 'X'])->assertStatus(402);
    }

    public function test_dentro_de_la_gracia_sigue_activo(): void
    {
        $vence = now()->subDays(Prueba::GRACIA - 1);
        $t = $this->negocio(['suscripcion_hasta' => $vence]);
        $this->suscripcion($t, $vence);

        $this->assertFalse(Prueba::de($t->fresh())['solo_lectura']);
    }

    public function test_extension_manual_del_superadmin_gana_sobre_la_suscripcion_vencida(): void
    {
        // La suscripción venció hace un mes, pero el superadmin extendió hasta dentro de 20 días
        $t = $this->negocio(['suscripcion_hasta' => now()->addDays(20)]);
        $this->suscripcion($t, now()->subMonth(), 'vencida');

        $estado = Prueba::de($t->fresh());
        $this->assertFalse($estado['solo_lectura']);
        $this->assertSame(now()->addDays(20)->toDateString(), Prueba::finPagado($t->fresh())->toDateString());
    }

    public function test_negocio_activo_sin_fechas_no_queda_en_solo_lectura(): void
    {
        // Activado a mano por el superadmin (sin suscripción ni suscripcion_hasta)
        $this->assertFalse(Prueba::de($this->negocio()->fresh())['solo_lectura']);
    }

    public function test_negocio_demo_del_seeder_no_queda_en_solo_lectura(): void
    {
        $this->seed(GestionaHubSeeder::class);
        $demo = Tenant::find(1);

        $this->assertFalse(Prueba::de($demo)['solo_lectura']);

        // Si el superadmin lo pasa a "activo" (sin pago registrado), tampoco
        DB::table('tenants')->where('id', 1)->update(['estado' => 'activo']);
        Prueba::limpiarCache();
        $this->assertFalse(Prueba::de(Tenant::find(1))['solo_lectura']);
    }

    // 12) Extender suscripción desde el superadmin

    public function test_superadmin_extiende_suscripcion_y_quita_el_solo_lectura(): void
    {
        $super = $this->usuario($this->negocio(), 'superadmin');
        $super->forceFill(['tenant_id' => null])->save();

        // Venció hace 10 días (fecha guardada como texto, como la deja el registro)
        $t = $this->negocio(['estado' => 'activo']);
        DB::table('tenants')->where('id', $t->id)->update(['suscripcion_hasta' => now()->subDays(10)->toDateString()]);
        $this->assertTrue(Prueba::de($t->fresh())['solo_lectura']);

        $this->actingAs($super)->postJson(route('superadmin.negocios.extender', $t->id), ['dias' => 30])->assertOk()->assertJsonPath('success', true);
        $this->assertSame(now()->addDays(30)->toDateString(), Carbon::parse(DB::table('tenants')->where('id', $t->id)->value('suscripcion_hasta'))->toDateString());
        $this->assertFalse(Prueba::de($t->fresh())['solo_lectura']);

        // Con días pagados, se suma desde esa fecha
        $this->actingAs($super)->postJson(route('superadmin.negocios.extender', $t->id), ['dias' => 15])->assertOk();
        $this->assertSame(now()->addDays(45)->toDateString(), $t->fresh()->suscripcion_hasta->toDateString());
    }

    public function test_extender_un_negocio_en_prueba_lo_activa(): void
    {
        $super = $this->usuario($this->negocio(), 'superadmin');
        $super->forceFill(['tenant_id' => null])->save();
        $t = $this->negocio(['estado' => 'trial', 'trial_ends_at' => now()->subDay()]);
        DB::table('tenants')->where('id', $t->id)->update(['suscripcion_hasta' => now()->subDay()->toDateString()]);

        $this->actingAs($super)->postJson(route('superadmin.negocios.extender', $t->id), ['dias' => 7])->assertOk();
        $this->assertSame('activo', $t->fresh()->estado);
        $this->assertFalse(Prueba::de($t->fresh())['solo_lectura']);
    }

    // 3) "Hoy" se cuenta en hora de Lima

    public function test_hoy_convierte_el_dia_de_lima_a_rango_utc(): void
    {
        [$inicio, $fin] = Hoy::rango('2026-12-02');
        $this->assertSame('2026-12-02 05:00:00', $inicio->format('Y-m-d H:i:s'));
        $this->assertSame('2026-12-03 04:59:59', $fin->format('Y-m-d H:i:s'));
        $this->assertSame('UTC', $inicio->getTimezone()->getName());

        $this->travelTo(Carbon::parse('2026-12-03 02:30', 'UTC')); // 21:30 del 2 en Lima
        $this->assertSame('2026-12-02', Hoy::fecha());
        $this->assertSame('2026-12-02 21:30', Hoy::local(now())->format('Y-m-d H:i'));
    }

    public function test_caja_de_la_noche_sigue_abierta_y_cuenta_las_ventas_en_su_dia(): void
    {
        $t = $this->negocio();
        // 21:30 en Lima del 2 de diciembre = 02:30 UTC del 3
        $this->travelTo(Carbon::parse('2026-12-02 21:30', 'America/Lima'));
        AperturaCaja::withoutGlobalScopes()->create(['tenant_id' => $t->id, 'fecha' => '2026-12-02', 'monto_inicial' => 100, 'abierto_por' => 'Ana']);

        $this->assertSame('abierta', Caja::estado());

        VentaPos::withoutGlobalScopes()->create(['tenant_id' => $t->id, 'numero' => 'V-1', 'subtotal' => 30, 'total' => 30, 'metodo_pago' => 'efectivo', 'items' => []]);
        Pedido::withoutGlobalScopes()->create(['tenant_id' => $t->id, 'numero' => 'P-0001', 'canal' => 'local', 'estado' => 'entregado', 'tipo' => 'recojo',
            'subtotal' => 20, 'total' => 20, 'metodo_pago' => 'yape', 'pagado' => true]);

        $dia2 = Caja::resumen(Carbon::parse('2026-12-02'));
        $this->assertSame(30.0, $dia2['ventas_efectivo']);
        $this->assertSame(20.0, $dia2['ventas_digitales']);
        $this->assertSame(0, Caja::resumen(Carbon::parse('2026-12-03'))['pedidos']);
    }

    public function test_horario_de_atencion_y_cupones_usan_hora_de_lima(): void
    {
        // 15:00 en Lima (20:00 UTC): abierto con el horario por defecto 9 a 19
        $this->travelTo(Carbon::parse('2026-12-02 15:00', 'America/Lima'));
        $this->assertTrue(Horarios::abiertoAhora(null));
        // 07:00 en Lima (12:00 UTC): todavía cerrado
        $this->travelTo(Carbon::parse('2026-12-02 07:00', 'America/Lima'));
        $this->assertFalse(Horarios::abiertoAhora(null));

        // Cupón que vence el 2: sigue valiendo a las 21:30 del 2 en Lima (ya es 3 en UTC)
        $t = $this->negocio();
        DB::table('cupones_tienda')->insert(['tenant_id' => $t->id, 'codigo' => 'NOCHE', 'tipo' => 'monto', 'valor' => 5, 'minimo' => 0, 'usos' => 0, 'vence' => '2026-12-02', 'activo' => true]);
        $this->travelTo(Carbon::parse('2026-12-02 21:30', 'America/Lima'));
        [$descuento] = Cupones::aplicar($t->id, 'NOCHE', 50);
        $this->assertSame(5.0, (float) $descuento);
        $this->travelTo(Carbon::parse('2026-12-03 00:10', 'America/Lima'));
        $this->expectException(\Illuminate\Validation\ValidationException::class);
        Cupones::aplicar($t->id, 'NOCHE', 50);
    }

    // 4) Tienda: el mismo producto en varias líneas no supera el stock

    private function tienda(): array
    {
        $this->travelTo(Carbon::parse('2026-12-02 12:00', 'America/Lima'));
        $t = $this->negocio([], 'bodega-norte');
        $agua = Producto::withoutGlobalScopes()->create(['tenant_id' => $t->id, 'nombre' => 'Agua', 'slug' => 'agua', 'precio' => 5, 'stock' => 5, 'stock_minimo' => 0, 'activo' => true]);
        $recojo = FormaEntrega::withoutGlobalScopes()->create(['tenant_id' => $t->id, 'nombre' => 'Recojo', 'tipo' => 'recojo', 'costo' => 0, 'activa' => true, 'monto_minimo' => 0]);

        return [$t, $agua, $recojo];
    }

    private function pedidoTienda(array $carrito, FormaEntrega $entrega)
    {
        return $this->postJson(route('tienda.pedido', 'bodega-norte'), [
            'carrito' => $carrito, 'nombre' => 'Ana', 'telefono' => '987654321', 'entrega_id' => $entrega->id, 'metodo_pago' => 'yape',
        ]);
    }

    public function test_lineas_repetidas_no_venden_mas_que_el_stock(): void
    {
        [, $agua, $recojo] = $this->tienda();

        $this->pedidoTienda([['producto_id' => $agua->id, 'cantidad' => 5], ['producto_id' => $agua->id, 'cantidad' => 5]], $recojo)
            ->assertStatus(422)->assertJsonValidationErrors('carrito');
        $this->assertSame(5, (int) $agua->fresh()->stock);
        $this->assertSame(0, Pedido::withoutGlobalScopes()->count());

        // Dentro del stock, varias líneas del mismo producto sí se aceptan
        $this->pedidoTienda([['producto_id' => $agua->id, 'cantidad' => 2], ['producto_id' => $agua->id, 'cantidad' => 3]], $recojo)->assertOk();
        $this->assertSame(0, (int) $agua->fresh()->stock);
    }

    public function test_variante_repetida_tampoco_supera_su_stock(): void
    {
        [$t, , $recojo] = $this->tienda();
        $polo = Producto::withoutGlobalScopes()->create(['tenant_id' => $t->id, 'nombre' => 'Polo', 'slug' => 'polo', 'precio' => 30, 'stock' => 3, 'stock_minimo' => 0, 'activo' => true, 'tiene_variantes' => true]);
        $m = ProductoVariante::withoutGlobalScopes()->create(['tenant_id' => $t->id, 'producto_id' => $polo->id, 'nombre' => 'M', 'precio' => 30, 'stock' => 3, 'activo' => true]);

        $this->pedidoTienda([['producto_id' => $polo->id, 'variante_id' => $m->id, 'cantidad' => 2], ['producto_id' => $polo->id, 'variante_id' => $m->id, 'cantidad' => 2]], $recojo)
            ->assertStatus(422);
        $this->assertSame(3, (int) $m->fresh()->stock);
    }

    // 5) POS: los productos con variantes no se venden en caja

    public function test_pos_excluye_productos_con_variantes(): void
    {
        $t = $this->negocio();
        $admin = $this->usuario($t);
        $simple = Producto::withoutGlobalScopes()->create(['tenant_id' => $t->id, 'nombre' => 'Gaseosa', 'slug' => 'gaseosa', 'precio' => 4, 'stock' => 10, 'stock_minimo' => 0, 'activo' => true]);
        $polo = Producto::withoutGlobalScopes()->create(['tenant_id' => $t->id, 'nombre' => 'Polo con tallas', 'slug' => 'polo-tallas', 'precio' => 30, 'stock' => 10, 'stock_minimo' => 0, 'activo' => true, 'tiene_variantes' => true]);
        ProductoVariante::withoutGlobalScopes()->create(['tenant_id' => $t->id, 'producto_id' => $polo->id, 'nombre' => 'S', 'precio' => 30, 'stock' => 10, 'activo' => true]);
        AperturaCaja::withoutGlobalScopes()->create(['tenant_id' => $t->id, 'fecha' => Hoy::fecha(), 'monto_inicial' => 0, 'abierto_por' => 'Ana']);

        $this->actingAs($admin)->get(route('admin.pos'))->assertOk()->assertSee('Gaseosa')->assertDontSee('Polo con tallas');

        $this->actingAs($admin)->postJson(route('admin.pos.cobrar'), [
            'items' => [['producto_id' => $polo->id, 'cantidad' => 1]], 'metodo_pago' => 'efectivo', 'recibido' => 50, 'tipo_comprobante' => 'ticket',
        ])->assertStatus(422)->assertJsonValidationErrors('items');
        $this->assertSame(10, (int) $polo->fresh()->stock);

        $this->actingAs($admin)->postJson(route('admin.pos.cobrar'), [
            'items' => [['producto_id' => $simple->id, 'cantidad' => 1]], 'metodo_pago' => 'efectivo', 'recibido' => 10, 'tipo_comprobante' => 'ticket',
        ])->assertOk();
    }

    // 6) API de clientes: no se puede mover un cliente a otro negocio ni tocar campos internos

    public function test_api_clientes_ignora_tenant_id_y_campos_internos(): void
    {
        $a = $this->negocio();
        $b = $this->negocio();
        $vendedor = $this->usuario($a, 'vendedor');
        $cliente = CrmCliente::withoutGlobalScopes()->create(['tenant_id' => $a->id, 'nombre' => 'Luis', 'telefono' => '987000111', 'activo' => true]);
        $ajeno = CrmCliente::withoutGlobalScopes()->create(['tenant_id' => $b->id, 'nombre' => 'Ajeno', 'activo' => true]);

        $this->actingAs($vendedor, 'sanctum')->putJson('/api/clientes/' . $cliente->id, [
            'nombre' => 'Luis Pérez', 'tenant_id' => $b->id, 'tarjeta_token' => 'robado', 'score_lealtad' => 999,
        ])->assertOk();

        $cliente = CrmCliente::withoutGlobalScopes()->find($cliente->id);
        $this->assertSame('Luis Pérez', $cliente->nombre);
        $this->assertSame($a->id, (int) $cliente->tenant_id);
        $this->assertNotSame('robado', $cliente->tarjeta_token);
        $this->assertNotSame(999, (int) $cliente->score_lealtad);

        $this->actingAs($vendedor, 'sanctum')->putJson('/api/clientes/' . $ajeno->id, ['nombre' => 'X'])->assertNotFound();
        $this->actingAs($vendedor, 'sanctum')->putJson('/api/clientes/' . $cliente->id, ['email' => 'no-es-correo'])->assertStatus(422);
    }

    // 7) El vendedor no cambia los cobros ni los cupones de la tienda

    public function test_vendedor_no_puede_cambiar_contenido_ni_cupones_de_la_tienda(): void
    {
        $t = $this->negocio();
        $vendedor = $this->usuario($t, 'vendedor');

        $this->actingAs($vendedor)->get(route('admin.tienda.contenido'))->assertForbidden();
        $this->actingAs($vendedor)->post(route('admin.tienda.contenido.guardar'), ['yape_numero' => '999888777'])->assertForbidden();
        $this->actingAs($vendedor)->post(route('admin.tienda.cupones.guardar'), ['codigo' => 'GRATIS', 'tipo' => 'porcentaje', 'valor' => 100])->assertForbidden();
        $this->assertSame(0, DB::table('cupones_tienda')->count());

        // Sigue entrando a pedidos, y el admin sí entra a la configuración
        $this->actingAs($vendedor)->get(route('admin.pedidos'))->assertOk();
        $this->actingAs($this->usuario($t))->get(route('admin.tienda.contenido'))->assertOk();
    }

    // 8) Páginas públicas del pedido: enlace firmado, solo canal tienda y con throttle

    public function test_pagina_del_pedido_exige_enlace_firmado_y_canal_tienda(): void
    {
        [, $agua, $recojo] = $this->tienda();
        $r = $this->pedidoTienda([['producto_id' => $agua->id, 'cantidad' => 1]], $recojo)->assertOk();
        $numero = $r->json('numero');
        $this->assertStringContainsString('signature=', $r->json('url'));

        // Con el enlace firmado se ve; adivinando el número, no
        $this->get($r->json('url'))->assertOk()->assertSee($numero);
        $this->get(route('tienda.gracias', ['bodega-norte', $numero]))->assertForbidden();
        $this->post(route('tienda.pago.reportar', ['bodega-norte', $numero]), [])->assertForbidden();

        // La firma de un pedido no sirve para otro
        $otra = str_replace($numero, 'T-000000-ZZZZ', TiendaPedido::url('bodega-norte', $numero));
        $this->get($otra)->assertForbidden();

        // Un pedido del panel (P-0001) no se muestra en público aunque el enlace esté firmado
        $t = Tenant::query()->where('slug', 'bodega-norte')->first();
        Pedido::withoutGlobalScopes()->create(['tenant_id' => $t->id, 'numero' => 'P-0001', 'canal' => 'local', 'estado' => 'pendiente', 'tipo' => 'recojo',
            'subtotal' => 10, 'total' => 10, 'metodo_pago' => 'yape', 'pagado' => false, 'cliente_nombre' => 'Cliente del local']);
        $this->get(TiendaPedido::url('bodega-norte', 'P-0001'))->assertNotFound();
    }

    public function test_pagina_del_pedido_tiene_limite_de_peticiones(): void
    {
        $this->assertContains('throttle:60,1', app('router')->getRoutes()->getByName('tienda.gracias')->gatherMiddleware());
    }
}
