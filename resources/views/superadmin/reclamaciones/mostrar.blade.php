@extends('layouts.app')

@section('titulo', 'Reclamación ' . $r->numero)
@section('subtitulo', (\App\Models\LibroReclamacion::TIPOS[$r->tipo] ?? $r->tipo) . ' registrado el ' . $r->created_at?->timezone(config('app.timezone'))->format('d/m/Y H:i'))

@push('styles')
    @include('admin.modulos._base')
    <style>
        .lr-volver { display:inline-flex; align-items:center; gap:6px; font-size:13px; font-weight:600; line-height:20px; margin:0 16px 12px 0; text-decoration:none; }
        .lr-dos { display:grid; grid-template-columns:minmax(0, 1.2fr) minmax(0, 1fr); gap:14px; align-items:start; }
        .lr-datos { display:grid; grid-template-columns:150px 1fr; gap:8px 14px; padding:16px; font-size:13px; margin:0; }
        .lr-datos dt { color:var(--fg3); }
        .lr-datos dd { margin:0; color:var(--fg); word-break:break-word; }
        .lr-detalle { white-space:pre-line; }
        .lr-form { padding:16px; }
        .lr-meta { font-size:12px; color:var(--fg3); margin-top:8px; }
        @media (max-width:900px) { .lr-dos { grid-template-columns:1fr; } }
    </style>
@endpush

@section('contenido')
    <div style="display:flex;align-items:center;flex-wrap:wrap;">
        <a class="lr-volver" href="{{ route('superadmin.reclamaciones') }}"><x-icon name="chev-l" size="15" /> Volver a la lista</a>
        <a class="lr-volver" href="{{ route('superadmin.configuracion', ['tab' => 'portal']) }}">Volver a Configuración</a>
    </div>

    @if (session('ok'))<div class="panel fade-in" style="padding:12px 16px;margin-bottom:12px;color:#15803D;font-weight:600;">{{ session('ok') }}</div>@endif
    @if ($errors->any())<div class="panel fade-in" style="padding:12px 16px;margin-bottom:12px;color:#B91C1C;">@foreach ($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>@endif

    <div class="lr-dos">
        <div class="panel fade-in" style="padding:0;">
            <div class="panel-hd"><span class="panel-ttl">Hoja de reclamación</span><span style="margin-left:auto;">@include('superadmin.reclamaciones._estado', ['r' => $r, 'que' => 'estado'])</span></div>
            <dl class="lr-datos">
                <dt>Número</dt><dd><strong>{{ $r->numero }}</strong></dd>
                <dt>Tipo</dt><dd>{{ \App\Models\LibroReclamacion::TIPOS[$r->tipo] ?? $r->tipo }}</dd>
                <dt>Fecha</dt><dd>{{ $r->created_at?->timezone(config('app.timezone'))->format('d/m/Y H:i') }}</dd>
                <dt>Plazo para responder</dt><dd>{{ $r->plazo()->format('d/m/Y') }} · @include('superadmin.reclamaciones._estado', ['r' => $r, 'que' => 'plazo'])</dd>
                <dt>Consumidor</dt><dd>{{ $r->nombre }}</dd>
                <dt>Documento</dt><dd>{{ $r->documento_tipo }} {{ $r->documento }}</dd>
                <dt>Correo</dt><dd><a href="mailto:{{ $r->email }}">{{ $r->email }}</a></dd>
                <dt>Teléfono</dt><dd>{{ $r->telefono ?: '—' }}</dd>
                <dt>Pedido o servicio</dt><dd>{{ $r->pedido ?: '—' }}</dd>
                <dt>Detalle</dt><dd class="lr-detalle">{{ $r->detalle }}</dd>
                <dt>IP</dt><dd>{{ $r->ip ?: '—' }}</dd>
            </dl>
        </div>

        <div class="panel fade-in" style="padding:0;">
            <div class="panel-hd"><span class="panel-ttl">Seguimiento</span></div>
            <form class="lr-form" method="POST" action="{{ route('superadmin.reclamaciones.actualizar', $r->id) }}">
                @csrf @method('PATCH')
                <label class="lbl" for="estado">Estado</label>
                <select class="inp" id="estado" name="estado">
                    @foreach (\App\Models\LibroReclamacionGestion::ESTADOS as $k => $v)<option value="{{ $k }}" @selected(old('estado', $r->estado()) === $k)>{{ $v }}</option>@endforeach
                </select>
                <label class="lbl" for="respuesta" style="margin-top:12px;">Respuesta al consumidor</label>
                <textarea class="inp" id="respuesta" name="respuesta" rows="8" maxlength="5000" placeholder="Copia aquí la respuesta que enviaste al consumidor">{{ old('respuesta', $r->gestion?->respuesta) }}</textarea>
                <div class="lr-meta">Obligatoria para marcarlo como respondido. Envía la respuesta al correo del consumidor y guárdala aquí como constancia.</div>
                @if ($r->gestion?->respondido_at)
                    <div class="lr-meta">Respondido el {{ $r->gestion->respondido_at->timezone(config('app.timezone'))->format('d/m/Y H:i') }}@if ($r->gestion->usuario) por {{ $r->gestion->usuario->name }}@endif.</div>
                @endif
                <div style="display:flex;justify-content:flex-end;margin-top:14px;"><button class="btn btn-p" type="submit">Guardar</button></div>
            </form>
        </div>
    </div>
@endsection
