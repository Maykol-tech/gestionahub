<?php

namespace Tests\Feature;

use App\Models\LandingLead;
use App\Models\User;
use App\Support\Plataforma;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Configuración general > Leads: etapas del embudo configurables y aviso por correo de lead nuevo. */
class ConfigLeadsTest extends TestCase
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

    /** Las 5 etapas de siempre como filas del formulario, con cambios opcionales. */
    private function etapasBase(array $extra = []): array
    {
        $filas = [];
        foreach (LandingLead::NOMBRES_ESTADO as $clave => $nombre) {
            $filas[] = ['clave' => $clave, 'nombre' => $nombre];
        }

        return array_merge($filas, $extra);
    }

    private function guardar(array $etapas, array $mas = [])
    {
        return $this->actingAs($this->super)->post('/superadmin/configuracion/leads', ['etapas' => $etapas] + $mas);
    }

    /** Mensajes enviados por el mailer "array" de las pruebas (Mail::fake no registra Mail::raw). */
    private function correos(): array
    {
        return iterator_to_array(Mail::mailer()->getSymfonyTransport()->messages());
    }

    public function test_la_pestana_muestra_las_etapas_por_defecto_y_sus_leads(): void
    {
        LandingLead::create(['nombre' => 'Ana', 'estado' => 'demo']);
        LandingLead::create(['nombre' => 'Luis', 'estado' => 'demo']);
        LandingLead::create(['nombre' => 'Rosa', 'estado' => 'cerrado']); // antiguo: cuenta como Ganado

        $r = $this->actingAs($this->super)->get('/superadmin/configuracion?tab=leads')->assertOk()
            ->assertSee('Etapas del embudo')->assertSee('Aviso de lead nuevo')->assertSee('Abrir el tablero de leads')
            ->assertSee('modo registro');
        $etapas = collect($r->viewData('leadsEtapas'))->keyBy('clave');
        $this->assertSame(['nuevo', 'contactado', 'demo', 'ganado', 'perdido'], $etapas->keys()->all());
        $this->assertSame(['clave' => 'demo', 'nombre' => 'Demo', 'sistema' => true, 'leads' => 2], $etapas['demo']);
        $this->assertSame(1, $etapas['ganado']['leads']);
        $this->assertSame(0, $etapas['nuevo']['leads']);
        $this->assertStringNotContainsString('type="color"', $r->getContent());
    }

    public function test_una_etapa_propia_aparece_en_el_tablero_y_acepta_leads(): void
    {
        $etapas = $this->etapasBase();
        array_splice($etapas, 3, 0, [['clave' => '', 'nombre' => 'Propuesta enviada']]);
        $this->guardar($etapas)->assertRedirect('/superadmin/configuracion?tab=leads')->assertSessionHasNoErrors();

        $this->assertSame(['nuevo', 'contactado', 'demo', 'propuesta_envia', 'ganado', 'perdido'], LandingLead::claves());

        $lead = LandingLead::create(['nombre' => 'Jorge', 'telefono' => '987111222']);
        $this->actingAs($this->super)->get('/superadmin/leads')->assertOk()
            ->assertSeeInOrder(['Demo', 'Propuesta enviada', 'Ganado'])
            ->assertSee('repeat(6, minmax(220px, 1fr))', false);
        $this->actingAs($this->super)->patchJson('/superadmin/leads/' . $lead->id, ['estado' => 'propuesta_envia'])
            ->assertOk()->assertJsonPath('lead.etapa', 'propuesta_envia');
        $this->assertSame('propuesta_envia', $lead->fresh()->estado);

        // Otra etapa con el mismo comienzo recibe un sufijo
        $etapas = collect(LandingLead::etapas())->map(fn ($n, $k) => ['clave' => $k, 'nombre' => $n])->values()->all();
        $etapas[] = ['clave' => '', 'nombre' => 'Propuesta enviada 2'];
        $this->guardar($etapas)->assertSessionHasNoErrors();
        $this->assertContains('propuesta_env_2', LandingLead::claves());
    }

    public function test_etapas_con_nombre_de_estado_antiguo_o_solo_numeros_tienen_clave_propia(): void
    {
        $this->guardar($this->etapasBase([
            ['clave' => '', 'nombre' => 'Interesado'],
            ['clave' => '', 'nombre' => 'Cerrado'],
            ['clave' => '', 'nombre' => '2025'],
            ['clave' => '', 'nombre' => '2025!'],
        ]))->assertSessionHasNoErrors();

        $claves = LandingLead::claves();
        $this->assertSame(['interesado_2', 'cerrado_2', 'e_2025', 'e_2025_2'], array_slice($claves, 5));
        foreach ($claves as $clave) {
            $this->assertIsString($clave);
        }

        $lead = LandingLead::create(['nombre' => 'Jorge']);
        foreach (['interesado_2', 'e_2025'] as $clave) {
            $this->actingAs($this->super)->patchJson('/superadmin/leads/' . $lead->id, ['estado' => $clave])
                ->assertOk()->assertJsonPath('lead.etapa', $clave);
        }
        // Un estado antiguo sigue mostrándose con su equivalente
        $this->assertSame('demo', LandingLead::etapaDe('interesado'));

        // Una configuración guardada con claves no válidas las ignora
        Plataforma::guardar(['leads.etapas' => array_merge($this->etapasBase(), [
            ['clave' => 'interesado', 'nombre' => 'Interesado'], ['clave' => '2025', 'nombre' => '2025'],
        ])]);
        $this->assertSame(['nuevo', 'contactado', 'demo', 'ganado', 'perdido'], LandingLead::claves());
    }

    public function test_una_etapa_desconocida_se_rechaza(): void
    {
        $lead = LandingLead::create(['nombre' => 'Jorge']);
        $this->actingAs($this->super)->patchJson('/superadmin/leads/' . $lead->id, ['estado' => 'inventada'])->assertStatus(422);
        $this->assertSame('nuevo', $lead->fresh()->estado);
    }

    public function test_renombrar_una_etapa_del_sistema_conserva_su_clave(): void
    {
        $etapas = $this->etapasBase();
        $etapas[2]['nombre'] = 'Demostración';
        // Reordenar también vale
        [$etapas[3], $etapas[4]] = [$etapas[4], $etapas[3]];
        $this->guardar($etapas)->assertSessionHasNoErrors();

        $this->assertSame('Demostración', LandingLead::etapas()['demo']);
        $this->assertSame(['nuevo', 'contactado', 'demo', 'perdido', 'ganado'], LandingLead::claves());

        $lead = LandingLead::create(['nombre' => 'Jorge']);
        $this->actingAs($this->super)->get('/superadmin/leads')->assertOk()->assertSee('Demostración');
        $this->actingAs($this->super)->patchJson('/superadmin/leads/' . $lead->id, ['estado' => 'demo'])
            ->assertOk()->assertJsonPath('lead.etapa', 'demo');
    }

    public function test_no_se_puede_quitar_una_etapa_del_sistema(): void
    {
        $etapas = array_values(array_filter($this->etapasBase(), fn ($e) => $e['clave'] !== 'perdido'));
        $this->guardar($etapas)->assertSessionHasErrors('etapas');
        $this->assertStringContainsString('No se puede quitar la etapa Perdido: la usa el sistema.', implode(' ', session('errors')->get('etapas')));
        $this->assertSame([], Plataforma::get('leads.etapas'));
    }

    public function test_nombres_repetidos_se_rechazan(): void
    {
        $this->guardar($this->etapasBase([['clave' => '', 'nombre' => 'demo']]))->assertSessionHasErrors('etapas');
    }

    public function test_quitar_una_etapa_propia_solo_si_no_tiene_leads(): void
    {
        $this->guardar($this->etapasBase([['clave' => '', 'nombre' => 'Seguimiento']]))->assertSessionHasNoErrors();
        $this->assertContains('seguimiento', LandingLead::claves());

        $lead = LandingLead::create(['nombre' => 'Ana', 'estado' => 'seguimiento']);
        $this->guardar($this->etapasBase())->assertSessionHasErrors('etapas');
        $this->assertStringContainsString('La etapa «Seguimiento» tiene 1 lead: muévelos a otra etapa antes de quitarla.', implode(' ', session('errors')->get('etapas')));
        $this->assertContains('seguimiento', LandingLead::claves());

        $lead->update(['estado' => 'demo']);
        $this->guardar($this->etapasBase())->assertSessionHasNoErrors();
        $this->assertNotContains('seguimiento', LandingLead::claves());
    }

    public function test_aviso_solo_para_lead_nuevo_y_si_esta_activado(): void
    {
        // Apagado: no se envía nada
        LandingLead::registrar(['nombre' => 'Primero', 'email' => 'uno@ejemplo.pe', 'fuente' => 'landing']);
        $this->assertCount(0, $this->correos());

        $this->guardar($this->etapasBase(), ['aviso_activo' => '1', 'aviso_correo' => 'ventas@ejemplo.pe'])->assertSessionHasNoErrors();
        $this->assertTrue(Plataforma::get('leads.aviso_activo'));

        LandingLead::registrar(['nombre' => 'Jorge Pérez', 'email' => 'jorge@ejemplo.pe', 'telefono' => '987111222', 'fuente' => 'popup', 'mensaje' => 'Quiero una demo'], ['utm_campaign' => 'navidad']);
        $correos = $this->correos();
        $this->assertCount(1, $correos);
        $msg = $correos[0]->getOriginalMessage();
        $this->assertSame('Nuevo lead: Jorge Pérez', $msg->getSubject());
        $this->assertSame('ventas@ejemplo.pe', $msg->getTo()[0]->getAddress());
        $texto = $msg->getTextBody();
        foreach (['jorge@ejemplo.pe', '987111222', 'popup', 'Quiero una demo', 'navidad', route('superadmin.leads')] as $dato) {
            $this->assertStringContainsString($dato, $texto);
        }

        // Si vuelve a escribir, se actualiza su lead y no hay otro aviso
        LandingLead::registrar(['nombre' => 'Jorge Pérez', 'email' => 'jorge@ejemplo.pe', 'fuente' => 'landing', 'mensaje' => 'Otra vez']);
        $this->assertCount(1, $this->correos());

        // Sin correo propio se usa el de la pestaña Negocio
        Plataforma::guardar(['leads.aviso_correo' => '', 'plataforma.correo' => 'hola@ejemplo.pe']);
        LandingLead::registrar(['nombre' => 'Rosa', 'email' => 'rosa@ejemplo.pe', 'fuente' => 'landing']);
        $correos = $this->correos();
        $this->assertCount(2, $correos);
        $this->assertSame('hola@ejemplo.pe', $correos[1]->getOriginalMessage()->getTo()[0]->getAddress());

        // Apagado otra vez
        $this->guardar($this->etapasBase(), ['aviso_activo' => '0'])->assertSessionHasNoErrors();
        LandingLead::registrar(['nombre' => 'Otro', 'email' => 'otro@ejemplo.pe', 'fuente' => 'landing']);
        $this->assertCount(2, $this->correos());
    }

    public function test_el_tablero_de_leads_no_tiene_emojis(): void
    {
        LandingLead::create(['nombre' => 'Ana', 'oferta' => 'BIENVENIDA']);
        $html = $this->actingAs($this->super)->get('/superadmin/leads')->assertOk()->assertSee('BIENVENIDA')->getContent();
        // Solo el contenido del tablero y su script (el layout tiene sus propios avisos)
        $ini = strpos($html, 'x-data="leadsTablero(');
        $fin = strpos($html, '</script>', (int) strpos($html, 'window.leadsTablero'));
        $this->assertNotFalse($ini);
        $this->assertNotFalse($fin);
        $tablero = substr($html, $ini, $fin - $ini);
        $this->assertStringContainsString('l.oferta', $tablero);
        $this->assertDoesNotMatchRegularExpression('/[\x{1F300}-\x{1FAFF}\x{2600}-\x{27BF}]/u', $tablero);
    }

    public function test_el_csv_usa_el_nombre_de_la_etapa(): void
    {
        $etapas = $this->etapasBase();
        $etapas[1]['nombre'] = 'Llamado';
        $this->guardar($etapas)->assertSessionHasNoErrors();
        LandingLead::create(['nombre' => 'Ana', 'estado' => 'contactado']);
        $csv = $this->actingAs($this->super)->get('/superadmin/leads/exportar')->assertOk()->streamedContent();
        $this->assertStringContainsString('Llamado', $csv);
    }
}
