@props(['p', 'i' => 0])
@php $externo = \Illuminate\Support\Str::startsWith($p['enlace'] ?? '', ['http://', 'https://']); @endphp
{{-- GEST-97: tarjeta de una entrada del blog (WordPress externo o artículo propio) --}}
<a class="blog-card rv" href="{{ $p['enlace'] }}" @if ($externo) target="_blank" rel="noopener" @endif style="--d:{{ $i * 100 }}ms" data-evento="blog_click">
    <div class="blog-img">
        {{-- Respaldo sin portada: el icono queda debajo; si la imagen falta o no carga, se ve el icono --}}
        <span><svg width="30" height="30" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6"/><path d="M16 13H8"/><path d="M16 17H8"/><path d="M10 9H8"/></svg></span>
        @if ($p['imagen'])<img src="{{ $p['imagen'] }}" alt="" loading="lazy" onerror="this.remove()">@endif
    </div>
    <div class="blog-body">
        <small>{{ $p['fecha'] }}</small>
        <strong>{{ $p['titulo'] }}</strong>
        <p>{{ $p['resumen'] }}</p>
        <span class="blog-mas">Leer artículo →</span>
    </div>
</a>
