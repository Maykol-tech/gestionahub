@extends('layouts.app')

@php
    $nuevo = ! $articulo->exists;
    $accionForm = $nuevo ? route('superadmin.blog.guardar') : route('superadmin.blog.actualizar', $articulo);
    $accionPrevia = $nuevo ? route('superadmin.blog.previa') : route('superadmin.blog.previa.articulo', $articulo);
    $programadoEn = old('publicar_en', $articulo->estado === 'programado' && $articulo->publicado_en ? $articulo->publicado_en->format('Y-m-d\TH:i') : '');
    $estadoActual = $articulo->exists ? $articulo->estadoVisible() : 'borrador';
@endphp

@section('titulo', $nuevo ? 'Nuevo artículo' : 'Editar artículo')
@section('subtitulo', 'Escribe con formato; el texto se limpia antes de publicarse')

@section('acciones')
    <a class="btn btn-g" href="{{ route('superadmin.landing', ['tab' => 'blog']) }}"><x-icon name="chev-l" size="15" /> Volver al blog de la landing</a>
@endsection

@push('styles')
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/quill@2.0.3/dist/quill.snow.css">
    <style>
        .ed { display:grid; grid-template-columns:minmax(0, 1fr) 320px; gap:16px; align-items:start; }
        .ed-main { padding:0; overflow:hidden; }
        .ed-titulo { width:100%; border:0; border-bottom:1px solid var(--border); padding:20px 22px; font:inherit; font-size:26px; font-weight:800; letter-spacing:-.02em; color:var(--fg); outline:none; }
        .ed-titulo::placeholder { color:var(--fg3); }
        .ed .ql-toolbar.ql-snow { border:0; border-bottom:1px solid var(--border); padding:10px 16px; font-family:inherit; position:sticky; top:0; background:#fff; z-index:2; }
        .ed .ql-container.ql-snow { border:0; font-family:'Source Serif 4', Georgia, serif; font-size:18px; }
        .ed .ql-editor { min-height:460px; padding:22px; line-height:1.7; color:#1F2A3D; }
        .ed .ql-editor h2, .ed .ql-editor h3 { font-family:Inter, system-ui, sans-serif; color:var(--fg); margin:1.1em 0 .35em; }
        .ed .ql-editor > :first-child { margin-top:0; }
        .ed .ql-editor p { margin:0 0 .8em; }
        .ed .ql-editor.ql-blank::before { left:22px; font-style:normal; color:var(--fg3); }
        .ed .ql-editor img { max-width:100%; border-radius:10px; }
        .ed #editor.subiendo { opacity:.6; cursor:progress; }
        .ed-side { display:grid; gap:12px; position:sticky; top:12px; }
        .ed-side .panel { padding:14px; }
        .ed-side .lbl { margin-top:10px; }
        .ed-side .lbl:first-of-type { margin-top:0; }
        .ed-acc { display:grid; gap:8px; }
        .ed-acc .btn { justify-content:center; width:100%; }
        .ed-fila { display:grid; grid-template-columns:1fr 1fr; gap:8px; }
        .ed-est { display:flex; align-items:center; justify-content:space-between; font-size:13px; color:var(--fg2); margin-bottom:10px; }
        .est { display:inline-block; font-size:11px; font-weight:700; border-radius:99px; padding:3px 10px; }
        .est-publicado { background:var(--greenl); color:#15803D; }
        .est-programado { background:var(--ambl); color:#92400E; }
        .est-borrador { background:var(--surface2); color:var(--fg2); }
        .ed-prog { border:1px dashed var(--border); border-radius:10px; padding:10px; background:var(--surface3); }
        .ed-portada { border:1px dashed var(--border); border-radius:12px; overflow:hidden; background:var(--surface3); aspect-ratio:16/9; display:grid; place-items:center; color:var(--fg3); font-size:12px; text-align:center; cursor:pointer; }
        .ed-portada img { width:100%; height:100%; object-fit:cover; display:block; }
        .ed-ayuda { font-size:11px; color:var(--fg3); margin-top:4px; }
        .ed-cont { font-size:11px; color:var(--fg3); text-align:right; margin-top:2px; }
        @media (max-width:1100px) { .ed { grid-template-columns:1fr; } .ed-side { position:static; } }
        /* Vista previa en un panel sobre el editor (no cambia de página) */
        .vp { position:fixed; inset:0; z-index:80; background:rgba(15,23,42,.55); display:flex; padding:24px; animation:vpIn .15s ease both; }
        .vp[hidden] { display:none; }
        .vp-caja { background:#fff; border-radius:16px; width:100%; max-width:1200px; margin:0 auto; display:flex; flex-direction:column; overflow:hidden; box-shadow:0 24px 60px rgba(15,23,42,.3); }
        .vp-cab { display:flex; align-items:center; gap:12px; padding:12px 16px; border-bottom:1px solid var(--border); }
        .vp-cab strong { font-size:14px; color:var(--fg); }
        .vp-cab span { font-size:12px; color:var(--fg3); flex:1; }
        .vp-cuerpo { position:relative; flex:1; background:var(--surface); }
        .vp-cuerpo iframe { width:100%; height:100%; border:0; display:block; background:#fff; }
        .vp-estado { position:absolute; inset:0; display:grid; place-items:center; font-size:13px; color:var(--fg2); background:#fff; text-align:center; padding:20px; }
        .vp-estado[hidden] { display:none; }
        @keyframes vpIn { from { opacity:0; } to { opacity:1; } }
        @media (max-width:720px) { .vp { padding:0; } .vp-caja { border-radius:0; } }
    </style>
@endpush

@section('contenido')
    @if (session('ok'))<div class="panel fade-in" style="padding:12px 16px;margin-bottom:12px;color:#15803D;font-weight:600;">{{ session('ok') }}</div>@endif
    @if ($errors->any())<div class="panel fade-in" style="padding:12px 16px;margin-bottom:12px;color:#B91C1C;">@foreach ($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>@endif

    <form method="POST" action="{{ $accionForm }}" enctype="multipart/form-data" id="form-blog"
          x-data="{ programar: {{ $programadoEn ? 'true' : 'false' }}, resumen: @js(old('resumen', $articulo->resumen ?? '')), portada: @js($articulo->portadaUrl()), quitar: false }">
        @csrf
        @unless ($nuevo) @method('PUT') @endunless
        <input type="hidden" name="contenido" id="contenido">
        <input type="hidden" name="quitar_portada" :value="quitar ? 1 : 0">

        <div class="ed">
            <div class="panel ed-main fade-in">
                <input class="ed-titulo" name="titulo" value="{{ old('titulo', $articulo->titulo) }}" placeholder="Título del artículo" maxlength="180" required aria-label="Título">
                <div id="editor">{!! \Mews\Purifier\Facades\Purifier::clean((string) old('contenido', $articulo->contenido_html), 'blog') !!}</div>
            </div>

            <aside class="ed-side fade-in">
                <div class="panel">
                    <div class="ed-est"><span>Estado</span><span class="est est-{{ $estadoActual }}">{{ \App\Models\BlogArticulo::ESTADOS[$estadoActual] }}</span></div>
                    <div class="ed-acc">
                        <div class="ed-fila">
                            <button class="btn btn-g" type="button" id="btn-previa" data-url="{{ $accionPrevia }}"><x-icon name="eye" size="15" /> Vista previa</button>
                            <button class="btn btn-g" type="submit" name="accion" value="borrador" formnovalidate>Guardar borrador</button>
                        </div>
                        <button class="btn btn-g" type="button" @click="programar = ! programar"><x-icon name="calendar" size="15" /> Programar</button>
                        <div class="ed-prog" x-show="programar" x-cloak>
                            <label class="lbl" for="publicar_en">Publicar el</label>
                            <input class="inp" type="datetime-local" id="publicar_en" name="publicar_en" value="{{ $programadoEn }}" min="{{ now()->addMinutes(5)->format('Y-m-d\TH:i') }}">
                            <button class="btn btn-p" type="submit" name="accion" value="programar" style="width:100%;justify-content:center;margin-top:8px;">Programar publicación</button>
                        </div>
                        <button class="btn btn-p" type="submit" name="accion" value="publicar"><x-icon name="check" size="15" /> {{ $estadoActual === 'publicado' ? 'Actualizar publicación' : 'Publicar' }}</button>
                    </div>
                    @if ($articulo->exists && $articulo->visible())
                        <a href="{{ url('/blog/' . $articulo->slug) }}" target="_blank" rel="noopener" style="display:block;margin-top:10px;font-size:13px;font-weight:600;">Ver en la landing</a>
                    @endif
                </div>

                <div class="panel">
                    <div class="sec-ttl">Detalles</div>
                    <label class="lbl" for="resumen">Resumen</label>
                    <textarea class="inp" id="resumen" name="resumen" rows="3" maxlength="300" x-model="resumen" placeholder="Una o dos frases para la tarjeta del blog"></textarea>
                    <div class="ed-cont"><span x-text="resumen.length"></span>/300</div>

                    <label class="lbl" for="etiqueta">Etiqueta</label>
                    <input class="inp" id="etiqueta" name="etiqueta" maxlength="40" value="{{ old('etiqueta', $articulo->etiqueta) }}" placeholder="Ej. Consejos, Ventas, SUNAT">

                    <label class="lbl" for="autor">Autor</label>
                    <input class="inp" id="autor" name="autor" maxlength="80" value="{{ old('autor', $articulo->autor) }}">

                    <label class="lbl" for="slug">Slug (dirección)</label>
                    <input class="inp" id="slug" name="slug" maxlength="80" value="{{ old('slug', $articulo->slug) }}" placeholder="se-crea-del-titulo" pattern="[a-z0-9]+(-[a-z0-9]+)*">
                    <div class="ed-ayuda">/blog/<span>{{ old('slug', $articulo->slug) ?: 'se-crea-del-titulo' }}</span> · minúsculas, números y guiones</div>
                </div>

                <div class="panel">
                    <div class="sec-ttl">Portada</div>
                    <label class="ed-portada" for="portada">
                        <template x-if="portada && ! quitar"><img :src="portada" alt="Portada"></template>
                        <span x-show="! portada || quitar">Subir imagen<br>JPG, PNG o WebP · hasta 3 MB</span>
                    </label>
                    <input type="file" id="portada" name="portada" accept="image/jpeg,image/png,image/webp" hidden
                           @change="const f = $event.target.files[0]; if (f) { if (! ['image/jpeg', 'image/png', 'image/webp'].includes(f.type)) { alert('La portada debe ser JPG, PNG o WebP.'); $event.target.value = ''; return; } if (f.size > 3 * 1024 * 1024) { alert('La portada no puede pesar más de 3 MB.'); $event.target.value = ''; return; } portada = URL.createObjectURL(f); quitar = false; }">
                    <div class="ed-fila" style="margin-top:8px;">
                        <button class="btn btn-g btn-sm" type="button" @click="document.getElementById('portada').click()">Cambiar</button>
                        <button class="btn btn-g btn-sm" type="button" x-show="portada && ! quitar" @click="quitar = true; document.getElementById('portada').value = ''">Quitar</button>
                    </div>
                </div>
            </aside>
        </div>
    </form>

    {{-- Vista previa: se abre sobre el editor, sin guardar ni cambiar de página --}}
    <div class="vp" id="vista-previa" hidden role="dialog" aria-modal="true" aria-labelledby="vp-titulo">
        <div class="vp-caja">
            <div class="vp-cab">
                <strong id="vp-titulo">Vista previa</strong>
                <span>Así se verá el artículo en la landing. Todavía no se guardó nada.</span>
                <button class="btn btn-g btn-sm" type="button" data-cerrar-previa><x-icon name="x" size="14" /> Cerrar</button>
            </div>
            <div class="vp-cuerpo">
                <iframe title="Vista previa del artículo"></iframe>
                <div class="vp-estado" hidden></div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/quill@2.0.3/dist/quill.js"></script>
<script>
// Vista previa en un panel sobre el editor: envía lo escrito (sin guardarlo) y muestra la página del artículo en un iframe
function prepararPrevia(form, sincronizar) {
    const boton = document.getElementById('btn-previa');
    const panel = document.getElementById('vista-previa');
    if (!boton || !panel) return;
    const marco = panel.querySelector('iframe');
    const estado = panel.querySelector('.vp-estado');
    let ultimoFoco = null;

    const mostrarEstado = (texto) => { estado.textContent = texto; estado.hidden = !texto; };
    const cerrar = () => {
        panel.hidden = true;
        marco.srcdoc = '';
        document.body.style.overflow = '';
        if (ultimoFoco) ultimoFoco.focus();
    };
    // Dentro de la vista previa no se navega: enlaces y formularios quedan inactivos
    marco.addEventListener('load', () => {
        const doc = marco.contentDocument;
        if (!doc) return;
        doc.addEventListener('click', (e) => { if (e.target.closest('a')) e.preventDefault(); }, true);
        doc.addEventListener('submit', (e) => e.preventDefault(), true);
    });

    boton.addEventListener('click', async () => {
        sincronizar();
        const datos = new FormData(form);
        datos.delete('accion');
        ultimoFoco = document.activeElement;
        panel.hidden = false;
        document.body.style.overflow = 'hidden';
        marco.srcdoc = '';
        mostrarEstado('Preparando la vista previa…');
        panel.querySelector('[data-cerrar-previa]').focus();
        try {
            const r = await fetch(boton.dataset.url, { method: 'POST', body: datos, headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } });
            if (!r.ok) {
                const j = await r.json().catch(() => ({}));
                const errores = j.errors ? Object.values(j.errors).flat() : [];
                mostrarEstado(errores[0] || j.message || 'No se pudo preparar la vista previa.');
                return;
            }
            marco.srcdoc = await r.text();
            mostrarEstado('');
        } catch (e) {
            mostrarEstado('No se pudo preparar la vista previa. Revisa tu conexión.');
        }
    });

    panel.querySelectorAll('[data-cerrar-previa]').forEach((b) => b.addEventListener('click', cerrar));
    panel.addEventListener('click', (e) => { if (e.target === panel) cerrar(); });
    document.addEventListener('keydown', (e) => { if (e.key === 'Escape' && !panel.hidden) cerrar(); });
}

(() => {
    const contenedor = document.getElementById('editor');
    const form = document.getElementById('form-blog');
    const oculto = document.getElementById('contenido');
    if (!contenedor || !form) return;

    // Sin el CDN de Quill el formulario sigue funcionando con un área de texto simple (HTML)
    if (typeof window.Quill !== 'function') {
        const ta = document.createElement('textarea');
        ta.className = 'inp'; ta.rows = 18; ta.style.cssText = 'border:0;border-radius:0;font-family:monospace;';
        ta.value = contenedor.innerHTML.trim();
        contenedor.replaceWith(ta);
        form.addEventListener('submit', () => { oculto.value = ta.value; });
        prepararPrevia(form, () => { oculto.value = ta.value; });
        return;
    }

    // Imágenes dentro del texto: se suben al servidor (disco public) y se inserta su URL. Nunca base64.
    const TIPOS = ['image/jpeg', 'image/png', 'image/webp'];
    const MAX = 3 * 1024 * 1024;
    const revisar = (f) => {
        if (!TIPOS.includes(f.type)) return 'La imagen debe ser JPG, PNG o WebP.';
        if (f.size > MAX) return 'La imagen no puede pesar más de 3 MB.';
        return '';
    };
    const subir = async (archivos, indice) => {
        let pos = indice ?? (quill.getSelection(true)?.index ?? quill.getLength());
        for (const f of archivos) {
            const error = revisar(f);
            if (error) { alert(error); continue; }
            contenedor.classList.add('subiendo');
            try {
                const datos = new FormData(); datos.append('imagen', f);
                const r = await fetch(@js(route('superadmin.blog.imagen')), { method: 'POST', body: datos, headers: { 'X-CSRF-TOKEN': gh.csrf, 'Accept': 'application/json' } });
                const j = await r.json().catch(() => ({}));
                if (!r.ok || !j.data) {
                    alert((j.errors && j.errors.imagen && j.errors.imagen[0]) || j.message || 'No se pudo subir la imagen.');
                    continue;
                }
                quill.insertEmbed(pos, 'image', j.data.url, 'user');
                quill.setSelection(++pos);
            } finally {
                contenedor.classList.remove('subiendo');
            }
        }
    };
    const elegirImagen = () => {
        const input = document.createElement('input');
        input.type = 'file'; input.accept = TIPOS.join(','); input.multiple = true;
        input.onchange = () => subir([...input.files]);
        input.click();
    };

    const quill = new Quill(contenedor, {
        theme: 'snow',
        placeholder: 'Escribe tu artículo aquí…',
        modules: {
            toolbar: {
                container: [
                    [{ header: [2, 3, false] }],
                    ['bold', 'italic', 'underline', 'strike'],
                    [{ list: 'ordered' }, { list: 'bullet' }],
                    ['blockquote', 'link', 'image'],
                    ['clean'],
                ],
                handlers: { image: elegirImagen },
            },
            // Arrastrar o pegar un archivo de imagen: también se sube al servidor (Quill lo metería en base64)
            uploader: { mimetypes: TIPOS, handler: (rango, archivos) => subir(archivos, rango.index) },
        },
    });

    // HTML pegado con imágenes en base64 (Word, otras webs): esas imágenes se descartan
    const Delta = Quill.import('delta');
    quill.clipboard.addMatcher('IMG', (nodo, delta) => {
        const src = nodo.getAttribute('src') || '';
        if (/^https?:\/\//i.test(src) || src.startsWith('/')) return delta;
        alert('Una imagen pegada no se pudo copiar. Súbela con el botón de imagen de la barra.');
        return new Delta();
    });

    // HTML semántico (listas <ul>/<ol>); Quill 2.0.3 convierte los espacios en &nbsp;: se devuelven a espacios normales
    const sincronizar = () => {
        const vacio = quill.getText().trim() === '' && !quill.root.querySelector('img');
        oculto.value = vacio ? '' : quill.getSemanticHTML().replace(/&nbsp;/g, ' ').replace(/\u00a0/g, ' ');
    };
    form.addEventListener('submit', sincronizar);
    prepararPrevia(form, sincronizar);

    // Slug sugerido mientras no se haya escrito uno
    const titulo = form.querySelector('[name="titulo"]'), slug = document.getElementById('slug');
    const ayuda = slug.parentElement.querySelector('.ed-ayuda span');
    const aSlug = (t) => t.toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '').replace(/[^a-z0-9]+/g, '-').replace(/^-+|-+$/g, '').slice(0, 70);
    titulo.addEventListener('input', () => { if (!slug.value) ayuda.textContent = aSlug(titulo.value) || 'se-crea-del-titulo'; });
    slug.addEventListener('input', () => { ayuda.textContent = slug.value || aSlug(titulo.value) || 'se-crea-del-titulo'; });
})();
</script>
@endpush
