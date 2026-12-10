<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Manual de uso · {{ $nombre }}</title>
    <style>
        @page { margin:70px 56px 70px 56px; }
        body { font-family:'DejaVu Sans', sans-serif; color:#1E293B; font-size:11px; line-height:1.55; }
        header.fijo { position:fixed; top:-46px; left:0; right:0; font-size:9px; color:#94A3B8; border-bottom:1px solid #E2E8F0; padding-bottom:6px; }
        footer.fijo { position:fixed; bottom:-46px; left:0; right:0; font-size:9px; color:#94A3B8; border-top:1px solid #E2E8F0; padding-top:6px; }
        footer.fijo .pag { float:right; }
        footer.fijo .pag:after { content:"Página " counter(page) " de " counter(pages); }
        .portada { text-align:center; padding-top:180px; page-break-after:always; }
        .portada .marca { display:inline-block; width:56px; height:56px; line-height:56px; border-radius:14px; background:#2B6EF6; color:#fff; font-size:26px; font-weight:bold; }
        .portada h1 { font-size:30px; margin:26px 0 6px; color:#0F172A; }
        .portada .sub { font-size:14px; color:#475569; }
        .portada .fecha { margin-top:40px; font-size:11px; color:#94A3B8; }
        h2.cat { font-size:16px; color:#2B6EF6; border-bottom:2px solid #2B6EF6; padding-bottom:4px; margin:0 0 12px; }
        .bloque { page-break-inside:avoid; margin-bottom:16px; }
        .art { border:1px solid #E2E8F0; border-radius:8px; padding:12px 14px; margin-bottom:10px; page-break-inside:avoid; }
        .art h3 { font-size:13px; margin:0 0 3px; color:#0F172A; }
        .art .res { color:#475569; margin:0 0 8px; }
        .art ol { margin:0; padding-left:18px; }
        .art li { margin:2px 0; }
        .art .perf { margin-top:8px; font-size:9px; color:#64748B; }
        .indice { page-break-after:always; }
        .indice h2 { font-size:18px; margin:0 0 14px; color:#0F172A; }
        .indice .c { font-weight:bold; margin-top:10px; color:#2B6EF6; }
        .indice .a { margin-left:12px; color:#334155; }
        .sec + .sec { page-break-before:always; }
    </style>
</head>
<body>
    <header class="fijo">{{ $nombre }} · Manual de uso{{ $perfil ? ' · ' . $perfil : '' }}</header>
    <footer class="fijo"><span>{{ $pie ?: $nombre }}</span><span class="pag"></span></footer>

    <div class="portada">
        <div class="marca">{{ mb_substr($nombre, 0, 1) }}</div>
        <h1>Manual de uso</h1>
        <div class="sub">{{ $nombre }}{{ $perfil ? ' · Perfil ' . $perfil : ' · Todos los perfiles' }}</div>
        <div class="fecha">Actualizado el {{ now()->format('d/m/Y') }}</div>
    </div>

    <div class="indice">
        <h2>Contenido</h2>
        @foreach ($grupos as $cat => $arts)
            <div class="c">{{ $categorias[$cat][0] ?? $cat }}</div>
            @foreach ($arts as $a)
                <div class="a">{{ $a['titulo'] }}</div>
            @endforeach
        @endforeach
    </div>

    @foreach ($grupos as $cat => $arts)
        <div class="sec">
            <h2 class="cat">{{ $categorias[$cat][0] ?? $cat }}</h2>
            @foreach ($arts as $a)
                <div class="art">
                    <h3>{{ $a['titulo'] }}</h3>
                    <p class="res">{{ $a['resumen'] }}</p>
                    <ol>
                        @foreach ($a['pasos'] as $paso)
                            <li>{{ $paso }}</li>
                        @endforeach
                    </ol>
                    <div class="perf">Para: {{ collect($a['perfiles'])->map(fn ($p) => $perfiles[$p] ?? $p)->implode(', ') }}</div>
                </div>
            @endforeach
        </div>
    @endforeach
</body>
</html>
