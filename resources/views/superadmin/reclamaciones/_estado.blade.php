{{-- Etiqueta de estado y plazo de una hoja del Libro de Reclamaciones --}}
@php
    $est = $r->estado();
    $clase = ['pendiente' => 'b-a', 'en_proceso' => 'b-g', 'respondido' => 'b-ok'][$est] ?? 'b-n';
    $dias = $r->diasRestantes();
@endphp
@if (($que ?? 'estado') === 'estado')
    <span class="badge {{ $clase }}">{{ \App\Models\LibroReclamacionGestion::ESTADOS[$est] ?? $est }}</span>
@elseif ($r->respondido())
    <span style="color:var(--fg3);">Respondido</span>
@elseif ($dias < 0)
    <span style="color:var(--red);font-weight:700;">Vencido</span>
@elseif ($dias === 0)
    <span style="color:var(--amber);font-weight:700;">Vence hoy</span>
@else
    <span style="{{ $dias <= 5 ? 'color:var(--amber);font-weight:700;' : '' }}">{{ $dias }} {{ $dias === 1 ? 'día' : 'días' }}</span>
@endif
