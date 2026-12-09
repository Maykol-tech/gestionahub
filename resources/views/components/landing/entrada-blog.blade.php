@props(['p', 'i' => 0])
@php $externo = \Illuminate\Support\Str::startsWith($p['enlace'] ?? '', ['http://', 'https://']); @endphp
{{-- GEST-97: tarjeta de una entrada del blog (WordPress externo o artículo propio) --}}
<a class="blog-card rv" href="{{ $p['enlace'] }}" @if ($externo) target="_blank" rel="noopener" @endif style="--d:{{ $i * 100 }}ms" data-evento="blog_click">
    <div class="blog-img">
        @if ($p['imagen'])<img src="{{ $p['imagen'] }}" alt="" loading="lazy">@else<span>📰</span>@endif
    </div>
    <div class="blog-body">
        <small>{{ $p['fecha'] }}</small>
        <strong>{{ $p['titulo'] }}</strong>
        <p>{{ $p['resumen'] }}</p>
        <span class="blog-mas">Leer artículo →</span>
    </div>
</a>
