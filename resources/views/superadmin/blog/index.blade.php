@extends('layouts.app')

@section('titulo', 'Blog')
@section('subtitulo', 'Artículos de la landing: escribe, programa y publica sin tocar código')

@section('acciones')
    <a class="btn btn-p" href="{{ route('superadmin.blog.crear') }}"><x-icon name="plus" size="15" /> Nuevo artículo</a>
@endsection

@push('styles')
    @include('admin.modulos._base')
    <style>
        .bl-filtros { display:flex; gap:6px; flex-wrap:wrap; padding:14px 16px; border-bottom:1px solid var(--border); }
        .bl-filtros a { display:inline-flex; align-items:center; gap:6px; padding:6px 12px; border-radius:99px; border:1px solid var(--border); font-size:13px; font-weight:600; color:var(--fg2); text-decoration:none; background:#fff; }
        .bl-filtros a.on { background:var(--accent); border-color:var(--accent); color:#fff; }
        .bl-filtros a small { font-weight:700; opacity:.75; }
        .bl-tit { display:flex; align-items:center; gap:12px; }
        .bl-mini { width:56px; height:38px; border-radius:8px; background:var(--surface2); object-fit:cover; flex:none; display:grid; place-items:center; color:var(--fg3); }
        .bl-tit strong { display:block; font-size:14px; color:var(--fg); }
        .bl-tit small { color:var(--fg3); font-size:12px; }
        .est { display:inline-block; font-size:11px; font-weight:700; border-radius:99px; padding:3px 10px; }
        .est-publicado { background:var(--greenl); color:#15803D; }
        .est-programado { background:var(--ambl); color:#92400E; }
        .est-borrador { background:var(--surface2); color:var(--fg2); }
        .bl-acc { display:flex; gap:6px; justify-content:flex-end; }
    </style>
@endpush

@section('contenido')
    @if (session('ok'))<div class="panel fade-in" style="padding:12px 16px;margin-bottom:12px;color:#15803D;font-weight:600;">{{ session('ok') }}</div>@endif

    <div class="panel fade-in" style="padding:0;">
        <div class="bl-filtros">
            <a href="{{ route('superadmin.blog') }}" class="{{ ! $estado ? 'on' : '' }}">Todos <small>{{ $totales->sum() }}</small></a>
            @foreach (\App\Models\BlogArticulo::ESTADOS as $k => $v)
                <a href="{{ route('superadmin.blog', ['estado' => $k]) }}" class="{{ $estado === $k ? 'on' : '' }}">{{ $v }} <small>{{ $totales[$k] ?? 0 }}</small></a>
            @endforeach
        </div>

        @if ($articulos->isEmpty())
            <div class="vacio">
                <div class="vacio-ico"><x-icon name="pen" size="22" /></div>
                <div class="vacio-ttl">Todavía no hay artículos aquí</div>
                <div class="vacio-txt">Escribe el primero y publícalo en la landing.</div>
                <a class="btn btn-p vacio-acc" href="{{ route('superadmin.blog.crear') }}">Nuevo artículo</a>
            </div>
        @else
            <div class="tbl-wrap">
                <table class="tbl">
                    <thead><tr><th>Artículo</th><th>Etiqueta</th><th>Estado</th><th>Fecha</th><th></th></tr></thead>
                    <tbody>
                        @foreach ($articulos as $a)
                            @php $est = $a->estadoVisible(); @endphp
                            <tr>
                                <td>
                                    <div class="bl-tit">
                                        @if ($a->portadaUrl())<img class="bl-mini" src="{{ $a->portadaUrl() }}" alt="" onerror="this.replaceWith(Object.assign(document.createElement('span'), { className: 'bl-mini' }))">@else<span class="bl-mini"><x-icon name="image" size="16" /></span>@endif
                                        <div><strong>{{ $a->titulo }}</strong><small>/blog/{{ $a->slug }}</small></div>
                                    </div>
                                </td>
                                <td>{{ $a->etiqueta ?: '—' }}</td>
                                <td><span class="est est-{{ $est }}">{{ \App\Models\BlogArticulo::ESTADOS[$est] ?? $est }}</span></td>
                                <td>{{ $a->publicado_en ? $a->publicado_en->format('d/m/Y H:i') : '—' }}</td>
                                <td>
                                    <div class="bl-acc">
                                        @if ($a->visible())<a class="btn btn-g btn-sm" href="{{ url('/blog/' . $a->slug) }}" target="_blank" rel="noopener">Ver</a>@endif
                                        <a class="btn btn-g btn-sm" href="{{ route('superadmin.blog.editar', $a) }}">Editar</a>
                                        <form method="POST" action="{{ route('superadmin.blog.eliminar', $a) }}" onsubmit="return confirm('¿Eliminar «{{ addslashes($a->titulo) }}»? No se puede deshacer.')">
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
            @if ($articulos->hasPages())<div style="padding:12px 16px;">{{ $articulos->links() }}</div>@endif
        @endif
    </div>
@endsection
