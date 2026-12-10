@php
    // Con el registro cerrado (Portal público) los botones llevan al contacto de la landing
    $urlRegistro = \App\Support\Plataforma::registroAbierto() ? route('registro') : route('landing') . '#contacto';
    // El artículo trae HTML ya limpio (editor del superadmin) o bloques ['h'|'p'] (ejemplos)
    $html = $post['html'] ?? '';
    // Tiempo de lectura: palabras del cuerpo a ~200 por minuto (mínimo 1)
    $texto = $html !== ''
        ? html_entity_decode(strip_tags(str_replace('<', ' <', $html)), ENT_QUOTES, 'UTF-8')
        : collect($post['cuerpo'] ?? [])->map(fn ($b) => $b['h'] ?? $b['p'] ?? '')->implode(' ');
    $palabras = count(preg_split('/\s+/u', trim($texto), -1, PREG_SPLIT_NO_EMPTY));
    $minutos = max(1, (int) ceil($palabras / 200));

    // Sigue leyendo: el controlador manda 3 relacionados; si no llegan, se toman de los ejemplos
    $relacionados = collect($relacionados ?? \App\Models\LandingContenido::blogEjemplo())
        ->reject(fn ($p) => ($p['slug'] ?? '') === ($post['slug'] ?? ''))
        ->take(3);
    $etiqueta = ($post['etiqueta'] ?? '') ?: 'Blog';
    $autor = ($post['autor'] ?? '') ?: 'Equipo GestionaHub';
    $portada = $post['imagen'] ?? '';

    $primerParrafo = true;
@endphp
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $post['titulo'] }} · Blog GestionaHub</title>
    <meta name="description" content="{{ $post['resumen'] }}">
    <meta property="og:type" content="article">
    <meta property="og:title" content="{{ $post['titulo'] }}">
    <meta property="og:description" content="{{ $post['resumen'] }}">
    <meta name="theme-color" content="#2B6EF6">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Source+Serif+4:ital,opsz,wght@0,8..60,400;0,8..60,600;1,8..60,400&display=swap" rel="stylesheet">
    <style>
        :root {
            --brand:#2B6EF6; --brand2:#7C3AED;
            --fg:#0F172A; --fg2:#475569; --fg3:#64748B;
            --border:#E2E8F0; --bg:#FFFFFF; --tinte:#F6F8FB;
            --cuerpo:#1F2A3D;
            --sans:Inter, system-ui, -apple-system, "Segoe UI", Roboto, sans-serif;
            --serif:"Source Serif 4", Georgia, "Times New Roman", serif;
        }
        * { box-sizing:border-box; }
        html { scroll-behavior:smooth; }
        body { margin:0; font-family:var(--sans); color:var(--fg); background:var(--bg); line-height:1.6; -webkit-font-smoothing:antialiased; }
        a { color:var(--brand); text-decoration:none; }
        .ico { width:16px; height:16px; stroke:currentColor; fill:none; stroke-width:2; stroke-linecap:round; stroke-linejoin:round; flex:none; }

        /* Barra de progreso de lectura */
        .progreso { position:fixed; top:0; left:0; height:3px; width:0; background:linear-gradient(90deg, var(--brand), var(--brand2)); z-index:50; transition:width .08s linear; }

        /* Navegación */
        .nav { position:sticky; top:0; z-index:40; background:rgba(255,255,255,.92); backdrop-filter:saturate(1.4) blur(10px); border-bottom:1px solid var(--border); }
        .nav-in { max-width:1100px; margin:0 auto; padding:0 20px; height:64px; display:flex; align-items:center; justify-content:space-between; gap:16px; }
        .logo { display:flex; align-items:center; gap:9px; font-weight:800; font-size:18px; color:var(--fg); letter-spacing:-.01em; }
        .logo-m { width:30px; height:30px; border-radius:8px; background:linear-gradient(135deg, var(--brand), var(--brand2)); color:#fff; display:grid; place-items:center; font-size:15px; }
        .nav-cta { font-weight:600; font-size:14px; color:#fff; background:var(--brand); padding:9px 16px; border-radius:10px; }
        .nav-cta:hover { background:#1F5AD6; }

        /* Cabecera del artículo */
        .cabecera { background:var(--tinte); border-bottom:1px solid var(--border); }
        .cabecera-in { max-width:780px; margin:0 auto; padding:56px 20px 48px; }
        .migas { display:inline-flex; align-items:center; gap:6px; font-size:13px; font-weight:600; color:var(--brand); text-transform:uppercase; letter-spacing:.08em; }
        .migas:hover { color:var(--brand2); }
        h1 { font-size:clamp(30px, 5.2vw, 48px); line-height:1.12; letter-spacing:-.025em; font-weight:800; margin:16px 0 18px; }
        .bajada { font-size:19px; color:var(--fg2); margin:0 0 22px; max-width:680px; }
        .meta { display:flex; flex-wrap:wrap; align-items:center; gap:10px 14px; font-size:14px; color:var(--fg3); }
        .meta-autor { display:flex; align-items:center; gap:8px; font-weight:600; color:var(--fg2); }
        .meta-autor .logo-m { width:26px; height:26px; font-size:13px; border-radius:7px; }
        .punto { width:4px; height:4px; border-radius:50%; background:#CBD5E1; }
        .chip { display:inline-flex; align-items:center; gap:6px; padding:5px 11px; border-radius:999px; background:#fff; border:1px solid var(--border); color:var(--fg2); font-weight:600; font-size:13px; }

        /* Cuerpo */
        .cuerpo { max-width:680px; margin:0 auto; padding:48px 20px 8px; font-family:var(--serif); font-size:19px; line-height:1.75; color:var(--cuerpo); }
        .cuerpo p { margin:0 0 1.35em; }
        .cuerpo p.entrada { font-size:22px; line-height:1.6; color:var(--fg); }
        .cuerpo p.entrada::first-letter { float:left; font-size:3.3em; line-height:.9; font-weight:600; margin:.06em .1em 0 0; color:var(--brand); }
        .cuerpo h2 { font-family:var(--sans); font-size:24px; line-height:1.3; font-weight:700; letter-spacing:-.015em; color:var(--fg); margin:2.1em 0 .6em; }
        .cuerpo h2::before { content:""; display:block; width:36px; height:3px; border-radius:2px; background:linear-gradient(90deg, var(--brand), var(--brand2)); margin-bottom:14px; }

        /* Contenido escrito en el editor (HTML limpio) */
        .cuerpo.html > p:first-child { font-size:22px; line-height:1.6; color:var(--fg); }
        .cuerpo h3 { font-family:var(--sans); font-size:20px; font-weight:700; color:var(--fg); margin:1.8em 0 .5em; }
        .cuerpo a { text-decoration:underline; text-underline-offset:3px; }
        .cuerpo ul, .cuerpo ol { margin:0 0 1.35em; padding-left:1.3em; }
        .cuerpo li { margin:.35em 0; }
        .cuerpo blockquote { margin:1.6em 0; padding:4px 0 4px 20px; border-left:3px solid var(--brand); color:var(--fg2); font-style:italic; }
        .cuerpo img { max-width:100%; height:auto; border-radius:14px; margin:.6em 0 1.2em; }
        .cuerpo pre { background:#F1F5F9; border-radius:10px; padding:14px 16px; overflow:auto; font-size:15px; }
        .cuerpo hr { border:0; border-top:1px solid var(--border); margin:2.2em 0; }
        .portada { max-width:880px; margin:-28px auto 0; padding:0 20px; }
        .portada img { display:block; width:100%; aspect-ratio:16/8; object-fit:cover; border-radius:20px; box-shadow:0 18px 40px rgba(15,23,42,.12); }

        /* Franja CTA */
        .cta { max-width:780px; margin:40px auto 0; padding:0 20px; }
        .cta-in { border-radius:22px; padding:40px 32px; text-align:center; color:#fff; background:linear-gradient(135deg, var(--brand), var(--brand2)); box-shadow:0 24px 60px rgba(43,110,246,.25); }
        .cta h3 { font-size:clamp(22px, 3.6vw, 28px); letter-spacing:-.02em; margin:0 0 8px; }
        .cta p { margin:0 0 22px; opacity:.9; font-size:16px; }
        .btn { display:inline-flex; align-items:center; gap:8px; background:#fff; color:var(--brand); font-weight:700; font-size:15px; padding:14px 26px; border-radius:12px; transition:transform .15s ease, box-shadow .15s ease; }
        .btn:hover { transform:translateY(-2px); box-shadow:0 10px 24px rgba(15,23,42,.18); }

        /* Sigue leyendo */
        .sigue { max-width:780px; margin:64px auto 0; padding:0 20px 24px; }
        .sigue h4 { font-size:13px; font-weight:700; text-transform:uppercase; letter-spacing:.1em; color:var(--fg3); margin:0 0 6px; }
        .sigue ul { list-style:none; margin:0; padding:0; }
        .sigue li + li { border-top:1px solid var(--border); }
        .sigue a { display:flex; align-items:center; justify-content:space-between; gap:20px; padding:20px 0; color:var(--fg); }
        .sigue .t { font-size:19px; font-weight:700; line-height:1.35; letter-spacing:-.01em; display:block; transition:color .15s ease; }
        .sigue .f { font-size:13px; color:var(--fg3); display:block; margin-top:4px; }
        .sigue .flecha { color:var(--fg3); transition:transform .15s ease, color .15s ease; }
        .sigue a:hover .t, .sigue a:hover .flecha { color:var(--brand); }
        .sigue a:hover .flecha { transform:translateX(4px); }

        /* Pie */
        footer { margin-top:56px; border-top:1px solid var(--border); }
        .pie { max-width:1100px; margin:0 auto; padding:24px 20px; display:flex; flex-wrap:wrap; gap:10px 20px; justify-content:space-between; font-size:13px; color:var(--fg3); }
        .pie a { color:var(--fg2); font-weight:600; }
        .pie a:hover { color:var(--brand); }

        @media (max-width:640px) {
            .nav-cta { display:none; }
            .cabecera-in { padding:40px 20px 36px; }
            .bajada { font-size:17px; }
            .cuerpo { padding-top:36px; font-size:18px; }
            .cuerpo p.entrada { font-size:20px; }
            .cuerpo h2 { font-size:21px; }
            .cta-in { padding:32px 22px; border-radius:18px; }
            .sigue .t { font-size:17px; }
        }
        @media (prefers-reduced-motion: reduce) { html { scroll-behavior:auto; } .progreso, .btn, .sigue .flecha { transition:none; } }
    </style>
</head>
<body>
    <div class="progreso" id="progreso" role="progressbar" aria-label="Progreso de lectura" aria-valuemin="0" aria-valuemax="100" aria-valuenow="0"></div>

    <header class="nav">
        <div class="nav-in">
            <a href="{{ url('/landing') }}" class="logo"><span class="logo-m">G</span> GestionaHub</a>
            <a href="{{ $urlRegistro }}" class="nav-cta">{{ $contenido['hero']['cta'] ?? 'Pruébalo gratis' }}</a>
        </div>
    </header>

    <main>
        <article>
            <header class="cabecera">
                <div class="cabecera-in">
                    <a href="{{ url('/landing#blog') }}" class="migas">
                        <svg class="ico" viewBox="0 0 24 24" aria-hidden="true"><path d="m15 18-6-6 6-6"/></svg>
                        {{ $etiqueta }}
                    </a>
                    <h1>{{ $post['titulo'] }}</h1>
                    <p class="bajada">{{ $post['resumen'] }}</p>
                    <div class="meta">
                        <span class="meta-autor"><span class="logo-m">G</span> {{ $autor }}</span>
                        <span class="punto" aria-hidden="true"></span>
                        <span>{{ $post['fecha'] }}</span>
                        <span class="chip">
                            <svg class="ico" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/></svg>
                            {{ $minutos }} min de lectura
                        </span>
                    </div>
                </div>
            </header>

            @if ($portada)
                <div class="portada"><img src="{{ $portada }}" alt="" onerror="this.closest('.portada').remove()"></div>
            @endif

            @if ($html !== '')
            <div class="cuerpo html" id="cuerpo">{!! $html !!}</div>
            @else
            <div class="cuerpo" id="cuerpo">
                @foreach ($post['cuerpo'] ?? [] as $b)
                    @if (isset($b['h']))
                        <h2>{{ $b['h'] }}</h2>
                    @else
                        <p @if ($primerParrafo) class="entrada" @endif>{{ $b['p'] }}</p>
                        @php $primerParrafo = false; @endphp
                    @endif
                @endforeach
            </div>
            @endif
        </article>

        <section class="cta" aria-label="Prueba GestionaHub">
            <div class="cta-in">
                <h3>¿Listo para ordenar tu negocio?</h3>
                <p>Prueba GestionaHub gratis durante 14 días, sin tarjeta.</p>
                <a class="btn" href="{{ $urlRegistro }}">
                    {{ $contenido['hero']['cta'] ?? 'Pruébalo gratis' }}
                    <svg class="ico" viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12h14"/><path d="m12 5 7 7-7 7"/></svg>
                </a>
            </div>
        </section>

        @if ($relacionados->isNotEmpty())
            <section class="sigue" aria-labelledby="sigue-titulo">
                <h4 id="sigue-titulo">Sigue leyendo</h4>
                <ul>
                    @foreach ($relacionados as $r)
                        <li>
                            <a href="{{ url($r['enlace']) }}">
                                <span>
                                    <span class="t">{{ $r['titulo'] }}</span>
                                    <span class="f">{{ $r['fecha'] }}</span>
                                </span>
                                <svg class="ico flecha" viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12h14"/><path d="m12 5 7 7-7 7"/></svg>
                            </a>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif
    </main>

    <footer>
        <div class="pie">
            <span>© {{ date('Y') }} GestionaHub</span>
            <span><a href="{{ url('/landing#blog') }}">Más artículos</a> &nbsp;·&nbsp; <a href="{{ url('/landing') }}">Volver al inicio</a></span>
        </div>
    </footer>

    <script>
        (function () {
            var barra = document.getElementById('progreso');
            var cuerpo = document.getElementById('cuerpo');
            if (!barra || !cuerpo) return;
            function actualizar() {
                var inicio = cuerpo.offsetTop;
                var recorrido = cuerpo.offsetHeight - window.innerHeight * 0.6;
                var pct = recorrido > 0 ? (window.scrollY - inicio + window.innerHeight * 0.4) / recorrido * 100 : 100;
                pct = Math.max(0, Math.min(100, pct));
                barra.style.width = pct + '%';
                barra.setAttribute('aria-valuenow', Math.round(pct));
            }
            window.addEventListener('scroll', actualizar, { passive: true });
            window.addEventListener('resize', actualizar);
            actualizar();
        })();
    </script>
</body>
</html>
