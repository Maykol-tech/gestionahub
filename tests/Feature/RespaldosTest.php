<?php

namespace Tests\Feature;

use App\Models\LandingLead;
use App\Models\User;
use App\Services\Respaldos;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Respaldos y mantenimiento: respaldo, restauración completa, confirmación, permisos, caché y Excel. */
class RespaldosTest extends TestCase
{
    use RefreshDatabase;

    private User $super;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->super = User::where('email', 'admin@gestionahub.pe')->firstOrFail();
        Storage::fake('local');
        Storage::fake('public');
    }

    public function test_respaldo_y_restauracion_completa_devuelven_los_datos(): void
    {
        $usuarios = DB::table('users')->count();
        $nombreNegocio = DB::table('tenants')->orderBy('id')->value('nombre_negocio');
        LandingLead::create(['nombre' => 'Antes del respaldo', 'telefono' => '987000111', 'fuente' => 'landing', 'mensaje' => "Línea 1\nLínea 2 con 'comillas' y ñ"]);

        $this->actingAs($this->super)->post('/superadmin/respaldos', ['tipo' => 'bd'])->assertRedirect()->assertSessionHasNoErrors();
        $lista = app(Respaldos::class)->listar();
        $this->assertCount(1, $lista);
        $archivo = $lista[0]['nombre'];
        $this->assertMatchesRegularExpression('/^respaldo-\d{8}-\d{6}\.sql\.gz$/', $archivo);

        // Cambios después del respaldo
        LandingLead::create(['nombre' => 'Despues del respaldo', 'telefono' => '987000222', 'fuente' => 'landing']);
        LandingLead::where('nombre', 'Antes del respaldo')->delete();
        DB::table('tenants')->orderBy('id')->limit(1)->update(['nombre_negocio' => 'Nombre cambiado']);

        $this->actingAs($this->super)->post('/superadmin/respaldos/restaurar', ['nombre' => $archivo, 'confirmacion' => 'RESTAURAR'])
            ->assertRedirect()->assertSessionHasNoErrors();

        $this->assertSame($usuarios, DB::table('users')->count());
        $this->assertSame($nombreNegocio, DB::table('tenants')->orderBy('id')->value('nombre_negocio'));
        $this->assertFalse(LandingLead::where('nombre', 'Despues del respaldo')->exists());
        $this->assertSame("Línea 1\nLínea 2 con 'comillas' y ñ", LandingLead::where('nombre', 'Antes del respaldo')->value('mensaje'));
        // Respaldo automático del estado anterior
        $this->assertCount(1, array_filter(app(Respaldos::class)->listar(), fn ($r) => str_contains($r['nombre'], '-previo')));
        // El panel sigue funcionando tras restaurar
        $this->actingAs($this->super)->get('/superadmin/configuracion?tab=respaldos')->assertOk()->assertSee($archivo);
    }

    public function test_copia_completa_incluye_y_devuelve_las_imagenes(): void
    {
        Storage::disk('public')->put('productos/foto.webp', 'imagen-original');
        $this->actingAs($this->super)->post('/superadmin/respaldos', ['tipo' => 'completo'])->assertSessionHasNoErrors();
        $archivo = app(Respaldos::class)->listar()[0]['nombre'];
        $this->assertStringEndsWith('-completo.zip', $archivo);

        Storage::disk('public')->put('productos/foto.webp', 'imagen-cambiada');
        $this->actingAs($this->super)->post('/superadmin/respaldos/restaurar', ['nombre' => $archivo, 'confirmacion' => 'RESTAURAR'])->assertSessionHasNoErrors();
        $this->assertSame('imagen-original', Storage::disk('public')->get('productos/foto.webp'));
    }

    public function test_restaurar_exige_escribir_restaurar(): void
    {
        $nombre = app(Respaldos::class)->crear();
        LandingLead::create(['nombre' => 'Se queda', 'telefono' => '987000333', 'fuente' => 'landing']);

        $this->actingAs($this->super)->post('/superadmin/respaldos/restaurar', ['nombre' => $nombre, 'confirmacion' => 'restaurar'])
            ->assertSessionHasErrors('confirmacion');
        $this->assertTrue(LandingLead::where('nombre', 'Se queda')->exists());
        $this->assertCount(1, app(Respaldos::class)->listar()); // no se creó el respaldo previo
    }

    public function test_restaurar_no_toca_los_bloqueos_del_login(): void
    {
        $nombre = app(Respaldos::class)->crear();
        RateLimiter::hit('login:alguien@ejemplo.pe|127.0.0.1', 600);

        $this->actingAs($this->super)->post('/superadmin/respaldos/restaurar', ['nombre' => $nombre, 'confirmacion' => 'RESTAURAR'])->assertSessionHasNoErrors();
        $this->actingAs($this->super)->post('/superadmin/respaldos/cache')->assertSessionHasNoErrors();

        $this->assertSame(1, RateLimiter::attempts('login:alguien@ejemplo.pe|127.0.0.1'));
    }

    public function test_nombres_de_archivo_raros_no_salen_de_la_carpeta(): void
    {
        $this->actingAs($this->super)->get('/superadmin/respaldos/..%2F..%2F.env')->assertNotFound();
        $this->actingAs($this->super)->get('/superadmin/respaldos/respaldo-20260101-000000.sql.gz')->assertNotFound();
        $this->actingAs($this->super)->post('/superadmin/respaldos/restaurar', ['nombre' => '../../.env', 'confirmacion' => 'RESTAURAR'])->assertSessionHasErrors('respaldo');
    }

    public function test_descargar_y_eliminar(): void
    {
        $nombre = app(Respaldos::class)->crear();
        $this->actingAs($this->super)->get("/superadmin/respaldos/{$nombre}")->assertOk()->assertDownload($nombre);
        $this->actingAs($this->super)->delete("/superadmin/respaldos/{$nombre}")->assertRedirect();
        $this->assertSame([], app(Respaldos::class)->listar());
    }

    public function test_el_admin_de_un_negocio_no_puede_respaldar_ni_restaurar(): void
    {
        $nombre = app(Respaldos::class)->crear();
        $admin = User::create([
            'name' => 'Admin Negocio', 'email' => 'admin.negocio@example.com', 'password' => bcrypt('ClaveSegura123'),
            'tenant_id' => User::where('email', 'vendedor@gestionahub.pe')->value('tenant_id'),
        ]);
        $admin->assignRole('admin');

        $this->actingAs($admin)->post('/superadmin/respaldos', ['tipo' => 'bd'])->assertForbidden();
        $this->actingAs($admin)->post('/superadmin/respaldos/restaurar', ['nombre' => $nombre, 'confirmacion' => 'RESTAURAR'])->assertForbidden();
        $this->actingAs($admin)->get("/superadmin/respaldos/{$nombre}")->assertForbidden();
        $this->actingAs($admin)->delete("/superadmin/respaldos/{$nombre}")->assertForbidden();
        $this->actingAs($admin)->get('/superadmin/respaldos/exportar/negocios')->assertForbidden();
        $this->assertCount(1, app(Respaldos::class)->listar());
    }

    public function test_limpiar_cache_y_exportaciones_a_excel(): void
    {
        $this->actingAs($this->super)->post('/superadmin/respaldos/cache')->assertRedirect()->assertSessionHas('ok');

        foreach (['negocios', 'suscripciones', 'leads', 'ventas'] as $tipo) {
            $r = $this->actingAs($this->super)->get("/superadmin/respaldos/exportar/{$tipo}")->assertOk();
            $this->assertStringContainsString('.xlsx', (string) $r->headers->get('content-disposition'));
        }
        $this->actingAs($this->super)->get('/superadmin/respaldos/exportar/usuarios')->assertNotFound();
    }
}
