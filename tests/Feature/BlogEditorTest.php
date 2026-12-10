<?php

namespace Tests\Feature;

use App\Models\BlogArticulo;
use App\Models\LandingContenido;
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

    public function test_la_vista_previa_se_abre_en_un_panel_de_la_misma_pagina(): void
    {
        $a = BlogArticulo::firstOrFail();
        $html = $this->actingAs($this->super)->get("/superadmin/blog/{$a->id}/editar")->assertOk()->getContent();
        $this->assertStringNotContainsString('formtarget="_blank"', $html);
        $this->assertStringContainsString('id="btn-previa" data-url="' . route('superadmin.blog.previa.articulo', $a) . '"', $html);
        $this->assertStringContainsString('id="vista-previa" hidden role="dialog"', $html);
        $this->assertStringContainsString('<iframe title="Vista previa del artículo"></iframe>', $html);

        // Lo que pide el panel (fetch con _method=PUT, como envía el formulario)
        $this->actingAs($this->super)->post("/superadmin/blog/{$a->id}/vista-previa", ['_method' => 'PUT', 'titulo' => 'Cambio sin guardar', 'contenido' => '<p>Hola</p>'])
            ->assertOk()->assertSee('Cambio sin guardar');
        $this->assertNotSame('Cambio sin guardar', $a->fresh()->titulo);

        // Un error de validación vuelve como JSON para mostrarlo dentro del panel
        $this->actingAs($this->super)->postJson('/superadmin/blog/vista-previa', ['titulo' => str_repeat('a', 181)])
            ->assertStatus(422)->assertJsonValidationErrors('titulo');
    }

    public function test_la_vista_previa_muestra_la_portada_elegida_o_quitada_sin_guardarla(): void
    {
        $this->actingAs($this->super)->post('/superadmin/blog', [
            'titulo' => 'Con portada', 'contenido' => '<p>Hola</p>', 'accion' => 'borrador',
            'portada' => UploadedFile::fake()->image('portada.jpg', 800, 400),
        ])->assertSessionHasNoErrors();
        $a = BlogArticulo::where('slug', 'con-portada')->firstOrFail();
        $guardada = Storage::disk('public')->url($a->portada);
        $archivos = count(Storage::disk('public')->allFiles());

        $this->actingAs($this->super)->post("/superadmin/blog/{$a->id}/vista-previa", ['titulo' => 'Con portada', 'contenido' => '<p>Hola</p>'])
            ->assertSee($guardada, false);
        $this->actingAs($this->super)->post("/superadmin/blog/{$a->id}/vista-previa", ['titulo' => 'Con portada', 'contenido' => '<p>Hola</p>', 'quitar_portada' => 1])
            ->assertOk()->assertDontSee('class="portada"', false);
        $this->actingAs($this->super)->post("/superadmin/blog/{$a->id}/vista-previa", [
            'titulo' => 'Con portada', 'contenido' => '<p>Hola</p>', 'portada' => UploadedFile::fake()->image('nueva.png', 800, 400),
        ])->assertOk()->assertSee('<img src="data:image/png;base64,', false)->assertDontSee($guardada, false);

        // Nada se guardó: ni archivos nuevos ni cambios en el artículo
        $this->assertSame($archivos, count(Storage::disk('public')->allFiles()));
        $this->assertSame($a->portada, $a->fresh()->portada);

        $this->actingAs($this->super)->postJson('/superadmin/blog/vista-previa', ['portada' => UploadedFile::fake()->create('doc.pdf', 10, 'application/pdf')])
            ->assertStatus(422)->assertJsonValidationErrors(['portada' => 'La portada debe ser JPG, PNG o WebP.']);
    }

    public function test_eliminar_y_permisos(): void
    {
        $a = BlogArticulo::firstOrFail();
        $this->actingAs($this->super)->get('/superadmin/landing?tab=blog')->assertOk()->assertSee($a->titulo);
        $this->actingAs($this->super)->get("/superadmin/blog/{$a->id}/editar")->assertOk();
        $this->actingAs($this->super)->delete("/superadmin/blog/{$a->id}")->assertRedirect('/superadmin/landing?tab=blog')->assertSessionHas('ok', 'Artículo eliminado.');
        $this->assertNull(BlogArticulo::find($a->id));

        $vendedor = User::where('email', 'vendedor@gestionahub.pe')->firstOrFail();
        $this->actingAs($vendedor)->get('/superadmin/blog')->assertForbidden();
        $this->actingAs($vendedor)->get('/superadmin/landing?tab=blog')->assertForbidden();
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

        $this->actingAs($this->super)->get('/superadmin/landing?tab=blog')->assertSee($url, false);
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

    /** Tarjetas de la sección de blog de la landing (cada una enlaza a /blog/{slug}). */
    private function tarjetasLanding(): int
    {
        return substr_count($this->get('/landing')->assertOk()->getContent(), 'class="blog-card');
    }

    public function test_la_seccion_por_defecto_muestra_el_titulo_y_los_9_articulos_como_antes(): void
    {
        $this->actingAs($this->super)->get('/superadmin/landing?tab=blog')->assertOk()
            ->assertSee('Configuración de la sección')
            ->assertSee('value="Consejos para tu negocio"', false)
            ->assertSee('<option value="9" selected>', false);

        auth()->logout();
        $this->get('/landing')->assertOk()->assertSee('Consejos para tu negocio');
        $this->assertSame(9, $this->tarjetasLanding());
    }

    public function test_guardar_la_seccion_cambia_titulo_y_cantidad_en_la_landing(): void
    {
        $this->actingAs($this->super)->put('/superadmin/blog/seccion', ['titulo' => 'Aprende a vender más', 'cantidad' => 4])
            ->assertRedirect('/superadmin/landing?tab=blog')->assertSessionHas('ok');

        $this->assertSame(['titulo' => 'Aprende a vender más', 'cantidad' => 4], LandingContenido::query()->where('seccion', 'blog')->value('contenido'));
        auth()->logout();
        $this->get('/landing')->assertSee('Aprende a vender más');
        $this->assertSame(4, $this->tarjetasLanding());

        // Título vacío: vuelve al de por defecto
        $this->actingAs($this->super)->put('/superadmin/blog/seccion', ['titulo' => '', 'cantidad' => 3]);
        auth()->logout();
        $this->get('/landing')->assertSee('Consejos para tu negocio');
        $this->assertSame(3, $this->tarjetasLanding());
    }

    public function test_la_cantidad_tambien_limita_los_articulos_de_ejemplo(): void
    {
        BlogArticulo::query()->delete();
        LandingContenido::guardar('blog', ['titulo' => 'Consejos para tu negocio', 'cantidad' => 6]);
        $this->assertSame(6, $this->tarjetasLanding());
    }

    public function test_un_titulo_guardado_antes_en_el_editor_de_la_landing_se_conserva(): void
    {
        // Fila guardada por la antigua pestaña Blog del editor de la landing (con la URL de WordPress)
        LandingContenido::guardar('blog', ['url' => '', 'titulo' => 'Tips para emprendedores', 'cantidad' => 6]);

        $this->actingAs($this->super)->get('/superadmin/landing?tab=blog')->assertSee('value="Tips para emprendedores"', false)->assertSee('<option value="6" selected>', false);
        auth()->logout();
        $this->get('/landing')->assertSee('Tips para emprendedores');
        $this->assertSame(6, $this->tarjetasLanding());
    }

    public function test_la_seccion_valida_la_cantidad_y_es_solo_para_superadmin(): void
    {
        $this->actingAs($this->super)->from('/superadmin/landing?tab=blog')->put('/superadmin/blog/seccion', ['titulo' => 'X', 'cantidad' => 7])
            ->assertRedirect('/superadmin/landing?tab=blog')->assertSessionHasErrors(['cantidad' => 'Elige 3, 4, 6 o 9 artículos.']);
        $this->actingAs($this->super)->put('/superadmin/blog/seccion', ['titulo' => str_repeat('a', 121), 'cantidad' => 3])->assertSessionHasErrors('titulo');
        $this->assertNull(LandingContenido::query()->where('seccion', 'blog')->value('contenido'));

        $vendedor = User::where('email', 'vendedor@gestionahub.pe')->firstOrFail();
        $this->actingAs($vendedor)->put('/superadmin/blog/seccion', ['titulo' => 'X', 'cantidad' => 3])->assertForbidden();
    }

    public function test_la_pestana_blog_del_editor_de_la_landing_gestiona_el_blog_sin_wordpress(): void
    {
        $html = $this->actingAs($this->super)->get('/superadmin/landing?tab=blog')->assertOk()->getContent();
        $this->assertStringContainsString("tab === 'blog'", $html);
        $this->assertStringContainsString('Configuración de la sección', $html);
        $this->assertStringContainsString('href="' . route('superadmin.blog.crear') . '"', $html);
        $this->assertStringContainsString('Arqueo de caja: cuadra tu dinero cada día en minutos', $html);
        $this->assertStringContainsString('href="' . route('superadmin.blog.editar', BlogArticulo::firstOrFail()) . '"', $html);
        $this->assertStringContainsString(", 'blog')\"", str_replace(['&#039;', '&quot;'], ["'", "'"], $html));
        $this->assertStringNotContainsString('WordPress', $html);
        $this->assertStringNotContainsString('wp-json', $html);

        // Sin ?tab abre la primera pestaña; una pestaña desconocida también
        $this->assertStringContainsString(", 'textos')\"", str_replace(['&#039;', '&quot;'], ["'", "'"], $this->actingAs($this->super)->get('/superadmin/landing?tab=otra')->getContent()));

        // El guardado de listas del CMS ya no acepta el antiguo tipo "blog" de WordPress
        $this->actingAs($this->super)->postJson('/superadmin/landing/cms', ['tipo' => 'blog', 'url' => 'https://blog.test', 'cantidad' => 3])
            ->assertStatus(422)->assertJsonValidationErrors('tipo');
    }

    public function test_la_ruta_del_blog_lleva_a_la_pestana_y_guardar_vuelve_a_ella(): void
    {
        $this->actingAs($this->super)->get('/superadmin/blog')->assertRedirect('/superadmin/landing?tab=blog');
        $this->actingAs($this->super)->get('/superadmin/blog?estado=borrador&page=2')->assertRedirect('/superadmin/landing?tab=blog&estado=borrador&page=2');

        $this->actingAs($this->super)->post('/superadmin/blog', ['titulo' => 'Nuevo desde la pestaña', 'contenido' => '<p>Hola</p>', 'accion' => 'borrador'])
            ->assertRedirect('/superadmin/landing?tab=blog')->assertSessionHas('ok', 'Borrador guardado. No se ve en la landing hasta que lo publiques.');
        $a = BlogArticulo::where('slug', 'nuevo-desde-la-pestana')->firstOrFail();
        $this->actingAs($this->super)->put("/superadmin/blog/{$a->id}", ['titulo' => $a->titulo, 'slug' => $a->slug, 'contenido' => '<p>Hola</p>', 'accion' => 'publicar'])
            ->assertRedirect('/superadmin/landing?tab=blog')->assertSessionHas('ok', 'Artículo publicado. Ya se ve en la landing.');

        // El filtro por estado queda dentro de la pestaña
        $this->actingAs($this->super)->get('/superadmin/landing?tab=blog&estado=borrador')->assertOk()
            ->assertSee('href="' . e(route('superadmin.landing', ['tab' => 'blog', 'estado' => 'publicado'])) . '"', false);

        // El editor de artículos vuelve a la pestaña
        $this->actingAs($this->super)->get("/superadmin/blog/{$a->id}/editar")->assertOk()
            ->assertSee('href="' . route('superadmin.landing', ['tab' => 'blog']) . '"', false);
    }

    public function test_el_menu_lateral_ya_no_tiene_blog_y_marca_el_editor_de_la_landing(): void
    {
        $menu = fn (string $url) => $this->actingAs($this->super)->get($url)->assertOk()->getContent();

        $html = $menu('/superadmin/landing?tab=blog');
        $this->assertDoesNotMatchRegularExpression('#<a href="' . preg_quote(url('/superadmin/blog'), '#') . '" class="ni#', $html);
        $this->assertMatchesRegularExpression('#<a href="' . preg_quote(route('superadmin.landing'), '#') . '" class="ni on"#', $html);

        // Editando un artículo también queda marcado "Editor de la landing"
        $this->assertMatchesRegularExpression('#<a href="' . preg_quote(route('superadmin.landing'), '#') . '" class="ni on"#', $menu('/superadmin/blog/nuevo'));
    }
}
