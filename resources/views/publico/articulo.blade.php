<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $post['titulo'] }} · GestionaHub</title>
    <meta name="description" content="{{ $post['resumen'] }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root { --brand:#2B6EF6; --brand2:#7C3AED; --fg:#0F172A; --fg2:#475569; --fg3:#64748B; --border:#E2E8F0; --bg:#FFFFFF; }
        * { box-sizing:border-box; }
        body { margin:0; font-family:Inter, system-ui, -apple-system, "Segoe UI", Roboto, sans-serif; color:var(--fg); background:var(--bg); line-height:1.65; }
        a { color:var(--brand); text-decoration:none; }
        .wrap { max-width:760px; margin:0 auto; padding:0 20px; }
        .nav { border-bottom:1px solid var(--border); position:sticky; top:0; background:rgba(255,255,255,.9); backdrop-filter:blur(8px); z-index:10; }
        .nav .wrap { display:flex; align-items:center; justify-content:space-between; height:66px; max-width:1100px; }
        .logo { display:flex; align-items:center; gap:9px; font-weight:800; font-size:19px; color:var(--fg); }
        .logo-m { width:30px; height:30px; border-radius:8px; background:linear-gradient(135deg, var(--brand), var(--brand2)); color:#fff; display:grid; place-items:center; font-size:15px; }
        .volver { font-weight:600; font-size:14px; color:var(--fg2); }
        .volver:hover { color:var(--brand); }
        article { padding:48px 0 20px; }
        .eyebrow { display:inline-block; font-size:12px; font-weight:700; text-transform:uppercase; letter-spacing:.08em; color:var(--brand); margin-bottom:10px; }
        h1 { font-size:clamp(28px, 5vw, 40px); line-height:1.18; margin:0 0 10px; letter-spacing:-.02em; }
        .meta { color:var(--fg3); font-size:14px; margin:0 0 8px; }
        .cuerpo { font-size:17px; color:#1F2A3D; }
        .cuerpo h2 { font-size:21px; margin:34px 0 8px; letter-spacing:-.01em; }
        .cuerpo p { margin:0 0 18px; }
        .cta { margin:44px 0; padding:30px; border-radius:20px; background:linear-gradient(135deg, var(--brand), var(--brand2)); color:#fff; text-align:center; }
        .cta h3 { margin:0 0 6px; font-size:22px; }
        .cta p { margin:0 0 16px; opacity:.9; }
        .btn { display:inline-block; background:#fff; color:var(--brand); font-weight:700; padding:13px 24px; border-radius:12px; }
        .btn:hover { transform:translateY(-2px); }
        footer { border-top:1px solid var(--border); color:var(--fg3); font-size:13px; }
        footer .wrap { padding:24px 20px; max-width:1100px; }
    </style>
</head>
<body>
    <header class="nav">
        <div class="wrap">
            <a href="{{ url('/landing') }}" class="logo"><span class="logo-m">G</span> GestionaHub</a>
            <a href="{{ url('/landing#blog') }}" class="volver">← Volver al blog</a>
        </div>
    </header>

    <main class="wrap">
        <article>
            <span class="eyebrow">Blog</span>
            <h1>{{ $post['titulo'] }}</h1>
            <p class="meta">{{ $post['fecha'] }}</p>
            <div class="cuerpo">
                @foreach ($post['cuerpo'] as $b)
                    @if (isset($b['h']))<h2>{{ $b['h'] }}</h2>@else<p>{{ $b['p'] }}</p>@endif
                @endforeach
            </div>

            <div class="cta">
                <h3>¿Listo para ordenar tu negocio?</h3>
                <p>Prueba GestionaHub gratis durante 14 días, sin tarjeta.</p>
                <a class="btn" href="{{ route('registro') }}">{{ $contenido['hero']['cta'] ?? 'Pruébalo gratis' }} →</a>
            </div>
        </article>
    </main>

    <footer>
        <div class="wrap">© GestionaHub · <a href="{{ url('/landing') }}">Volver al inicio</a></div>
    </footer>
</body>
</html>
