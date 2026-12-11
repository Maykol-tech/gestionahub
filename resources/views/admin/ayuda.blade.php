@extends('layouts.app')

@section('titulo', 'Centro de ayuda')
@section('subtitulo', 'Manual de uso por módulo, guías paso a paso y preguntas frecuentes')

@php
    $norm = fn (string $t) => \Illuminate\Support\Str::lower(\Illuminate\Support\Str::ascii($t));
    $guias = collect($articulos)->map(fn ($a) => $a + [
        'texto' => $norm($a['titulo'] . ' ' . $a['resumen'] . ' ' . implode(' ', $a['pasos'])),
    ])->values();
    $preguntas = collect($faq)->map(fn ($f) => $f + ['texto' => $norm($f['pregunta'] . ' ' . $f['respuesta'])])->values();
    $nombresRol = $perfiles + ['superadmin' => 'Superadmin'];
@endphp

@push('styles')
    <style>
        .ay-hero { padding:22px; display:grid; gap:16px; background:linear-gradient(135deg, var(--acl), #fff 70%); }
        .ay-hero-top { display:flex; justify-content:space-between; align-items:flex-start; gap:16px; flex-wrap:wrap; }
        .ay-hero h2 { margin:0; font-size:22px; letter-spacing:-.02em; }
        .ay-hero p { margin:4px 0 0; color:var(--fg2); font-size:13px; max-width:620px; }
        .ay-buscar { position:relative; max-width:620px; }
        .ay-buscar input { width:100%; height:46px; border:1px solid var(--border); border-radius:12px; padding:0 14px 0 42px; font:inherit; font-size:14px; background:#fff; outline:none; transition:border-color .15s, box-shadow .15s; }
        .ay-buscar input:focus { border-color:var(--accent); box-shadow:0 0 0 3px rgba(75,124,245,.15); }
        .ay-buscar .ico { position:absolute; left:14px; top:50%; transform:translateY(-50%); color:var(--fg3); display:flex; }
        .ay-filtros { display:flex; flex-wrap:wrap; gap:6px; align-items:center; }
        .ay-filtros .lbl-f { font-size:12px; font-weight:700; color:var(--fg3); text-transform:uppercase; letter-spacing:.06em; margin-right:4px; }
        .ay-chip { border:1px solid var(--border); background:#fff; border-radius:99px; padding:6px 12px; font:inherit; font-size:12px; font-weight:600; color:var(--fg2); cursor:pointer; display:inline-flex; align-items:center; gap:6px; }
        .ay-chip.on { background:var(--accent); border-color:var(--accent); color:#fff; }
        .ay-sec { margin:26px 0 12px; display:flex; justify-content:space-between; align-items:baseline; gap:10px; flex-wrap:wrap; }
        .ay-sec h3 { margin:0; font-size:16px; letter-spacing:-.01em; }
        .ay-sec small { color:var(--fg3); font-size:13px; }

        .ay-dest { display:grid; grid-template-columns:repeat(auto-fill, minmax(220px, 1fr)); gap:12px; }
        .ay-dest button { text-align:left; background:#fff; border:1px solid var(--border); border-radius:14px; padding:16px; cursor:pointer; font:inherit; display:grid; gap:6px; transition:border-color .15s, box-shadow .15s; }
        .ay-dest button:hover { border-color:var(--acm); box-shadow:0 8px 20px rgba(26,35,50,.06); }
        .ay-dest .ico { width:36px; height:36px; border-radius:10px; background:var(--acl); color:var(--accent); display:grid; place-items:center; }
        .ay-dest strong { font-size:14px; color:var(--fg); }
        .ay-dest span { font-size:12.5px; color:var(--fg2); line-height:1.45; }

        .ay-md { display:grid; grid-template-columns:300px 1fr; gap:14px; align-items:start; }
        .ay-lista { background:#fff; border:1px solid var(--border); border-radius:14px; padding:6px; max-height:640px; overflow:auto; }
        .ay-grupo { font-size:11px; font-weight:700; color:var(--fg3); text-transform:uppercase; letter-spacing:.06em; padding:10px 10px 4px; }
        .ay-mod { width:100%; text-align:left; border:none; background:none; border-radius:10px; padding:9px 10px; cursor:pointer; font:inherit; display:grid; grid-template-columns:20px 1fr; gap:2px 10px; align-items:start; color:var(--fg2); }
        .ay-mod:hover { background:var(--surface2); }
        .ay-mod.on { background:var(--acl); color:var(--accent); }
        .ay-mod .ico { grid-row:span 2; padding-top:1px; display:flex; }
        .ay-mod strong { font-size:13.5px; color:var(--fg); }
        .ay-mod.on strong { color:var(--accent); }
        .ay-mod small { font-size:12px; color:var(--fg3); line-height:1.4; }

        .ay-det-mod { background:#fff; border:1px solid var(--border); border-radius:14px; padding:20px; display:grid; gap:14px; min-width:0; }
        .ay-det-hd { display:flex; justify-content:space-between; gap:12px; align-items:flex-start; flex-wrap:wrap; }
        .ay-det-hd h4 { margin:0; font-size:18px; display:flex; align-items:center; gap:8px; }
        .ay-det-hd p { margin:4px 0 0; color:var(--fg2); font-size:13px; }
        .ay-ir { font-size:13px; font-weight:600; color:var(--accent); text-decoration:none; display:inline-flex; align-items:center; gap:6px; white-space:nowrap; }
        .ay-ir:hover { text-decoration:underline; }
        .ay-aplica { display:flex; flex-wrap:wrap; gap:6px; align-items:center; font-size:12px; color:var(--fg3); font-weight:600; }
        .ay-rol { font-size:11px; font-weight:700; border-radius:99px; padding:2px 9px; background:var(--surface2); color:var(--fg2); }
        .ay-subtabs { display:flex; gap:0; overflow-x:auto; border-bottom:1px solid var(--border); }
        .ay-subtabs button { border:none; background:none; font:inherit; font-size:13px; font-weight:600; color:var(--fg2); padding:10px 12px; border-bottom:2px solid transparent; cursor:pointer; white-space:nowrap; }
        .ay-subtabs button.on { color:var(--accent); border-bottom-color:var(--accent); }
        .ay-que { background:var(--surface2); border-radius:12px; padding:14px 16px; }
        .ay-que b { display:block; font-size:12px; text-transform:uppercase; letter-spacing:.06em; color:var(--fg3); margin-bottom:6px; }
        .ay-que p { margin:0; font-size:14px; color:var(--fg); line-height:1.55; }
        .ay-acc-ttl { font-size:12px; text-transform:uppercase; letter-spacing:.06em; color:var(--fg3); font-weight:700; }
        .ay-acc { display:grid; grid-template-columns:repeat(auto-fill, minmax(240px, 1fr)); gap:10px; }
        .ay-acc article { border:1px solid var(--border); border-radius:12px; padding:14px; display:grid; gap:6px; align-content:start; }
        .ay-acc strong { font-size:14px; color:var(--fg); display:flex; gap:8px; align-items:flex-start; }
        .ay-acc strong .ico { color:var(--accent); display:flex; padding-top:2px; }
        .ay-acc p { margin:0; font-size:13px; color:var(--fg2); line-height:1.5; }
        .ay-acc .roles { display:flex; flex-wrap:wrap; gap:4px; margin-top:2px; }

        .ay-grid { display:grid; grid-template-columns:repeat(auto-fill, minmax(260px, 1fr)); gap:12px; }
        .ay-card { text-align:left; background:#fff; border:1px solid var(--border); border-radius:14px; padding:16px; cursor:pointer; font:inherit; display:flex; flex-direction:column; gap:8px; transition:border-color .15s, box-shadow .15s, transform .15s; }
        .ay-card:hover { border-color:var(--acm); box-shadow:0 8px 20px rgba(26,35,50,.06); transform:translateY(-2px); }
        .ay-cat { display:inline-flex; align-items:center; gap:6px; font-size:11px; font-weight:700; color:var(--accent); text-transform:uppercase; letter-spacing:.06em; }
        .ay-card strong { font-size:15px; color:var(--fg); line-height:1.35; }
        .ay-card p { margin:0; font-size:13px; color:var(--fg2); line-height:1.5; }
        .ay-perf { display:flex; flex-wrap:wrap; gap:4px; margin-top:auto; padding-top:4px; }
        .ay-perf span { font-size:10px; font-weight:700; border-radius:99px; padding:2px 8px; background:var(--surface2); color:var(--fg2); }

        .ay-faq { background:#fff; border:1px solid var(--border); border-radius:14px; overflow:hidden; }
        .ay-faq-it + .ay-faq-it { border-top:1px solid var(--border); }
        .ay-faq-it button { width:100%; text-align:left; border:none; background:none; font:inherit; font-size:14px; font-weight:600; color:var(--fg); padding:14px 16px; cursor:pointer; display:flex; justify-content:space-between; gap:10px; align-items:center; }
        .ay-faq-it button .ico { color:var(--fg3); display:flex; transition:transform .15s; }
        .ay-faq-it button[aria-expanded="true"] .ico { transform:rotate(180deg); }
        .ay-faq-it p { margin:0; padding:0 16px 14px; font-size:13.5px; color:var(--fg2); line-height:1.55; }

        .ay-det-bg { position:fixed; inset:0; background:rgba(15,23,42,.45); display:flex; justify-content:flex-end; z-index:90; }
        .ay-det { background:#fff; width:min(480px, 100%); height:100%; overflow:auto; padding:24px; animation:ayEntrar .25s ease both; }
        .ay-det h3 { margin:8px 0 6px; font-size:20px; letter-spacing:-.01em; }
        .ay-det ol { margin:16px 0 0; padding:0; list-style:none; counter-reset:paso; display:grid; gap:10px; }
        .ay-det li { counter-increment:paso; display:grid; grid-template-columns:28px 1fr; gap:10px; font-size:14px; line-height:1.55; color:var(--fg); }
        .ay-det li::before { content:counter(paso); width:28px; height:28px; border-radius:50%; background:var(--acl); color:var(--accent); font-weight:800; font-size:13px; display:grid; place-items:center; }
        @keyframes ayEntrar { from { transform:translateX(30px); opacity:0; } to { transform:none; opacity:1; } }
        @media (prefers-reduced-motion: reduce) { .ay-det { animation:none; } }
        @media (max-width: 900px) { .ay-md { grid-template-columns:1fr; } .ay-lista { max-height:320px; } }
    </style>
@endpush

@section('contenido')
<div x-data="{
        modulos: @js($modulos),
        destacadas: @js($destacadas),
        articulos: @js($guias),
        preguntas: @js($preguntas),
        perfiles: @js($perfiles),
        roles: @js($nombresRol),
        categorias: @js(collect($categorias)->map(fn ($c) => $c[0])),
        esSuper: @js($esSuper),
        q: '',
        perfil: @js($perfil),
        sel: null,
        pant: 0,
        abierto: null,
        faqAbierta: null,
        norm(t) { return (t || '').toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, ''); },
        get palabras() { return this.norm(this.q).split(/\s+/).filter(Boolean); },
        coincide(texto) { return this.palabras.every(p => texto.includes(p)); },
        rolOk(roles) { return this.perfil === 'todos' || roles.includes(this.perfil) || (this.esSuper && this.perfil === 'admin' && roles.includes('superadmin')); },
        init() {
            // Si la búsqueda o el rol sacan de la lista al módulo elegido, se vuelve al primero y a su primera pantalla
            const reubicar = () => { if (this.sel !== null && ! this.lista.some(m => m.clave === this.sel)) { this.sel = null; this.pant = 0; } };
            this.$watch('q', reubicar);
            this.$watch('perfil', reubicar);
        },
        pantallasDe(m) {
            const todo = this.palabras.length === 0 || this.coincide(m.texto_busqueda);
            return m.pantallas.map((p, i) => {
                const pTodo = todo || this.coincide(p.texto_busqueda);
                return { ...p, i, acciones: p.acciones.filter(a => this.rolOk(a.roles) && (pTodo || this.coincide(a.texto_busqueda))) };
            }).filter(p => p.acciones.length > 0);
        },
        get lista() { return this.modulos.filter(m => this.rolOk(m.roles) && this.pantallasDe(m).length > 0); },
        get actual() { return this.lista.find(m => m.clave === this.sel) || this.lista[0] || null; },
        get pantallas() { return this.actual ? this.pantallasDe(this.actual) : []; },
        get pantalla() { return this.pantallas.find(p => p.i === this.pant) || this.pantallas[0] || null; },
        get guias() {
            return this.articulos.filter(a => (this.perfil === 'todos' || a.perfiles.includes(this.perfil)) && this.coincide(a.texto));
        },
        get faqs() { return this.preguntas.filter(f => this.rolOk(f.roles) && this.coincide(f.texto)); },
        elegir(clave, pantalla = 0) { this.sel = clave; this.pant = pantalla; },
        irA(d) {
            this.q = '';
            const mod = this.modulos.find(m => m.clave === d.modulo);
            if (! mod || ! this.rolOk(mod.roles) || ! this.pantallasDe(mod).some(p => p.i === d.pantalla)) { this.perfil = 'todos'; }
            this.elegir(d.modulo, d.pantalla);
            this.$nextTick(() => document.getElementById('ay-modulos')?.scrollIntoView({ behavior: 'smooth', block: 'start' }));
        },
    }" @keydown.escape.window="abierto = null">

    <div class="panel fade-in ay-hero">
        <div class="ay-hero-top">
            <div>
                <h2>Centro de Autoayuda y Manual de Uso</h2>
                <p>Encuentra cómo hacer cada tarea en el sistema: elige un módulo, revisa sus pantallas y los botones clave, o busca directamente lo que necesitas.</p>
            </div>
            <a class="btn btn-p" href="{{ route('admin.ayuda.manual') }}" data-recargar="1"><x-icon name="download" size="15" /> Descargar manual PDF completo</a>
        </div>
        <label class="ay-buscar">
            <span class="ico"><x-icon name="search" size="17" /></span>
            <input type="search" x-model.debounce.150ms="q" placeholder="Busca una acción, pantalla o concepto: cerrar caja, boleta, stock" aria-label="Buscar en la ayuda">
        </label>
        <div class="ay-filtros">
            <span class="lbl-f">Rol</span>
            <button type="button" class="ay-chip" :class="{ on: perfil === 'todos' }" @click="perfil = 'todos'">Todos</button>
            <template x-for="(nombre, clave) in perfiles" :key="clave">
                <button type="button" class="ay-chip" :class="{ on: perfil === clave }" @click="perfil = clave" x-text="nombre"></button>
            </template>
        </div>
    </div>

    <template x-if="destacadas.length && palabras.length === 0">
        <div>
            <div class="ay-sec"><h3>Lo más consultado</h3></div>
            <div class="ay-dest">
                <template x-for="d in destacadas" :key="d.modulo">
                    <button type="button" @click="irA(d)">
                        <span class="ico">
                            @foreach (collect($destacadas)->pluck('icono')->unique() as $ic)
                                <span x-show="d.icono === @js($ic)" style="display:flex;"><x-icon :name="$ic" size="18" /></span>
                            @endforeach
                        </span>
                        <strong x-text="d.titulo"></strong>
                        <span x-text="d.texto"></span>
                    </button>
                </template>
            </div>
        </div>
    </template>

    <div class="ay-sec" id="ay-modulos">
        <h3>Módulos del sistema <span style="color:var(--fg3);font-weight:600;" x-text="'(' + lista.length + ')'"></span></h3>
        <small x-show="palabras.length" x-cloak>Mostrando solo lo que coincide con tu búsqueda</small>
    </div>

    <div class="ay-md" x-show="lista.length">
        <nav class="ay-lista" aria-label="Módulos">
            <template x-for="(m, i) in lista" :key="m.clave">
                <div>
                    <div class="ay-grupo" x-show="i === 0 || lista[i - 1].grupo !== m.grupo" x-text="m.grupo"></div>
                    <button type="button" class="ay-mod" :class="{ on: actual && actual.clave === m.clave }" @click="elegir(m.clave)">
                        <span class="ico">
                            @foreach (collect($modulos)->pluck('icono')->unique() as $ic)
                                <span x-show="m.icono === @js($ic)" style="display:flex;"><x-icon :name="$ic" size="17" /></span>
                            @endforeach
                        </span>
                        <strong x-text="m.nombre"></strong>
                        <small x-text="m.descripcion"></small>
                    </button>
                </div>
            </template>
        </nav>

        <section class="ay-det-mod" x-show="actual" aria-live="polite">
            <template x-if="actual">
                <div style="display:grid;gap:14px;">
                    <div class="ay-det-hd">
                        <div>
                            <h4 x-text="actual.nombre"></h4>
                            <p x-text="actual.descripcion"></p>
                        </div>
                        <a class="ay-ir" x-show="actual.url" :href="actual.url">Ir a este módulo <x-icon name="arrow-right" size="14" /></a>
                    </div>
                    <div class="ay-aplica">Aplica a:
                        <template x-for="r in actual.roles" :key="r"><span class="ay-rol" x-text="roles[r] || r"></span></template>
                    </div>
                    <div class="ay-subtabs" role="tablist" x-show="pantallas.length > 1">
                        <template x-for="p in pantallas" :key="p.i">
                            <button type="button" role="tab" :class="{ on: pantalla && pantalla.i === p.i }" :aria-selected="pantalla && pantalla.i === p.i" @click="elegir(actual.clave, p.i)" x-text="p.nombre"></button>
                        </template>
                    </div>
                    <template x-if="pantalla">
                        <div style="display:grid;gap:14px;">
                            <div class="ay-que">
                                <b>¿Qué estás haciendo aquí?</b>
                                <p x-text="pantalla.resumen"></p>
                            </div>
                            <div class="ay-acc-ttl">Acciones clave y botones</div>
                            <div class="ay-acc">
                                <template x-for="(a, k) in pantalla.acciones" :key="k">
                                    <article>
                                        <strong><span class="ico"><x-icon name="check-circle" size="15" /></span><span x-text="a.titulo"></span></strong>
                                        <p x-text="a.texto"></p>
                                        <div class="roles"><template x-for="r in a.roles" :key="r"><span class="ay-rol" x-text="roles[r] || r"></span></template></div>
                                    </article>
                                </template>
                            </div>
                        </div>
                    </template>
                </div>
            </template>
        </section>
    </div>

    <div class="panel vacio" x-show="lista.length === 0" x-cloak>
        <div class="vacio-ico"><x-icon name="search" size="22" /></div>
        <div class="vacio-ttl">Ningún módulo coincide</div>
        <div class="vacio-txt">Prueba con otras palabras o elige «Todos» en rol.</div>
    </div>

    <div class="ay-sec">
        <h3>Guías paso a paso</h3>
        <small x-text="guias.length + (guias.length === 1 ? ' guía' : ' guías')"></small>
    </div>
    <div class="ay-grid">
        <template x-for="a in guias" :key="a.id">
            <button type="button" class="ay-card fade-in" @click="abierto = a">
                <span class="ay-cat" x-text="categorias[a.categoria]"></span>
                <strong x-text="a.titulo"></strong>
                <p x-text="a.resumen"></p>
                <div class="ay-perf"><template x-for="p in a.perfiles" :key="p"><span x-text="perfiles[p]"></span></template></div>
            </button>
        </template>
    </div>
    <p x-show="guias.length === 0" x-cloak style="color:var(--fg3);font-size:13px;margin:4px 0 0;">No hay guías con esa búsqueda.</p>

    <template x-if="faqs.length">
        <div>
            <div class="ay-sec"><h3>Preguntas frecuentes</h3></div>
            <div class="ay-faq">
                <template x-for="(f, i) in faqs" :key="f.pregunta">
                    <div class="ay-faq-it">
                        <button type="button" @click="faqAbierta = faqAbierta === f.pregunta ? null : f.pregunta" :aria-expanded="faqAbierta === f.pregunta">
                            <span x-text="f.pregunta"></span><span class="ico"><x-icon name="chev-d" size="16" /></span>
                        </button>
                        <p x-show="faqAbierta === f.pregunta" x-cloak x-text="f.respuesta"></p>
                    </div>
                </template>
            </div>
        </div>
    </template>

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
