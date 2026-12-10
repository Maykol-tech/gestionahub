@extends('layouts.app')

@section('titulo', 'Centro de ayuda')
@section('subtitulo', 'Guías paso a paso y manual de uso para cada perfil')

@php
    $datos = collect($articulos)->map(fn ($a) => $a + [
        'texto' => \Illuminate\Support\Str::lower(\Illuminate\Support\Str::ascii($a['titulo'] . ' ' . $a['resumen'] . ' ' . implode(' ', $a['pasos']))),
    ])->values();
@endphp

@push('styles')
    <style>
        .ay-hero { padding:22px; display:grid; gap:14px; background:linear-gradient(135deg, var(--acl), #fff 70%); }
        .ay-hero h2 { margin:0; font-size:20px; letter-spacing:-.02em; }
        .ay-hero p { margin:0; color:var(--fg2); font-size:13px; }
        .ay-buscar { position:relative; max-width:560px; }
        .ay-buscar input { width:100%; height:46px; border:1px solid var(--border); border-radius:12px; padding:0 14px 0 42px; font:inherit; font-size:14px; background:#fff; outline:none; transition:border-color .15s, box-shadow .15s; }
        .ay-buscar input:focus { border-color:var(--accent); box-shadow:0 0 0 3px rgba(75,124,245,.15); }
        .ay-buscar .ico { position:absolute; left:14px; top:50%; transform:translateY(-50%); color:var(--fg3); display:flex; }
        .ay-filtros { display:flex; flex-wrap:wrap; gap:6px; align-items:center; }
        .ay-filtros .lbl-f { font-size:12px; font-weight:700; color:var(--fg3); text-transform:uppercase; letter-spacing:.06em; margin-right:4px; }
        .ay-chip { border:1px solid var(--border); background:#fff; border-radius:99px; padding:6px 12px; font:inherit; font-size:12px; font-weight:600; color:var(--fg2); cursor:pointer; display:inline-flex; align-items:center; gap:6px; }
        .ay-chip.on { background:var(--accent); border-color:var(--accent); color:#fff; }
        .ay-barra { display:flex; justify-content:space-between; align-items:center; gap:10px; flex-wrap:wrap; margin:16px 0 10px; }
        .ay-barra small { color:var(--fg3); font-size:13px; }
        .ay-grid { display:grid; grid-template-columns:repeat(auto-fill, minmax(260px, 1fr)); gap:12px; }
        .ay-card { text-align:left; background:#fff; border:1px solid var(--border); border-radius:14px; padding:16px; cursor:pointer; font:inherit; display:flex; flex-direction:column; gap:8px; transition:border-color .15s, box-shadow .15s, transform .15s; }
        .ay-card:hover { border-color:var(--acm); box-shadow:0 8px 20px rgba(26,35,50,.06); transform:translateY(-2px); }
        .ay-cat { display:inline-flex; align-items:center; gap:6px; font-size:11px; font-weight:700; color:var(--accent); text-transform:uppercase; letter-spacing:.06em; }
        .ay-card strong { font-size:15px; color:var(--fg); line-height:1.35; }
        .ay-card p { margin:0; font-size:13px; color:var(--fg2); line-height:1.5; }
        .ay-perf { display:flex; flex-wrap:wrap; gap:4px; margin-top:auto; padding-top:4px; }
        .ay-perf span { font-size:10px; font-weight:700; border-radius:99px; padding:2px 8px; background:var(--surface2); color:var(--fg2); }
        .ay-det-bg { position:fixed; inset:0; background:rgba(15,23,42,.45); display:flex; justify-content:flex-end; z-index:90; }
        .ay-det { background:#fff; width:min(480px, 100%); height:100%; overflow:auto; padding:24px; animation:ayEntrar .25s ease both; }
        .ay-det h3 { margin:8px 0 6px; font-size:20px; letter-spacing:-.01em; }
        .ay-det ol { margin:16px 0 0; padding:0; list-style:none; counter-reset:paso; display:grid; gap:10px; }
        .ay-det li { counter-increment:paso; display:grid; grid-template-columns:28px 1fr; gap:10px; font-size:14px; line-height:1.55; color:var(--fg); }
        .ay-det li::before { content:counter(paso); width:28px; height:28px; border-radius:50%; background:var(--acl); color:var(--accent); font-weight:800; font-size:13px; display:grid; place-items:center; }
        @keyframes ayEntrar { from { transform:translateX(30px); opacity:0; } to { transform:none; opacity:1; } }
        @media (prefers-reduced-motion: reduce) { .ay-det { animation:none; } }
    </style>
@endpush

@section('contenido')
<div x-data="{
        articulos: @js($datos),
        perfiles: @js($perfiles),
        categorias: @js(collect($categorias)->map(fn ($c) => $c[0])),
        q: '',
        perfil: @js($perfil),
        categoria: 'todas',
        abierto: null,
        norm(t) { return (t || '').toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, ''); },
        get lista() {
            const palabras = this.norm(this.q).split(/\s+/).filter(Boolean);
            return this.articulos.filter(a =>
                (this.perfil === 'todos' || a.perfiles.includes(this.perfil))
                && (this.categoria === 'todas' || a.categoria === this.categoria)
                && palabras.every(p => a.texto.includes(p)));
        },
        get manual() { return @js(route('admin.ayuda.manual')) + (this.perfil !== 'todos' ? '?perfil=' + this.perfil : ''); },
    }" @keydown.escape.window="abierto = null">

    <div class="panel fade-in ay-hero">
        <div>
            <h2>¿En qué te ayudamos?</h2>
            <p>Busca una tarea o filtra por tu perfil. Cada guía explica los pasos en orden.</p>
        </div>
        <label class="ay-buscar">
            <span class="ico"><x-icon name="search" size="17" /></span>
            <input type="search" x-model.debounce.150ms="q" placeholder="Ej. cerrar caja, agregar productos, boleta" aria-label="Buscar en la ayuda">
        </label>
        <div class="ay-filtros">
            <span class="lbl-f">Perfil</span>
            <button type="button" class="ay-chip" :class="{ on: perfil === 'todos' }" @click="perfil = 'todos'">Todos</button>
            <template x-for="(nombre, clave) in perfiles" :key="clave">
                <button type="button" class="ay-chip" :class="{ on: perfil === clave }" @click="perfil = clave" x-text="nombre"></button>
            </template>
        </div>
        <div class="ay-filtros">
            <span class="lbl-f">Tema</span>
            <button type="button" class="ay-chip" :class="{ on: categoria === 'todas' }" @click="categoria = 'todas'">Todos</button>
            @foreach ($categorias as $k => [$nombre, $icono])
                <button type="button" class="ay-chip" :class="{ on: categoria === '{{ $k }}' }" @click="categoria = '{{ $k }}'"><x-icon :name="$icono" size="13" /> {{ $nombre }}</button>
            @endforeach
        </div>
    </div>

    <div class="ay-barra">
        <small x-text="lista.length + (lista.length === 1 ? ' guía' : ' guías')"></small>
        <a class="btn btn-p" :href="manual" data-recargar="1"><x-icon name="download" size="15" /> <span x-text="perfil === 'todos' ? 'Descargar manual completo (PDF)' : 'Descargar manual de ' + perfiles[perfil] + ' (PDF)'"></span></a>
    </div>

    <div class="ay-grid">
        <template x-for="a in lista" :key="a.id">
            <button type="button" class="ay-card fade-in" @click="abierto = a">
                <span class="ay-cat" x-text="categorias[a.categoria]"></span>
                <strong x-text="a.titulo"></strong>
                <p x-text="a.resumen"></p>
                <div class="ay-perf"><template x-for="p in a.perfiles" :key="p"><span x-text="perfiles[p]"></span></template></div>
            </button>
        </template>
    </div>

    <div class="panel vacio" x-show="lista.length === 0" x-cloak style="margin-top:4px;">
        <div class="vacio-ico"><x-icon name="search" size="22" /></div>
        <div class="vacio-ttl">No encontramos guías con esa búsqueda</div>
        <div class="vacio-txt">Prueba con otras palabras o elige «Todos» en perfil y tema.</div>
    </div>

    <div class="ay-det-bg" x-show="abierto" x-cloak x-transition.opacity @click.self="abierto = null">
        <article class="ay-det" x-show="abierto" role="dialog" aria-modal="true">
            <template x-if="abierto">
                <div>
                    <div style="display:flex;justify-content:space-between;align-items:center;">
                        <span class="ay-cat" x-text="categorias[abierto.categoria]"></span>
                        <button type="button" class="btn btn-g btn-sm" @click="abierto = null" aria-label="Cerrar"><x-icon name="x" size="14" /></button>
                    </div>
                    <h3 x-text="abierto.titulo"></h3>
                    <p style="margin:0;color:var(--fg2);font-size:14px;" x-text="abierto.resumen"></p>
                    <ol><template x-for="(paso, i) in abierto.pasos" :key="i"><li x-text="paso"></li></template></ol>
                    <div class="ay-perf" style="margin-top:18px;"><template x-for="p in abierto.perfiles" :key="p"><span x-text="perfiles[p]"></span></template></div>
                </div>
            </template>
        </article>
    </div>
</div>
@endsection
