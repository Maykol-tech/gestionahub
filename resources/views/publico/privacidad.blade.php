@php
    // Página legal compartida: política de privacidad (por defecto) y términos y condiciones
    $nombre = \App\Support\Plataforma::nombre();
    $titulo = $titulo ?? 'Política de privacidad';
    $legal = $legal ?? true;
    $ruc = \App\Support\Plataforma::ruc();
@endphp
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $titulo }} · {{ $nombre }}</title>
    @if ($fav = \App\Support\Plataforma::imagen('apariencia.favicon'))<link rel="icon" href="{{ $fav }}">@endif
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;800&display=swap" rel="stylesheet">
    <style>
        body { margin:0; font-family:Inter, system-ui, sans-serif; color:#1E293B; background:#fff; line-height:1.7; }
        .nav { border-bottom:1px solid #E2E8F0; }
        .nav div, main, footer div { max-width:760px; margin:0 auto; padding:0 20px; }
        .nav div { height:62px; display:flex; align-items:center; justify-content:space-between; }
        .nav a { color:#1E293B; font-weight:800; text-decoration:none; }
        .nav a.v { font-weight:600; font-size:14px; color:#475569; }
        main { padding-top:40px; padding-bottom:40px; }
        h1 { font-size:32px; letter-spacing:-.02em; margin:0 0 6px; }
        .meta { color:#64748B; font-size:14px; margin:0 0 26px; }
        .texto { white-space:pre-line; font-size:16px; color:#334155; }
        footer { border-top:1px solid #E2E8F0; color:#64748B; font-size:13px; }
        footer div { padding-top:20px; padding-bottom:20px; }
    </style>
</head>
<body>
    <header class="nav"><div><a href="{{ url('/landing') }}">{{ $nombre }}</a><a class="v" href="{{ url('/landing') }}">Volver al inicio</a></div></header>
    <main>
        <h1>{{ $titulo }}</h1>
        @if ($legal)
        <p class="meta">Protección de datos personales · Ley N.° 29733{{ $p['nombre'] ? ' · ' . $p['nombre'] : '' }}{{ $ruc ? ' · RUC ' . $ruc : '' }}</p>
        @else
        <p class="meta">{{ $p['nombre'] ?: $nombre }}{{ $ruc ? ' · RUC ' . $ruc : '' }}</p>
        @endif
        <div class="texto">{{ $texto }}</div>
        @if ($legal && $p['correo'])<p style="margin-top:28px;font-size:15px;">Para ejercer tus derechos ARCO escríbenos a <a href="mailto:{{ $p['correo'] }}">{{ $p['correo'] }}</a>.</p>@endif
    </main>
    <footer><div>© {{ date('Y') }} {{ $p['nombre'] ?: $nombre }}@if ($p['direccion']) · {{ $p['direccion'] }}@endif</div></footer>
</body>
</html>
