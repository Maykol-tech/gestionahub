<?php

namespace Tests\Feature;

use App\Models\BlogArticulo;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Editor del blog del superadmin: borrador, programar, publicar, limpieza de HTML y lectura desde la landing. */
class BlogEditorTest extends TestCase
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

    public function test_la_migracion_copia_los_articulos_de_ejemplo_y_la_landing_los_lee_de_la_tabla(): void
    {
        $this->assertSame(9, BlogArticulo::visibles()->count());
        $this->get('/landing')->assertOk()->assertSee('/blog/arqueo-de-caja-cuadra-tu-dinero-cada-dia', false);
        $this->get('/blog/arqueo-de-caja-cuadra-tu-dinero-cada-dia')->assertOk()
            ->assertSee('Arqueo de caja: cuadra tu dinero cada día en minutos')
            ->assertSee('<h2>¿Qué es el arqueo de caja?</h2>', false);
    }

    public function test_borrador_no_se_ve_y_al_publicar_aparece_en_la_landing(): void
    {
        $this->actingAs($this->super)->post('/superadmin/blog', [
            'titulo' => 'Cómo vender más en diciembre',
            'resumen' => 'Ideas para la campaña navideña.',
            'contenido' => '<h2>Prepárate</h2><p>Arma tus combos <strong>con tiempo</strong>.</p>',
            'etiqueta' => 'Ventas', 'autor' => 'Equipo', 'accion' => 'borrador',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $a = BlogArticulo::where('slug', 'como-vender-mas-en-diciembre')->firstOrFail();
        $this->assertSame('borrador', $a->estado);
        auth()->logout();
        $this->get('/blog/como-vender-mas-en-diciembre')->assertNotFound();
        $this->get('/landing')->assertDontSee('Cómo vender más en diciembre');

        $this->actingAs($this->super)->put("/superadmin/blog/{$a->id}", [
            'titulo' => $a->titulo, 'slug' => $a->slug, 'contenido' => $a->contenido_html, 'etiqueta' => 'Ventas', 'accion' => 'publicar',
            'portada' => UploadedFile::fake()->image('portada.jpg', 1200, 600),
        ])->assertRedirect()->assertSessionHasNoErrors();

        $a->refresh();
        $this->assertSame('publicado', $a->estado);
        $this->assertNotNull($a->portada);
        Storage::disk('public')->assertExists($a->portada);
        auth()->logout();
        $this->get('/landing')->assertSee('Cómo vender más en diciembre');
        $this->get('/blog/como-vender-mas-en-diciembre')->assertOk()->assertSee('<strong>con tiempo</strong>', false)->assertSee('Ventas');
    }

    public function test_programado_se_ve_solo_cuando_llega_la_fecha(): void
    {
        $this->actingAs($this->super)->post('/superadmin/blog', [
            'titulo' => 'Artículo del futuro', 'contenido' => '<p>Hola</p>',
            'accion' => 'programar', 'publicar_en' => now()->addDay()->format('Y-m-d\TH:i'),
        ])->assertSessionHasNoErrors();
        auth()->logout();

        $this->get('/blog/articulo-del-futuro')->assertNotFound();
        $this->travel(2)->days();
        $this->get('/blog/articulo-del-futuro')->assertOk();
    }

    public function test_programar_exige_fecha_futura(): void
    {
        $this->actingAs($this->super)->post('/superadmin/blog', [
            'titulo' => 'Sin fecha', 'contenido' => '<p>x</p>', 'accion' => 'programar', 'publicar_en' => now()->subDay()->format('Y-m-d\TH:i'),
        ])->assertSessionHasErrors('publicar_en');
        $this->assertFalse(BlogArticulo::where('titulo', 'Sin fecha')->exists());
    }

    public function test_el_html_se_limpia_sin_scripts_ni_eventos(): void
    {
        $this->actingAs($this->super)->post('/superadmin/blog', [
            'titulo' => 'Seguro', 'accion' => 'publicar',
            'contenido' => '<p onclick="alert(1)">Texto</p><script>alert("x")</script><a href="javascript:alert(1)">mal</a><a href="https://ejemplo.pe">bien</a><iframe src="https://x"></iframe>',
        ])->assertSessionHasNoErrors();

        $html = BlogArticulo::where('slug', 'seguro')->value('contenido_html');
        $this->assertStringNotContainsString('<script', $html);
        $this->assertStringNotContainsString('onclick', $html);
        $this->assertStringNotContainsString('javascript:', $html);
        $this->assertStringNotContainsString('<iframe', $html);
        $this->assertStringContainsString('href="https://ejemplo.pe"', $html);
    }

    public function test_slug_repetido_o_invalido_se_rechaza(): void
    {
        $this->actingAs($this->super)->post('/superadmin/blog', [
            'titulo' => 'Otro', 'slug' => 'whatsapp-para-vender-mas', 'accion' => 'borrador',
        ])->assertSessionHasErrors('slug');
        $this->actingAs($this->super)->post('/superadmin/blog', [
            'titulo' => 'Otro', 'slug' => 'Con Espacios', 'accion' => 'borrador',
        ])->assertSessionHasErrors('slug');
    }

    public function test_vista_previa_muestra_lo_escrito_sin_guardar(): void
    {
        $antes = BlogArticulo::count();
        $this->actingAs($this->super)->post('/superadmin/blog/vista-previa', [
            'titulo' => 'Borrador en prueba', 'contenido' => '<p>Contenido de prueba</p><script>x</script>',
        ])->assertOk()->assertSee('Borrador en prueba')->assertSee('Contenido de prueba')->assertDontSee('<script>x</script>', false);
        $this->assertSame($antes, BlogArticulo::count());
    }

    public function test_eliminar_y_permisos(): void
    {
        $a = BlogArticulo::firstOrFail();
        $this->actingAs($this->super)->get('/superadmin/blog')->assertOk()->assertSee($a->titulo);
        $this->actingAs($this->super)->get("/superadmin/blog/{$a->id}/editar")->assertOk();
        $this->actingAs($this->super)->delete("/superadmin/blog/{$a->id}")->assertRedirect();
        $this->assertNull(BlogArticulo::find($a->id));

        $vendedor = User::where('email', 'vendedor@gestionahub.pe')->firstOrFail();
        $this->actingAs($vendedor)->get('/superadmin/blog')->assertForbidden();
        $this->actingAs($vendedor)->post('/superadmin/blog', ['titulo' => 'x', 'accion' => 'publicar'])->assertForbidden();
    }

    public function test_subir_imagen_al_contenido_la_guarda_en_disco_y_devuelve_su_url(): void
    {
        $r = $this->actingAs($this->super)->postJson('/superadmin/blog/imagen', [
            'imagen' => UploadedFile::fake()->image('foto.png', 900, 500),
        ])->assertOk()->assertJsonPath('success', true);

        $url = $r->json('data.url');
        $this->assertStringContainsString('/storage/blog/contenido/', $url);
        $this->assertStringNotContainsString('base64', $url);
        Storage::disk('public')->assertExists(str_replace(Storage::disk('public')->url(''), '', $url));
    }

    public function test_imagenes_con_tipo_o_tamano_invalido_se_rechazan_con_mensaje_claro(): void
    {
        $this->actingAs($this->super)->postJson('/superadmin/blog/imagen', ['imagen' => UploadedFile::fake()->create('doc.pdf', 100, 'application/pdf')])
            ->assertUnprocessable()->assertJsonPath('errors.imagen.0', 'El archivo debe ser una imagen.');
        $this->actingAs($this->super)->postJson('/superadmin/blog/imagen', ['imagen' => UploadedFile::fake()->image('anim.gif')])
            ->assertUnprocessable()->assertJsonPath('errors.imagen.0', 'La imagen debe ser JPG, PNG o WebP.');
        $this->actingAs($this->super)->postJson('/superadmin/blog/imagen', ['imagen' => UploadedFile::fake()->image('grande.jpg')->size(3500)])
            ->assertUnprocessable()->assertJsonPath('errors.imagen.0', 'La imagen no puede pesar más de 3 MB.');

        $this->actingAs($this->super)->post('/superadmin/blog', [
            'titulo' => 'Con portada pesada', 'accion' => 'borrador', 'portada' => UploadedFile::fake()->image('p.jpg')->size(3500),
        ])->assertSessionHasErrors(['portada' => 'La portada no puede pesar más de 3 MB.']);
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_el_purificador_deja_las_imagenes_subidas_y_bloquea_base64_y_scripts(): void
    {
        $subida = Storage::disk('public')->url('blog/contenido/foto.png');
        $this->actingAs($this->super)->post('/superadmin/blog', [
            'titulo' => 'Con imagenes', 'accion' => 'publicar',
            'contenido' => '<p>Texto</p><p><img src="' . $subida . '" alt="Foto" onerror="alert(1)"></p>'
                . '<p><img src="data:image/png;base64,iVBORw0KGgo="></p><p><img src="javascript:alert(1)"></p>'
                . '<script>alert(1)</script><iframe src="https://x.test"></iframe><p onclick="alert(1)">Clic</p>',
        ])->assertSessionHasNoErrors();

        $html = BlogArticulo::where('slug', 'con-imagenes')->value('contenido_html');
        $this->assertStringContainsString('<img src="' . $subida . '" alt="Foto"', $html);
        $this->assertSame(1, substr_count($html, '<img'));
        foreach (['base64', 'javascript:', '<script', '<iframe', 'onclick', 'onerror'] as $prohibido) {
            $this->assertStringNotContainsString($prohibido, $html);
        }
        auth()->logout();
        $this->get('/blog/con-imagenes')->assertOk()->assertSee('<img src="' . $subida . '" alt="Foto"', false);
    }

    public function test_la_portada_se_ve_en_la_lista_la_tarjeta_y_el_articulo(): void
    {
        $this->actingAs($this->super)->post('/superadmin/blog', [
            'titulo' => 'Articulo con portada', 'contenido' => '<p>Hola</p>', 'accion' => 'publicar',
            'portada' => UploadedFile::fake()->image('portada.webp', 1200, 600),
        ])->assertSessionHasNoErrors();
        $a = BlogArticulo::where('slug', 'articulo-con-portada')->firstOrFail();
        $this->assertStringStartsWith('blog/', $a->portada);
        Storage::disk('public')->assertExists($a->portada);
        $url = Storage::disk('public')->url($a->portada);

        $this->actingAs($this->super)->get('/superadmin/blog')->assertSee($url, false);
        auth()->logout();
        $this->get('/landing')->assertSee('<img src="' . $url . '"', false);
        $this->get('/blog/articulo-con-portada')->assertSee('class="portada"', false)->assertSee($url, false);

        // Quitar la portada borra el archivo
        $this->actingAs($this->super)->put("/superadmin/blog/{$a->id}", [
            'titulo' => $a->titulo, 'slug' => $a->slug, 'contenido' => '<p>Hola</p>', 'accion' => 'publicar', 'quitar_portada' => 1,
        ])->assertSessionHasNoErrors();
        $this->assertNull($a->fresh()->portada);
        Storage::disk('public')->assertMissing($a->portada);
    }

    public function test_sin_portada_no_hay_imagen_rota(): void
    {
        $this->get('/blog/whatsapp-para-vender-mas')->assertOk()->assertDontSee('class="portada"', false)->assertDontSee('<img src=""', false);
        $html = $this->get('/landing')->assertOk()->getContent();
        $this->assertStringNotContainsString('<img src=""', $html);
        $this->assertStringContainsString('class="blog-img"', $html);
    }

    public function test_si_se_borran_todos_los_articulos_los_ejemplos_vuelven(): void
    {
        BlogArticulo::query()->delete();
        $this->get('/blog/whatsapp-para-vender-mas')->assertOk();
    }
}
