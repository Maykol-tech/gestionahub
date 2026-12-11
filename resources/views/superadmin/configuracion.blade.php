@extends('layouts.app')

@section('titulo', 'Configuración general')
@section('subtitulo', 'Negocio, login, portal público, leads, planes, módulos, consultas de RUC/DNI, facturación electrónica y respaldos')

@php
    $p = $c['plataforma'];
    $l = $c['login'];
    $a = $c['apariencia'];
    $logo = \App\Support\Plataforma::imagen('apariencia.logo');
    $favicon = \App\Support\Plataforma::imagen('apariencia.favicon');
    $imgLogin = \App\Support\Plataforma::imagen('login.imagen');
    $logoNegocio = \App\Support\Plataforma::imagen('plataforma.logo');
    $logoLogin = \App\Support\Plataforma::imagen('login.logo');
    $tipos = 'image/png,image/jpeg,image/webp';
    $buscarDoc = $tab === 'negocio' && \App\Support\ConsultaDocumento::disponible();
    $peso = function (int $b) { return $b >= 1048576 ? number_format($b / 1048576, 1) . ' MB' : max(1, round($b / 1024)) . ' KB'; };
@endphp

@push('styles')
    @include('admin.modulos._base')
    <style>
        .cf-tabs { display:flex; gap:0; overflow-x:auto; border-bottom:1px solid var(--border); padding:0 6px; }
        .cf-tabs a { padding:13px 10px; font-size:13px; font-weight:600; color:var(--fg2); text-decoration:none; border-bottom:2px solid transparent; white-space:nowrap; display:inline-flex; align-items:center; gap:6px; }
        .cf-tabs a.on { color:var(--accent); border-bottom-color:var(--accent); }
        .cf-body { padding:18px; }
        .cf-grid { display:grid; grid-template-columns:repeat(2, minmax(0, 1fr)); gap:4px 16px; }
        .cf-grid .full { grid-column:1 / -1; }
        .cf-ayuda { font-size:12px; color:var(--fg3); margin-top:4px; }
        .cf-pie { display:flex; justify-content:flex-end; gap:8px; margin-top:18px; padding-top:14px; border-top:1px solid var(--border); }
        .cf-img { display:flex; align-items:center; gap:16px; flex-wrap:wrap; padding:14px; border:1px dashed var(--border); border-radius:12px; background:var(--surface3); }
        .cf-img-prev { width:120px; height:72px; border-radius:10px; background:#fff; border:1px solid var(--border); display:grid; place-items:center; overflow:hidden; color:var(--fg3); font-size:11px; text-align:center; flex:none; }
        .cf-img-prev img { max-width:100%; max-height:100%; object-fit:contain; }
        .cf-img-prev.ico { width:56px; height:56px; }
        .cf-img-prev.ancha { width:220px; height:124px; }
        .cf-img-prev.ancha img { width:100%; height:100%; object-fit:cover; }
        .cf-img-acc { display:flex; gap:8px; flex-wrap:wrap; }
        .cf-img-tit { font-size:13px; font-weight:700; color:var(--fg); margin-bottom:6px; }
        .cf-imgs { display:grid; gap:10px; }
        .cf-sec { margin-top:20px; }
        .cf-login .aviso { margin-top:10px; font-size:11px; background:rgba(255,255,255,.14); border-radius:8px; padding:7px 9px; color:#fff; }
        .cf-form { border:1px solid var(--border); border-radius:14px; padding:16px; margin-top:10px; background:#fff; }
        .cf-form b { display:block; font-size:16px; color:var(--fg); letter-spacing:-.3px; }
        .cf-form span { display:block; font-size:12px; color:var(--fg2); margin-top:2px; }
        .cf-form .av { margin-top:10px; font-size:12px; color:#1E40AF; background:var(--acl); border-radius:8px; padding:8px 10px; }
        .cf-menu { display:flex; align-items:center; gap:10px; background:var(--nav-bg, #2B6EF6); color:#fff; border-radius:12px; padding:12px 14px; max-width:320px; }
        .cf-menu img { max-height:28px; max-width:120px; background:#fff; border-radius:6px; padding:3px; }
        .cf-menu b { font-size:15px; }
        .cf-menu small { display:block; font-size:11px; opacity:.75; font-weight:500; }
        .cf-login { border-radius:14px; overflow:hidden; color:#fff; padding:22px; position:relative; background:linear-gradient(150deg,#2B6EF6 0%,#1E56D6 55%,#173F9E 100%); min-height:220px; display:flex; flex-direction:column; }
        .cf-login.con-img { background-size:cover; background-position:center; }
        .cf-login.con-img::before { content:''; position:absolute; inset:0; background:linear-gradient(150deg, rgba(43,110,246,.88), rgba(23,63,158,.9)); }
        .cf-login > * { position:relative; }
        .cf-login .t { font-size:22px; font-weight:800; line-height:1.15; margin:auto 0 8px; letter-spacing:-.5px; }
        .cf-login .t .r { color:#FFC08F; }
        .cf-login p { font-size:12px; color:rgba(255,255,255,.8); margin:0; }
        .cf-login small { font-size:11px; color:rgba(255,255,255,.6); margin-top:14px; }
        .cf-login .lg { display:flex; align-items:center; gap:8px; font-weight:800; }
        .cf-login .lg i { width:26px; height:26px; border-radius:7px; background:#fff; color:#2B6EF6; display:grid; place-items:center; font-style:normal; font-size:12px; overflow:hidden; }
        .cf-login .lg i img { width:100%; height:100%; object-fit:contain; }
        .cf-dos { display:grid; grid-template-columns:minmax(0, 1fr) 320px; gap:18px; align-items:start; }
        .cf-acc { display:grid; grid-template-columns:repeat(4, minmax(0, 1fr)); gap:10px; margin-bottom:18px; }
        .cf-acc form, .cf-acc > div { margin:0; }
        .cf-acc .btn-big { width:100%; height:100%; display:flex; flex-direction:column; align-items:flex-start; gap:4px; text-align:left; padding:14px; border:1px solid var(--border); border-radius:12px; background:#fff; font:inherit; cursor:pointer; transition:border-color .15s, box-shadow .15s, transform .15s; }
        .cf-acc .btn-big:hover { border-color:var(--accent); box-shadow:0 6px 16px rgba(26,35,50,.06); transform:translateY(-1px); }
        .cf-acc .btn-big strong { display:flex; align-items:center; gap:8px; font-size:14px; color:var(--fg); }
        .cf-acc .btn-big span { font-size:12px; color:var(--fg3); }
        .cf-acc .btn-big.peligro strong { color:var(--red); }
        .cf-exp { display:grid; grid-template-columns:repeat(4, minmax(0, 1fr)); gap:10px; }
        .cf-exp a { display:flex; align-items:center; gap:10px; padding:12px 14px; border:1px solid var(--border); border-radius:12px; text-decoration:none; color:var(--fg); font-weight:600; font-size:13px; background:#fff; }
        .cf-exp a:hover { border-color:var(--accent); color:var(--accent); }
        .cf-modal { position:fixed; inset:0; background:rgba(15,23,42,.5); display:grid; place-items:center; z-index:95; padding:16px; }
        .cf-modal-in { background:#fff; border-radius:16px; width:min(460px, 100%); padding:22px; box-shadow:0 24px 60px rgba(15,23,42,.25); }
        .cf-modal-in h3 { margin:0 0 6px; font-size:18px; }
        .cf-alerta { display:flex; gap:10px; padding:12px; border-radius:10px; background:var(--redl); color:#991B1B; font-size:13px; margin:12px 0; }
        .tipo { display:inline-block; font-size:11px; font-weight:700; border-radius:99px; padding:3px 10px; background:var(--surface2); color:var(--fg2); }
        .tipo.completo { background:var(--acl); color:#3056D3; }
        .tipo.auto { background:var(--ambl); color:#92400E; }
        @media (max-width:1000px) { .cf-dos { grid-template-columns:1fr; } .cf-acc, .cf-exp { grid-template-columns:repeat(2, minmax(0, 1fr)); } }
        @media (max-width:640px) { .cf-grid, .cf-acc, .cf-exp { grid-template-columns:1fr; } }
    </style>
@endpush

@section('contenido')
    @if (session('ok'))<div class="panel fade-in" style="padding:12px 16px;margin-bottom:12px;color:#15803D;font-weight:600;">{{ session('ok') }}</div>@endif
    @if ($errors->any())<div class="panel fade-in" style="padding:12px 16px;margin-bottom:12px;color:#B91C1C;">@foreach ($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>@endif

    <div class="panel fade-in" style="padding:0;">
        <nav class="cf-tabs" x-data x-init="setTimeout(() => { const a = $el.querySelector('a.on'); if (a) { const d = a.getBoundingClientRect().right - $el.getBoundingClientRect().right + 12; if (d > 0) $el.scrollLeft += d; } }, 50)">
            @foreach ($pestanas as $k => $v)
                <a href="{{ route('superadmin.configuracion', ['tab' => $k]) }}" class="{{ $tab === $k ? 'on' : '' }}">
                    <x-icon :name="['negocio' => 'briefcase', 'portada' => 'lock', 'apariencia' => 'image', 'portal' => 'globe', 'leads' => 'users', 'planes' => 'card', 'modulos' => 'layers', 'consultas' => 'search', 'comprobantes' => 'clipboard', 'respaldos' => 'shield'][$k] ?? 'settings'" size="15" /> {{ $v }}
                </a>
            @endforeach
        </nav>

        {{-- ======= NEGOCIO ======= --}}
        @if ($tab === 'negocio')
        <form method="POST" action="{{ route('superadmin.configuracion.plataforma') }}" enctype="multipart/form-data" class="cf-body">
            @csrf
            <div class="sec-ttl">Datos del negocio</div>
            <div class="cf-grid">
                <div><label class="lbl" for="nombre_sistema">Nombre del sistema</label><input class="inp" id="nombre_sistema" name="nombre_sistema" maxlength="60" required value="{{ old('nombre_sistema', $p['nombre_sistema']) }}"><div class="cf-ayuda">Se ve en las pestañas del navegador, el login y los documentos PDF.</div></div>
                <div><label class="lbl" for="nombre">Nombre del negocio o razón social</label><input class="inp" id="nombre" name="nombre" maxlength="150" required value="{{ old('nombre', $p['nombre']) }}"></div>
                <div><label class="lbl" for="ruc">RUC</label>
                    @if ($buscarDoc)
                        <div class="gh-doc-fila"><input class="inp" id="ruc" name="ruc" inputmode="numeric" maxlength="11" value="{{ old('ruc', \App\Support\Plataforma::ruc()) }}">
                            <button type="button" class="btn btn-g" data-buscar-doc data-tipo="ruc" data-numero-from="#ruc" data-fill-nombre="#nombre" data-fill-direccion="#direccion"><x-icon name="search" size="15" /> Buscar</button></div>
                    @else
                        <input class="inp" id="ruc" name="ruc" inputmode="numeric" maxlength="11" value="{{ old('ruc', \App\Support\Plataforma::ruc()) }}">
                    @endif
                    <div class="cf-ayuda">Es el RUC que se muestra en la landing, el Libro de Reclamaciones y la política de privacidad.</div></div>
                <div><label class="lbl" for="sigla">Sigla</label><input class="inp" id="sigla" name="sigla" maxlength="12" value="{{ old('sigla', $p['sigla']) }}"></div>
                <div><label class="lbl" for="telefono">Teléfono</label><input class="inp" id="telefono" name="telefono" maxlength="30" value="{{ old('telefono', $p['telefono']) }}"></div>
                <div><label class="lbl" for="correo">Correo de contacto</label><input class="inp" type="email" id="correo" name="correo" maxlength="150" value="{{ old('correo', $p['correo']) }}"></div>
                <div class="full"><label class="lbl" for="direccion">Dirección</label><input class="inp" id="direccion" name="direccion" maxlength="255" value="{{ old('direccion', $p['direccion']) }}"></div>
            </div>

            <div class="sec-ttl cf-sec">Logo del negocio</div>
            @include('superadmin.configuracion._imagen', ['campo' => 'logo', 'titulo' => 'Logo para documentos', 'url' => $logoNegocio, 'accept' => $tipos, 'maxKb' => 1024,
                'ayuda' => 'PNG, JPG o WebP · hasta 1 MB. Se usa en la portada del manual en PDF. Si no subes uno, se usa el logo de Apariencia.', 'vacio' => 'Sin logo'])

            <div class="sec-ttl cf-sec">Pies de página</div>
            <div class="cf-grid">
                <div class="full"><label class="lbl" for="pie">Pie de página del panel</label><input class="inp" id="pie" name="pie" maxlength="160" placeholder="Ej. Soporte: soporte@tunegocio.pe" value="{{ old('pie', $p['pie']) }}"><div class="cf-ayuda">Se ve al final de cada página del panel, junto al año y el nombre del negocio.</div></div>
                <div class="full"><label class="lbl" for="pie_pdf">Pie de página de los documentos PDF</label><input class="inp" id="pie_pdf" name="pie_pdf" maxlength="200" value="{{ old('pie_pdf', $p['pie_pdf']) }}"><div class="cf-ayuda">Aparece al pie de cada página del manual de uso en PDF.</div></div>
            </div>

            <div class="sec-ttl cf-sec">Desarrollador</div>
            <div class="cf-grid">
                <div><label class="lbl" for="pie_texto">Nombre del desarrollador</label><input class="inp" id="pie_texto" name="pie_texto" maxlength="120" value="{{ old('pie_texto', $p['pie_texto']) }}"></div>
                <div><label class="lbl" for="pie_url">URL del desarrollador</label><input class="inp" type="url" id="pie_url" name="pie_url" maxlength="255" placeholder="https://" value="{{ old('pie_url', $p['pie_url']) }}"></div>
                <div class="full cf-ayuda" style="margin-top:0;">Se muestra como «Desarrollado por …» en el pie del panel; con URL, el nombre es un enlace.</div>
            </div>

            <div class="cf-ayuda" style="margin-top:16px;">La política de privacidad y los términos y condiciones se editan en la pestaña <a href="{{ route('superadmin.configuracion', ['tab' => 'portal']) }}">Portal público</a>.</div>

            <div class="cf-pie"><button class="btn btn-p" type="submit">Guardar cambios</button></div>
        </form>
        @endif

        @if ($buscarDoc) @include('partials.buscar-documento') @endif

        {{-- ======= PORTADA Y LOGIN ======= --}}
        @if ($tab === 'portada')
        <form method="POST" action="{{ route('superadmin.configuracion.portada') }}" enctype="multipart/form-data" class="cf-body"
              x-data="{ titulo: @js(old('titulo', $l['titulo'])), resaltado: @js(old('resaltado', $l['resaltado'])), texto: @js(old('texto', $l['texto'])), pie: @js(old('pie', $l['pie'])),
                        fTitulo: @js(old('form_titulo', $l['form_titulo'])), fSub: @js(old('form_subtitulo', $l['form_subtitulo'])), mensaje: @js(old('mensaje', $l['mensaje'])),
                        img: @js($imgLogin), logoL: @js($logoLogin ?: $logo) }"
              @imagen-cambiada="if ($event.detail.campo === 'imagen') img = $event.detail.url; if ($event.detail.campo === 'logo') logoL = $event.detail.url || @js($logo)">
            @csrf
            <div class="cf-dos">
                <div>
                    <div class="sec-ttl">Panel de bienvenida</div>
                    <div class="cf-grid">
                        <div><label class="lbl" for="titulo">Título</label><input class="inp" id="titulo" name="titulo" maxlength="80" required x-model="titulo"></div>
                        <div><label class="lbl" for="resaltado">Parte resaltada del título</label><input class="inp" id="resaltado" name="resaltado" maxlength="80" x-model="resaltado"></div>
                        <div class="full"><label class="lbl" for="texto">Subtítulo</label><textarea class="inp" id="texto" name="texto" rows="3" maxlength="300" x-model="texto"></textarea></div>
                        <div class="full"><label class="lbl" for="pie">Pie</label><input class="inp" id="pie" name="pie" maxlength="120" x-model="pie"></div>
                    </div>

                    <div class="sec-ttl cf-sec">Formulario de ingreso</div>
                    <div class="cf-grid">
                        <div><label class="lbl" for="form_titulo">Título del formulario</label><input class="inp" id="form_titulo" name="form_titulo" maxlength="60" required x-model="fTitulo"></div>
                        <div><label class="lbl" for="form_subtitulo">Subtítulo del formulario</label><input class="inp" id="form_subtitulo" name="form_subtitulo" maxlength="140" x-model="fSub"></div>
                        <div class="full"><label class="lbl" for="mensaje">Mensaje</label><textarea class="inp" id="mensaje" name="mensaje" rows="2" maxlength="240" x-model="mensaje" placeholder="Ej. El sábado 14 de diciembre el sistema estará en mantenimiento de 22:00 a 23:00."></textarea><div class="cf-ayuda">Aviso opcional que se muestra encima del formulario. Déjalo vacío para no mostrar nada.</div></div>
                    </div>

                    <div class="sec-ttl cf-sec">Imágenes</div>
                    <div class="cf-imgs">
                        @include('superadmin.configuracion._imagen', ['campo' => 'logo', 'titulo' => 'Logo del login', 'url' => $logoLogin, 'accept' => $tipos, 'maxKb' => 1024,
                            'ayuda' => 'PNG, JPG o WebP · hasta 1 MB. Si no subes uno, se usa el logo de Apariencia.', 'vacio' => 'Usa el de<br>Apariencia'])
                        @include('superadmin.configuracion._imagen', ['campo' => 'imagen', 'titulo' => 'Imagen de fondo', 'url' => $imgLogin, 'accept' => $tipos, 'maxKb' => 2048, 'clase' => 'ancha',
                            'ayuda' => 'JPG, PNG o WebP · hasta 2 MB. Se muestra con un velo azul para que el texto se lea.', 'vacio' => 'Sin imagen<br>(fondo azul)'])
                    </div>
                    <div class="cf-ayuda" style="margin-top:10px;">El formulario de ingreso, la seguridad, los intentos fallidos y los mensajes de error del login no cambian.</div>
                </div>

                <div>
                    <div class="sec-ttl">Vista previa</div>
                    <div class="cf-login" :class="{ 'con-img': img }" :style="img ? 'background-image:url(' + img + ')' : ''">
                        <div class="lg"><i><template x-if="logoL"><img :src="logoL" alt=""></template><template x-if="! logoL"><span>{{ mb_strtoupper(mb_substr(\App\Support\Plataforma::nombreMostrado(), 0, 1)) }}</span></template></i> {{ \App\Support\Plataforma::nombreMostrado() }}</div>
                        <div class="t"><span x-text="titulo"></span> <span class="r" x-text="resaltado"></span></div>
                        <p x-text="texto"></p>
                        <small>© {{ date('Y') }} {{ \App\Support\Plataforma::nombreMostrado() }}<template x-if="pie"><span> · <span x-text="pie"></span></span></template></small>
                    </div>
                    <div class="cf-form">
                        <b x-text="fTitulo"></b>
                        <span x-text="fSub"></span>
                        <div class="av" x-show="mensaje" x-text="mensaje"></div>
                    </div>
                    <a href="{{ route('login') }}" target="_blank" rel="noopener" style="display:inline-block;margin-top:8px;font-size:13px;font-weight:600;">Abrir el login en otra pestaña</a>
                </div>
            </div>
            <div class="cf-pie"><button class="btn btn-p" type="submit">Guardar cambios</button></div>
        </form>
        @endif

        {{-- ======= APARIENCIA ======= --}}
        @if ($tab === 'apariencia')
        <form method="POST" action="{{ route('superadmin.configuracion.apariencia') }}" enctype="multipart/form-data" class="cf-body"
              x-data="{ nombre: @js(old('nombre_mostrado', $a['nombre_mostrado'])), logoA: @js($logo) }"
              @imagen-cambiada="if ($event.detail.campo === 'logo') logoA = $event.detail.url">
            @csrf
            <div class="cf-dos">
                <div>
                    <div class="sec-ttl">Nombre mostrado</div>
                    <label class="lbl" for="nombre_mostrado">Nombre en el menú lateral y en el login</label>
                    <input class="inp" id="nombre_mostrado" name="nombre_mostrado" maxlength="40" x-model="nombre" placeholder="{{ $p['nombre_sistema'] }}">
                    <div class="cf-ayuda">Un nombre corto para la marca. Déjalo vacío para usar el nombre del sistema ({{ $p['nombre_sistema'] }}).</div>

                    <div class="sec-ttl cf-sec">Imágenes</div>
                    <div class="cf-imgs">
                        @include('superadmin.configuracion._imagen', ['campo' => 'logo', 'titulo' => 'Logo', 'url' => $logo, 'accept' => $tipos, 'maxKb' => 1024,
                            'ayuda' => 'PNG, JPG o WebP · hasta 1 MB. Se usa en el menú lateral, y en el login y el PDF si no tienen uno propio.', 'vacio' => 'Sin logo'])
                        @include('superadmin.configuracion._imagen', ['campo' => 'favicon', 'titulo' => 'Favicon (icono de la pestaña)', 'url' => $favicon, 'clase' => 'ico', 'maxKb' => 256,
                            'accept' => 'image/png,image/x-icon,image/vnd.microsoft.icon,image/webp', 'ayuda' => 'PNG, ICO o WebP cuadrado (ideal 64×64) · hasta 256 KB.', 'vacio' => '—'])
                    </div>
                </div>
                <div>
                    <div class="sec-ttl">Vista previa del menú</div>
                    <div class="cf-menu">
                        <template x-if="logoA"><img :src="logoA" alt=""></template>
                        <div><b x-text="nombre || @js($p['nombre_sistema'])"></b><small>Panel de control</small></div>
                    </div>
                    <div class="nota" style="margin-top:16px;">
                        <x-icon name="alert" size="16" />
                        <div>Los colores (azul y naranja de la marca) y la tipografía Inter son parte del sistema de diseño y no se cambian desde aquí. No hay modo oscuro.</div>
                    </div>
                </div>
            </div>

            <div class="cf-pie"><button class="btn btn-p" type="submit">Guardar cambios</button></div>
        </form>
        @endif

        {{-- ======= PORTAL PÚBLICO ======= --}}
        @if ($tab === 'portal')
            @include('superadmin.configuracion._portal')
        @endif

        {{-- ======= LEADS ======= --}}
        @if ($tab === 'leads')
            @include('superadmin.configuracion._leads')
        @endif

        {{-- ======= PLANES Y SUSCRIPCIONES ======= --}}
        @if ($tab === 'planes')
            @include('superadmin.configuracion._planes')
        @endif

        {{-- ======= MÓDULOS ======= --}}
        @if ($tab === 'modulos')
            @include('superadmin.configuracion._modulos')
        @endif

        {{-- ======= CONSULTAS EXTERNAS ======= --}}
        @if ($tab === 'consultas')
            @include('superadmin.configuracion._consultas')
        @endif

        {{-- ======= COMPROBANTES ======= --}}
        @if ($tab === 'comprobantes')
            @include('superadmin.configuracion._comprobantes')
        @endif

        {{-- ======= RESPALDOS Y MANTENIMIENTO ======= --}}
        @if ($tab === 'respaldos')
        <div class="cf-body" x-data="{ restaurar: null, conf: '' }">
            <div class="cf-acc">
                <form method="POST" action="{{ route('superadmin.respaldos.crear') }}" @submit="$el.querySelector('button').disabled = true">
                    @csrf <input type="hidden" name="tipo" value="bd">
                    <button class="btn-big" type="submit"><strong><x-icon name="download" size="16" /> Respaldo ahora</strong><span>Base de datos completa (.sql.gz)</span></button>
                </form>
                <form method="POST" action="{{ route('superadmin.respaldos.crear') }}" @submit="$el.querySelector('button').disabled = true">
                    @csrf <input type="hidden" name="tipo" value="completo">
                    <button class="btn-big" type="submit"><strong><x-icon name="layers" size="16" /> Copia completa</strong><span>Base de datos + imágenes subidas (.zip)</span></button>
                </form>
                <div>
                    <button class="btn-big peligro" type="button" @click="document.getElementById('historial').scrollIntoView({ behavior: 'smooth' })"><strong><x-icon name="refresh" size="16" /> Restaurar</strong><span>Elige un respaldo del historial</span></button>
                </div>
                <form method="POST" action="{{ route('superadmin.respaldos.cache') }}">
                    @csrf
                    <button class="btn-big" type="submit"><strong><x-icon name="sparkles" size="16" /> Limpiar caché</strong><span>Vistas y datos guardados de la plataforma</span></button>
                </form>
            </div>

            <div class="sec-ttl" id="historial">Historial de respaldos disponibles</div>
            @if (empty($respaldos))
                <div class="vacio" style="padding:26px 10px;">
                    <div class="vacio-ico"><x-icon name="shield" size="22" /></div>
                    <div class="vacio-ttl">Todavía no hay respaldos</div>
                    <div class="vacio-txt">Crea el primero con «Respaldo ahora».</div>
                </div>
            @else
                <div class="tbl-wrap" style="border:1px solid var(--border);border-radius:12px;">
                    <table class="tbl">
                        <thead><tr><th>Fecha</th><th>Tipo</th><th>Tamaño</th><th>Archivo</th><th></th></tr></thead>
                        <tbody>
                            @foreach ($respaldos as $r)
                                <tr>
                                    <td>{{ \Illuminate\Support\Carbon::createFromTimestamp($r['fecha'])->timezone(config('app.timezone'))->format('d/m/Y H:i') }}</td>
                                    <td><span class="tipo {{ str_contains($r['nombre'], 'completo') ? 'completo' : (str_contains($r['nombre'], 'previo') ? 'auto' : '') }}">{{ $r['tipo'] }}</span></td>
                                    <td>{{ $peso($r['tamano']) }}</td>
                                    <td style="font-size:12px;color:var(--fg3);">{{ $r['nombre'] }}</td>
                                    <td>
                                        <div style="display:flex;gap:6px;justify-content:flex-end;">
                                            <a class="btn btn-g btn-sm" href="{{ route('superadmin.respaldos.descargar', $r['nombre']) }}" title="Descargar"><x-icon name="download" size="14" /></a>
                                            <button class="btn btn-g btn-sm" type="button" @click="restaurar = @js($r['nombre']); conf = ''; $nextTick(() => $refs.conf.focus())">Restaurar</button>
                                            <form method="POST" action="{{ route('superadmin.respaldos.eliminar', $r['nombre']) }}" onsubmit="return confirm('¿Eliminar este respaldo? No se puede deshacer.')">
                                                @csrf @method('DELETE')
                                                <button class="btn btn-g btn-sm" type="submit" title="Eliminar"><x-icon name="trash" size="14" /></button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="cf-ayuda">{{ count($respaldos) }} {{ count($respaldos) === 1 ? 'respaldo' : 'respaldos' }} · {{ $peso($espacio) }} en total. Se guardan en el servidor, fuera de la carpeta pública; descarga una copia de vez en cuando.</div>
            @endif

            <div class="sec-ttl" style="margin-top:22px;">Exportaciones rápidas a Excel</div>
            <div class="cf-exp">
                @foreach (\App\Http\Controllers\Superadmin\RespaldosController::EXPORTACIONES as $k => $v)
                    <a href="{{ route('superadmin.respaldos.exportar', $k) }}"><x-icon :name="['negocios' => 'briefcase', 'suscripciones' => 'card', 'leads' => 'users', 'ventas' => 'chart'][$k]" size="16" /> {{ $v }}</a>
                @endforeach
            </div>

            {{-- Confirmación para restaurar --}}
            <div class="cf-modal" x-show="restaurar" x-cloak x-transition.opacity @keydown.escape.window="restaurar = null">
                <form class="cf-modal-in" method="POST" action="{{ route('superadmin.respaldos.restaurar') }}" @click.outside="restaurar = null" @submit="$el.querySelector('[type=submit]').disabled = true">
                    @csrf
                    <input type="hidden" name="nombre" :value="restaurar">
                    <h3>Restaurar la base de datos</h3>
                    <div style="font-size:13px;color:var(--fg2);">Archivo: <strong x-text="restaurar"></strong></div>
                    <div class="cf-alerta">
                        <x-icon name="alert" size="16" />
                        <div>Se reemplazan <strong>todos los datos de todos los negocios</strong> por los del respaldo. Lo que se registró después se pierde. Antes guardamos automáticamente el estado actual.</div>
                    </div>
                    <label class="lbl" for="conf">Escribe <strong>RESTAURAR</strong> para confirmar</label>
                    <input class="inp" id="conf" name="confirmacion" x-ref="conf" x-model="conf" autocomplete="off" required>
                    <div style="display:flex;justify-content:flex-end;gap:8px;margin-top:16px;">
                        <button class="btn btn-g" type="button" @click="restaurar = null">Cancelar</button>
                        <button class="btn btn-p" type="submit" :disabled="conf !== 'RESTAURAR'" style="background:var(--red);border-color:var(--red);">Restaurar</button>
                    </div>
                </form>
            </div>
        </div>
        @endif
    </div>
@endsection
