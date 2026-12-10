<?php

namespace App\Http\Controllers\Superadmin;

use App\Http\Controllers\Controller;
use App\Models\BlogArticulo;
use App\Models\LandingContenido;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Mews\Purifier\Facades\Purifier;

/**
 * Editor del blog de la landing (solo superadmin).
 * El HTML del editor se limpia con mews/purifier (perfil "blog") antes de guardarlo o mostrarlo.
 */
class BlogController extends Controller
{
    /** Imágenes del blog (portada y contenido): JPG, PNG o WebP de hasta 3 MB. */
    public const IMAGEN_REGLAS = ['image', 'mimes:jpg,jpeg,png,webp', 'max:3072'];

    public const IMAGEN_MENSAJES = [
        'image' => 'El archivo debe ser una imagen.',
        'mimes' => 'La imagen debe ser JPG, PNG o WebP.',
        'max' => 'La imagen no puede pesar más de 3 MB.',
        'uploaded' => 'No se pudo subir la imagen (puede pesar más de lo permitido).',
    ];

    /** La gestión del blog vive en Editor de la landing > Blog: esta ruta lleva a esa pestaña. */
    public function index(Request $request): RedirectResponse
    {
        return redirect()->route('superadmin.landing', ['tab' => 'blog'] + array_filter($request->only('estado', 'page')));
    }

    /** Vuelve a la pestaña Blog del editor de la landing con un mensaje. */
    private function volver(string $mensaje): RedirectResponse
    {
        return redirect()->route('superadmin.landing', ['tab' => 'blog'])->with('ok', $mensaje);
    }

    /** Título y cantidad de artículos de la sección de blog de la landing (fila "blog" de landing_contenido). */
    public function guardarSeccion(Request $request): RedirectResponse
    {
        $datos = $request->validate([
            'titulo' => ['nullable', 'string', 'max:120'],
            'cantidad' => ['required', 'integer', Rule::in(LandingContenido::BLOG_CANTIDADES)],
        ], [
            'titulo.max' => 'El título de la sección no puede tener más de 120 caracteres.',
            'cantidad.required' => 'Elige cuántos artículos mostrar.',
            'cantidad.integer' => 'Elige cuántos artículos mostrar.',
            'cantidad.in' => 'Elige 3, 4, 6 o 9 artículos.',
        ]);

        LandingContenido::guardar('blog', [
            'titulo' => trim((string) ($datos['titulo'] ?? '')) ?: LandingContenido::DEFECTO['blog']['titulo'],
            'cantidad' => (int) $datos['cantidad'],
        ]);

        return $this->volver('Configuración de la sección guardada.');
    }

    public function crear()
    {
        return view('superadmin.blog.editor', ['articulo' => new BlogArticulo(['autor' => 'Equipo GestionaHub', 'estado' => 'borrador'])]);
    }

    public function editar(BlogArticulo $articulo)
    {
        return view('superadmin.blog.editor', ['articulo' => $articulo]);
    }

    public function guardar(Request $request, ?BlogArticulo $articulo = null): RedirectResponse
    {
        $articulo ??= new BlogArticulo;
        $datos = $this->validar($request, $articulo);

        $articulo->fill([
            'titulo' => $datos['titulo'],
            'slug' => $datos['slug'] ?: BlogArticulo::slugLibre($datos['titulo'], $articulo->id),
            'resumen' => $datos['resumen'] ?? null,
            'contenido_html' => $this->limpiar($datos['contenido'] ?? ''),
            'etiqueta' => $datos['etiqueta'] ?? null,
            'autor' => $datos['autor'] ?? null,
        ]);

        // Borrador / Programar / Publicar
        $accion = $datos['accion'];
        if ($accion === 'publicar') {
            $articulo->estado = 'publicado';
            $articulo->publicado_en = ($articulo->publicado_en && $articulo->publicado_en->lte(now())) ? $articulo->publicado_en : now();
        } elseif ($accion === 'programar') {
            $articulo->estado = 'programado';
            $articulo->publicado_en = Carbon::parse($datos['publicar_en'], config('app.timezone'));
        } else {
            $articulo->estado = 'borrador';
        }

        if ($request->boolean('quitar_portada') && $articulo->portada) {
            Storage::disk('public')->delete($articulo->portada);
            $articulo->portada = null;
        }
        if ($request->hasFile('portada')) {
            if ($articulo->portada) {
                Storage::disk('public')->delete($articulo->portada);
            }
            $articulo->portada = $request->file('portada')->store('blog', 'public');
        }

        $articulo->autor_id ??= $request->user()->id;
        $articulo->save();

        $mensaje = match ($articulo->estado) {
            'publicado' => 'Artículo publicado. Ya se ve en la landing.',
            'programado' => 'Artículo programado para el ' . $articulo->publicado_en->format('d/m/Y H:i') . '.',
            default => 'Borrador guardado. No se ve en la landing hasta que lo publiques.',
        };

        return $this->volver($mensaje);
    }

    /** Vista previa sin guardar: muestra la página del artículo con lo que hay en el formulario. */
    public function vistaPrevia(Request $request, ?BlogArticulo $articulo = null)
    {
        $datos = $request->validate([
            'titulo' => ['nullable', 'string', 'max:180'],
            'resumen' => ['nullable', 'string', 'max:300'],
            'contenido' => ['nullable', 'string', 'max:200000'],
            'etiqueta' => ['nullable', 'string', 'max:40'],
            'autor' => ['nullable', 'string', 'max:80'],
            'portada' => ['nullable', ...self::IMAGEN_REGLAS],
        ], $this->mensajes('portada', 'La portada'));

        // Portada tal como está en el formulario: la recién elegida (sin guardarla en disco), quitada o la guardada
        $portada = (string) $articulo?->portadaUrl();
        if ($request->boolean('quitar_portada')) {
            $portada = '';
        }
        if ($request->hasFile('portada')) {
            $f = $request->file('portada');
            $portada = 'data:' . $f->getMimeType() . ';base64,' . base64_encode((string) file_get_contents($f->getRealPath()));
        }

        $post = [
            'slug' => $articulo?->slug ?? 'vista-previa',
            'titulo' => ($datos['titulo'] ?? '') ?: 'Artículo sin título',
            'resumen' => (string) ($datos['resumen'] ?? ''),
            'fecha' => BlogArticulo::fechaCorta($articulo?->publicado_en ?? now()),
            'imagen' => $portada,
            'etiqueta' => (string) ($datos['etiqueta'] ?? ''),
            'autor' => (string) ($datos['autor'] ?? ''),
            'html' => $this->limpiar($datos['contenido'] ?? '') ?: '<p>Todavía no escribiste el contenido.</p>',
        ];

        return response()->view('publico.articulo', [
            'post' => $post,
            'contenido' => LandingContenido::todo(),
            'relacionados' => BlogArticulo::visibles()->latest('publicado_en')->take(3)->get()->map->tarjeta()->all(),
        ])->header('X-Robots-Tag', 'noindex');
    }

    /** Imagen insertada dentro del texto desde el editor. */
    public function imagen(Request $request): JsonResponse
    {
        $request->validate(
            ['imagen' => ['required', ...self::IMAGEN_REGLAS]],
            ['imagen.required' => 'Elige una imagen para subir.'] + $this->mensajes('imagen'),
        );
        $ruta = $request->file('imagen')->store('blog/contenido', 'public');

        return response()->json(['success' => true, 'data' => ['url' => Storage::disk('public')->url($ruta)], 'message' => 'OK']);
    }

    public function eliminar(BlogArticulo $articulo): RedirectResponse
    {
        if ($articulo->portada) {
            Storage::disk('public')->delete($articulo->portada);
        }
        $articulo->delete();

        return $this->volver('Artículo eliminado.');
    }

    private function validar(Request $request, BlogArticulo $articulo): array
    {
        $request->merge(['slug' => trim((string) $request->input('slug'))]);

        return $request->validate([
            'titulo' => ['required', 'string', 'max:180'],
            'slug' => ['nullable', 'string', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/', 'min:2', 'max:80', Rule::unique('blog_articulos', 'slug')->ignore($articulo->id)],
            'resumen' => ['nullable', 'string', 'max:300'],
            'contenido' => ['nullable', 'string', 'max:200000'],
            'etiqueta' => ['nullable', 'string', 'max:40'],
            'autor' => ['nullable', 'string', 'max:80'],
            'portada' => ['nullable', ...self::IMAGEN_REGLAS],
            'accion' => ['required', 'in:borrador,programar,publicar'],
            'publicar_en' => ['nullable', 'required_if:accion,programar', 'date', 'after:now'],
        ], [
            'slug.regex' => 'El slug solo puede tener minúsculas, números y guiones (ej. mi-primer-articulo).',
            'slug.unique' => 'Ya hay otro artículo con ese slug.',
            'publicar_en.required_if' => 'Elige la fecha y hora para programar la publicación.',
            'publicar_en.after' => 'La fecha programada debe ser futura.',
        ] + $this->mensajes('portada', 'La portada'));
    }

    /** Mensajes de validación de imagen para un campo ("La portada debe ser JPG..."). */
    private function mensajes(string $campo, string $sujeto = 'La imagen'): array
    {
        return collect(self::IMAGEN_MENSAJES)
            ->mapWithKeys(fn ($m, $regla) => ["{$campo}.{$regla}" => str_replace('La imagen', $sujeto, $m)])
            ->all();
    }

    /** HTML limpio: solo etiquetas de texto permitidas; los enlaces externos se abren en otra pestaña. */
    private function limpiar(string $html): string
    {
        $limpio = trim((string) Purifier::clean($html, 'blog'));
        // Párrafos vacíos que deja el editor
        $limpio = preg_replace('#<p>(\s|&nbsp;|<br\s*/?>)*</p>#i', '', $limpio);

        return trim((string) $limpio);
    }
}
