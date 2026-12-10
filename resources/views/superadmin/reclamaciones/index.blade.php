@extends('layouts.app')

@section('titulo', 'Libro de Reclamaciones')
@section('subtitulo', 'Reclamos y quejas registrados en la landing. Plazo legal de respuesta: 30 días calendario')

@push('styles')
    @include('admin.modulos._base')
    <style>
        .lr-filtros { display:flex; gap:8px; flex-wrap:wrap; align-items:center; }
        .lr-filtros input, .lr-filtros select { width:auto; min-width:150px; }
        .lr-filtros input[name="q"] { min-width:260px; }
        .lr-cons strong { display:block; font-size:14px; color:var(--fg); }
        .lr-cons small { color:var(--fg3); font-size:12px; }
        .lr-volver { display:inline-flex; align-items:center; gap:6px; font-size:13px; font-weight:600; margin-bottom:12px; text-decoration:none; }
    </style>
@endpush

@section('contenido')
    <a class="lr-volver" href="{{ route('superadmin.configuracion', ['tab' => 'portal']) }}"><x-icon name="chev-l" size="15" /> Volver a Configuración</a>

    <div class="stat-row">
        <div class="stat fade-in"><div class="stat-lbl">Registrados</div><div class="stat-val">{{ $resumen['total'] }}</div></div>
        <div class="stat fade-in" style="animation-delay:.05s"><div class="stat-lbl">Sin responder</div><div class="stat-val">{{ $resumen['sin_responder'] }}</div></div>
        <div class="stat fade-in" style="animation-delay:.1s"><div class="stat-lbl">Fuera de plazo</div><div class="stat-val" style="{{ $resumen['vencidos'] ? 'color:var(--red);' : '' }}">{{ $resumen['vencidos'] }}</div></div>
    </div>

    <div class="panel fade-in" style="padding:0;">
        <form class="panel-hd lr-filtros" method="GET">
            <input class="inp" name="q" value="{{ $filtros['q'] }}" placeholder="Buscar número, nombre, documento o correo">
            <select class="inp" name="estado">
                <option value="">Todos los estados</option>
                @foreach (\App\Models\LibroReclamacionGestion::ESTADOS as $k => $v)<option value="{{ $k }}" @selected($filtros['estado'] === $k)>{{ $v }}</option>@endforeach
            </select>
            <select class="inp" name="tipo">
                <option value="">Reclamos y quejas</option>
                @foreach (\App\Models\LibroReclamacion::TIPOS as $k => $v)<option value="{{ $k }}" @selected($filtros['tipo'] === $k)>{{ $v }}</option>@endforeach
            </select>
            <button class="btn btn-p btn-sm" type="submit">Filtrar</button>
            @if ($filtros['q'] !== '' || $filtros['estado'] || $filtros['tipo'])<a class="btn btn-g btn-sm" href="{{ route('superadmin.reclamaciones') }}">Limpiar</a>@endif
        </form>

        @if ($reclamos->isEmpty())
            <div class="vacio">
                <div class="vacio-ico"><x-icon name="inbox" size="22" /></div>
                <div class="vacio-ttl">No hay reclamaciones{{ $filtros['q'] !== '' || $filtros['estado'] || $filtros['tipo'] ? ' con estos filtros' : '' }}</div>
                <div class="vacio-txt">Las hojas que llenen los consumidores en la landing aparecen aquí.</div>
            </div>
        @else
            <div class="tbl-wrap">
                <table class="tbl">
                    <thead><tr><th>Número</th><th>Fecha</th><th>Tipo</th><th>Consumidor</th><th>Estado</th><th>Plazo</th><th></th></tr></thead>
                    <tbody>
                        @foreach ($reclamos as $r)
                            @include('superadmin.reclamaciones._fila', ['r' => $r])
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if ($reclamos->hasPages())<div style="padding:12px 16px;">{{ $reclamos->links() }}</div>@endif
        @endif
    </div>
@endsection
