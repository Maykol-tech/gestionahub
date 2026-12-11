<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\AjustesNegocio;
use App\Support\ModulosPrototipo;
use App\Support\Roles;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Centro de Autoayuda interactivo: módulos, pantallas, acciones, filtro por rol y búsqueda. */
class AyudaInteractivaTest extends TestCase
{
    use RefreshDatabase;

    private const ROLES = ['admin', 'vendedor', 'cajero', 'repartidor', 'superadmin'];

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    private function usuario(string $email): User
    {
        return User::where('email', $email)->firstOrFail();
    }

    private function modulosDe(User $u): array
    {
        return collect($this->actingAs($u)->get('/admin/ayuda')->assertOk()->viewData('modulos'))->keyBy('clave')->all();
    }

    /** Nombres válidos de <x-icon>, leídos del propio componente. */
    private function iconosValidos(): array
    {
        preg_match_all("/'([a-z-]+)'\s*=>/", file_get_contents(resource_path('views/components/icon.blade.php')), $m);

        return $m[1];
    }

    public function test_la_pagina_carga_con_cabecera_buscador_filtro_y_pdf(): void
    {
        $r = $this->actingAs($this->usuario('vendedor@gestionahub.pe'))->get('/admin/ayuda')->assertOk();
        $r->assertSee('Centro de Autoayuda y Manual de Uso')
            ->assertSee('Descargar manual PDF completo')
            ->assertSee('href="' . route('admin.ayuda.manual') . '"', false)
            ->assertSee('aria-label="Buscar en la ayuda"', false)
            ->assertSee('Módulos del sistema')
            ->assertSee('Acciones clave y botones')
            ->assertSee('¿Qué estás haciendo aquí?')
            ->assertSee("perfil: 'vendedor'", false);
        foreach (config('ayuda.perfiles') as $nombre) {
            $r->assertSee($nombre);
        }
    }

    public function test_el_vendedor_no_ve_modulos_de_la_plataforma_y_sin_permiso_no_tiene_enlace(): void
    {
        $mods = $this->modulosDe($this->usuario('vendedor@gestionahub.pe'));

        $this->assertArrayHasKey('pedidos', $mods);
        $this->assertSame(route('admin.pedidos'), $mods['pedidos']['url']);
        $this->assertArrayNotHasKey('configuracion-general', $mods);
        foreach ($mods as $m) {
            $this->assertStringStartsNotWith('superadmin.', $m['destino']);
        }
        // La caja se documenta, pero el vendedor no puede abrirla: sin enlace "Ir a este módulo"
        $this->assertArrayHasKey('caja', $mods);
        $this->assertNull($mods['caja']['url']);
    }

    public function test_el_superadmin_ve_la_configuracion_general_con_enlace(): void
    {
        $mods = $this->modulosDe($this->usuario('admin@gestionahub.pe'));

        $this->assertArrayHasKey('configuracion-general', $mods);
        $this->assertSame(route('superadmin.configuracion'), $mods['configuracion-general']['url']);
        $this->assertSame(route('admin.modulo', 'caja'), $mods['caja']['url']);
        $this->assertCount(10, $mods['configuracion-general']['pantallas']);
    }

    public function test_los_modulos_ocultos_no_aparecen_ni_en_los_accesos_rapidos(): void
    {
        config(['app.modulos_extra' => false]);
        $r = $this->actingAs($this->usuario('admin@gestionahub.pe'))->get('/admin/ayuda')->assertOk();

        $destinos = array_column($r->viewData('modulos'), 'destino');
        foreach (array_keys(ModulosPrototipo::FUERA) as $oculto) {
            $this->assertNotContains($oculto, $destinos);
        }
        $claves = array_column($r->viewData('modulos'), 'clave');
        foreach ($r->viewData('destacadas') as $d) {
            $this->assertContains($d['modulo'], $claves);
        }
        $this->assertLessThanOrEqual(4, count($r->viewData('destacadas')));
    }

    public function test_los_modulos_que_el_negocio_oculto_no_aparecen(): void
    {
        Storage::fake('local');
        $u = $this->usuario('vendedor@gestionahub.pe');
        $this->assertNotNull($u->tenant_id);
        AjustesNegocio::guardar((int) $u->tenant_id, ['modulos_ocultos' => ['fidelizacion', 'admin.pos']]);

        $destinos = array_column($this->modulosDe($u), 'destino');
        $this->assertNotContains('fidelizacion', $destinos);
        $this->assertNotContains('admin.pos', $destinos);
        $this->assertContains('admin.pedidos', $destinos);
    }

    public function test_los_accesos_rapidos_priorizan_lo_que_el_rol_puede_abrir(): void
    {
        config(['app.modulos_extra' => false]);
        foreach (['cajero@gestionahub.pe', 'vendedor@gestionahub.pe'] as $email) {
            $r = $this->actingAs($this->usuario($email))->get('/admin/ayuda')->assertOk();
            $urls = array_column($r->viewData('modulos'), 'url', 'clave');
            $disponibles = collect(config('ayuda.destacadas'))->filter(fn ($d) => ($urls[$d['modulo']] ?? null) !== null)->count();
            $conEnlace = collect($r->viewData('destacadas'))->filter(fn ($d) => $urls[$d['modulo']] !== null)->count();
            $this->assertSame(min(4, $disponibles), $conEnlace, "Accesos rápidos de {$email}");
        }
    }

    public function test_las_acciones_del_crud_generico_y_de_ingresos_son_solo_del_admin(): void
    {
        // Recompensas y Catálogo de servicios guardan en /admin/gestion/{modulo}; Ingresos manuales es /admin/ingresos
        $this->assertNotContains('gestion', Roles::MODULOS['vendedor']);
        $this->assertNotContains('ingresos', Roles::MODULOS['cajero']);
        $mods = collect(config('ayuda.modulos'))->keyBy('clave');
        foreach ([['fidelizacion', 'Recompensas'], ['servicios', 'Catálogo de servicios'], ['caja', 'Ingresos manuales']] as [$clave, $pantalla]) {
            $p = collect($mods[$clave]['pantallas'])->firstWhere('nombre', $pantalla);
            $this->assertNotNull($p, "{$clave} > {$pantalla}");
            foreach ($p['acciones'] as $a) {
                $this->assertSame(['admin'], $a['roles'], "{$pantalla}: {$a['titulo']}");
            }
        }
    }

    public function test_el_filtro_de_rol_y_los_accesos_rapidos_no_se_desfasan(): void
    {
        $r = $this->actingAs($this->usuario('admin@gestionahub.pe'))->get('/admin/ayuda')->assertOk();
        // El superadmin solo ve la plataforma con el filtro Administrador o Todos
        $r->assertSee("this.esSuper && this.perfil === 'admin' && roles.includes('superadmin')", false)
            // Un acceso rápido cuya pantalla no tiene acciones para el rol cambia el filtro a Todos
            ->assertSee('this.pantallasDe(mod).some(p => p.i === d.pantalla)', false)
            // Si el módulo elegido sale de la lista se vuelve a la primera pantalla
            ->assertSee("this.\$watch('q', reubicar)", false);
    }

    public function test_los_datos_para_buscar_estan_normalizados_en_la_pagina(): void
    {
        $r = $this->actingAs($this->usuario('cajero@gestionahub.pe'))->get('/admin/ayuda')->assertOk();
        $caja = collect($r->viewData('modulos'))->firstWhere('clave', 'caja');

        // Búsqueda sin tildes ni mayúsculas: "Caja del día" se encuentra con "caja del dia"
        $this->assertStringContainsString('caja del dia', $caja['texto_busqueda']);
        $cerrar = collect($caja['pantallas'][0]['acciones'])->firstWhere('titulo', 'Cerrar caja');
        $this->assertStringContainsString('cerrar caja', $cerrar['texto_busqueda']);
        // El contenido viaja en el x-data de la página (el filtro corre en el navegador)
        $r->assertSee('cerrar caja', false)->assertSee('rolOk(roles)', false)->assertSee('coincide(texto)', false);
    }

    public function test_el_contenido_es_coherente(): void
    {
        $iconos = $this->iconosValidos();
        $modulos = config('ayuda.modulos');
        $claves = array_column($modulos, 'clave');

        $this->assertSame($claves, array_unique($claves), 'Claves de módulo repetidas');
        $this->assertGreaterThanOrEqual(3, count($modulos));

        foreach ($modulos as $m) {
            foreach (['clave', 'nombre', 'icono', 'grupo', 'descripcion', 'roles', 'destino', 'pantallas'] as $k) {
                $this->assertArrayHasKey($k, $m, "Falta {$k} en {$m['clave']}");
            }
            $this->assertContains($m['icono'], $iconos, "Icono inválido en {$m['clave']}");
            $this->assertEmpty(array_diff($m['roles'], self::ROLES), "Rol desconocido en {$m['clave']}");

            $d = $m['destino'];
            if (str_starts_with($d, 'admin.') || str_starts_with($d, 'superadmin.')) {
                $this->assertTrue(Route::has($d), "No existe la ruta {$d}");
            } else {
                $this->assertFileExists(resource_path("views/admin/modulos/{$d}.blade.php"));
            }
            if (str_starts_with($d, 'superadmin.')) {
                $this->assertSame(['superadmin'], $m['roles'], "{$m['clave']} es de la plataforma");
            }

            // Un rol del negocio listado en el módulo debe poder abrirlo (Roles::MODULOS)
            $llave = str_starts_with($d, 'admin.') ? substr($d, 6) : $d;
            foreach (array_intersect($m['roles'], ['vendedor', 'cajero']) as $rol) {
                $this->assertContains($llave, Roles::MODULOS[$rol], "{$rol} no puede abrir {$m['clave']}");
            }

            $this->assertNotEmpty($m['pantallas']);
            foreach ($m['pantallas'] as $p) {
                $this->assertNotSame('', trim($p['nombre'] ?? ''));
                $this->assertNotSame('', trim($p['resumen'] ?? ''));
                $this->assertNotEmpty($p['acciones']);
                foreach ($p['acciones'] as $a) {
                    $this->assertNotSame('', trim($a['titulo'] ?? ''));
                    $this->assertNotSame('', trim($a['texto'] ?? ''));
                    $this->assertEmpty(array_diff($a['roles'], $m['roles']), "Acción «{$a['titulo']}» con un rol que el módulo {$m['clave']} no tiene");
                }
            }
        }

        foreach (config('ayuda.destacadas') as $d) {
            $this->assertContains($d['modulo'], $claves);
            $this->assertContains($d['icono'], $iconos);
            $mod = collect($modulos)->firstWhere('clave', $d['modulo']);
            $this->assertArrayHasKey($d['pantalla'], $mod['pantallas'], "Pantalla inexistente en el acceso rápido {$d['titulo']}");
        }
        foreach (config('ayuda.faq') as $f) {
            $this->assertNotSame('', trim($f['pregunta']));
            $this->assertEmpty(array_diff($f['roles'], self::ROLES));
        }
    }

    public function test_sin_emojis_ni_iconos_invalidos_en_lo_nuevo(): void
    {
        $iconos = $this->iconosValidos();
        foreach ([config_path('ayuda.php'), resource_path('views/admin/ayuda.blade.php')] as $archivo) {
            $texto = file_get_contents($archivo);
            $this->assertDoesNotMatchRegularExpression('/[\x{1F000}-\x{1FAFF}\x{2600}-\x{27BF}\x{FE0F}]/u', $texto, basename($archivo) . ' tiene emojis');
            preg_match_all('/<x-icon\s+name="([^"]+)"/', $texto, $m);
            foreach ($m[1] as $nombre) {
                $this->assertContains($nombre, $iconos, "Icono inválido {$nombre} en " . basename($archivo));
            }
        }
    }
}
