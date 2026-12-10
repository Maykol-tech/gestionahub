<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Manual de uso · {{ $nombre }}</title>
    @php $fuente = fn ($archivo) => str_replace('\\', '/', resource_path('fonts/inter/' . $archivo)); @endphp
    <style>
        /* Inter incluida en el proyecto (resources/fonts/inter, licencia OFL). Cada peso extra va como familia propia:
           dompdf solo distingue normal y negrita dentro de una familia. */
        @font-face { font-family:'Inter'; font-weight:normal; src:url('{{ $fuente('Inter-Regular.ttf') }}') format('truetype'); }
        @font-face { font-family:'Inter'; font-weight:bold; src:url('{{ $fuente('Inter-Bold.ttf') }}') format('truetype'); }
        @font-face { font-family:'Inter SemiBold'; font-weight:normal; src:url('{{ $fuente('Inter-SemiBold.ttf') }}') format('truetype'); }
        @font-face { font-family:'Inter ExtraBold'; font-weight:normal; src:url('{{ $fuente('Inter-ExtraBold.ttf') }}') format('truetype'); }

        /* Encabezado, pie y número de página los dibuja el controlador desde la página 2 (la portada va limpia) */
        @page { margin:66pt 52pt 64pt 52pt; }
        @page :first { margin:0; }
        body { font-family:'Inter', sans-serif; color:#1E293B; font-size:10pt; line-height:1.5; margin:0; }

        /* ---------- Portada ---------- */
        .portada { position:relative; width:210mm; height:296mm; page-break-after:always; overflow:hidden; }
        .portada .franja { position:absolute; left:0; right:0; bottom:0; height:40mm; background:#2B6EF6; }
        .portada .acento { position:absolute; left:0; right:0; bottom:40mm; height:2.2mm; background:#F47B20; }
        .portada .pie { position:absolute; left:22mm; top:265mm; color:#FFFFFF; font-size:9.5pt; }
        .portada .pie td { color:#FFFFFF; vertical-align:middle; }
        .portada .pie .marca-txt { font-family:'Inter SemiBold'; font-size:12pt; }
        .portada .pie .lema { color:#DCE7FE; font-size:9pt; }
        .portada .pie .der { text-align:right; color:#DCE7FE; font-size:9pt; }
        .portada .centro { position:absolute; left:22mm; right:22mm; top:74mm; text-align:center; }
        .portada .logo { margin:0 auto; }
        .portada .logo td { width:24mm; height:24mm; background:#2B6EF6; border-radius:6mm; text-align:center; vertical-align:middle;
            color:#FFFFFF; font-family:'Inter ExtraBold'; font-size:34pt; line-height:1; padding:0 0 1.2mm 0; }
        .portada .logo-img { max-width:70mm; max-height:26mm; }
        .portada .eti { margin-top:13mm; font-family:'Inter SemiBold'; font-size:9pt; letter-spacing:2.4pt; color:#F47B20; text-transform:uppercase; }
        .portada h1 { margin:3.5mm 0 0; font-family:'Inter ExtraBold'; font-weight:normal; font-size:40pt; line-height:1.1; color:#0F172A; letter-spacing:-0.6pt; }
        .portada .raya { width:16mm; height:1.4mm; background:#2B6EF6; margin:7mm auto 7mm; }
        .portada .sub { font-size:14pt; color:#475569; }
        .portada .fecha { margin-top:3.5mm; font-size:10pt; color:#94A3B8; }

        /* ---------- Contenido ---------- */
        h2 { font-family:'Inter ExtraBold'; font-weight:normal; color:#0F172A; }
        .indice { page-break-after:always; }
        .indice h2 { font-size:20pt; margin:0 0 4pt; }
        .indice .intro { color:#64748B; margin:0 0 16pt; }
        .indice .cols { width:100%; border-collapse:collapse; }
        .indice .cols > tbody > tr > td { width:50%; vertical-align:top; padding:0; }
        .indice .cols > tbody > tr > td.izq { padding-right:14pt; }
        .indice .cols > tbody > tr > td.der { padding-left:14pt; }
        .indice .grupo { margin-bottom:14pt; page-break-inside:avoid; }
        .indice .c { font-family:'Inter SemiBold'; color:#2B6EF6; font-size:10.5pt; padding-bottom:3pt; border-bottom:1px solid #DCE7FE; margin-bottom:3pt; }
        .indice .c span { float:right; color:#94A3B8; font-family:'Inter'; font-size:8.5pt; padding-top:1.5pt; }
        .indice .a { color:#334155; padding:2.5pt 0 2.5pt 9pt; border-bottom:1px solid #F1F5F9; }

        .cat { margin:0 0 10pt; padding:0 0 6pt; border-bottom:1.5pt solid #2B6EF6; }
        .cat .num { font-family:'Inter SemiBold'; font-size:8pt; letter-spacing:1.6pt; color:#F47B20; text-transform:uppercase; }
        .cat h2 { font-size:16pt; margin:2pt 0 0; line-height:1.2; }
        .sec { margin-top:22pt; }
        .sec.primera { margin-top:0; }
        .art { border:1px solid #E2E8F0; border-radius:6pt; padding:11pt 13pt 10pt; margin-bottom:9pt; page-break-inside:avoid; }
        .art h3 { font-family:'Inter SemiBold'; font-weight:normal; font-size:11.5pt; margin:0 0 2pt; color:#0F172A; }
        .art .res { color:#475569; margin:0 0 7pt; }
        .art ol { margin:0; padding-left:15pt; }
        .art li { margin:1.5pt 0; }
        .art .perf { margin-top:7pt; font-size:8.5pt; color:#64748B; }
        .art .perf b { font-family:'Inter SemiBold'; font-weight:normal; color:#475569; }
        /* El título de la categoría nunca queda solo al final de una página */
        .encabezado { page-break-inside:avoid; }
    </style>
</head>
<body>
    <div class="portada">
        <div class="centro">
            @if ($logo)
                <img class="logo-img" src="{{ $logo }}" alt="">
            @else
                <table class="logo" cellspacing="0" cellpadding="0"><tr><td>{{ mb_strtoupper(mb_substr($nombre, 0, 1)) }}</td></tr></table>
            @endif
            <div class="eti">Centro de ayuda</div>
            <h1>Manual de uso</h1>
            <div class="raya"></div>
            <div class="sub">{{ $nombre }} · {{ $perfil ? 'Perfil ' . $perfil : 'Todos los perfiles' }}</div>
            <div class="fecha">Actualizado el {{ now()->format('d/m/Y') }}</div>
        </div>

        <div class="acento"></div>
        <div class="franja"></div>
        <table class="pie" cellspacing="0" cellpadding="0" style="width:166mm;">
            <tr>
                {{-- El pie suele empezar con el nombre ("GestionaHub · ..."): no se repite --}}
                @php $lema = trim(\Illuminate\Support\Str::startsWith($pie, $nombre) ? ltrim(mb_substr($pie, mb_strlen($nombre)), " ·-|") : $pie); @endphp
                <td><div class="marca-txt">{{ $nombre }}</div>@if ($lema !== '')<div class="lema">{{ $lema }}</div>@endif</td>
                <td class="der">{{ $grupos->flatten(1)->count() }} guías · {{ $grupos->count() }} secciones</td>
            </tr>
        </table>
    </div>

    <div class="indice">
        <h2>Contenido</h2>
        <p class="intro">Guías paso a paso para usar {{ $nombre }}{{ $perfil ? ' con el perfil ' . $perfil : '' }}.</p>
        @php
            // Dos columnas: las secciones se reparten por cantidad de líneas para que queden parejas
            $numeradas = $grupos->values()->map(fn ($arts, $i) => ['n' => $i + 1, 'cat' => $grupos->keys()[$i], 'arts' => $arts]);
            $mitad = ($numeradas->sum(fn ($g) => count($g['arts']) + 2)) / 2;
            $acumulado = 0;
            [$izq, $der] = $numeradas->partition(function ($g) use (&$acumulado, $mitad) {
                $antes = $acumulado;
                $acumulado += count($g['arts']) + 2;
                return $antes < $mitad && ($acumulado <= $mitad || $antes === 0 || $acumulado - $mitad < $mitad - $antes);
            });
        @endphp
        <table class="cols" cellspacing="0" cellpadding="0"><tr>
            @foreach (['izq' => $izq, 'der' => $der] as $lado => $columna)
                <td class="{{ $lado }}">
                    @foreach ($columna as $g)
                        <div class="grupo">
                            <div class="c"><span>{{ count($g['arts']) }} {{ count($g['arts']) === 1 ? 'guía' : 'guías' }}</span>{{ $g['n'] }}. {{ $categorias[$g['cat']][0] ?? $g['cat'] }}</div>
                            @foreach ($g['arts'] as $a)
                                <div class="a">{{ $a['titulo'] }}</div>
                            @endforeach
                        </div>
                    @endforeach
                </td>
            @endforeach
        </tr></table>
    </div>

    @foreach ($grupos as $cat => $arts)
        <div class="sec {{ $loop->first ? 'primera' : '' }}">
            @foreach ($arts as $a)
                @if ($loop->first)<div class="encabezado">
                    <div class="cat"><div class="num">Sección {{ $loop->parent->iteration }}</div><h2>{{ $categorias[$cat][0] ?? $cat }}</h2></div>@endif
                <div class="art">
                    <h3>{{ $a['titulo'] }}</h3>
                    <p class="res">{{ $a['resumen'] }}</p>
                    <ol>
                        @foreach ($a['pasos'] as $paso)
                            <li>{{ $paso }}</li>
                        @endforeach
                    </ol>
                    <div class="perf"><b>Para:</b> {{ collect($a['perfiles'])->map(fn ($p) => $perfiles[$p] ?? $p)->implode(', ') }}</div>
                </div>
                @if ($loop->first)</div>@endif
            @endforeach
        </div>
    @endforeach
</body>
</html>
