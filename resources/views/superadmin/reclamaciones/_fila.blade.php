<tr>
    <td><strong>{{ $r->numero }}</strong></td>
    <td>{{ $r->created_at?->timezone(config('app.timezone'))->format('d/m/Y') }}</td>
    <td>{{ \App\Models\LibroReclamacion::TIPOS[$r->tipo] ?? $r->tipo }}</td>
    <td><div class="lr-cons"><strong>{{ $r->nombre }}</strong><small>{{ $r->documento_tipo }} {{ $r->documento }}</small></div></td>
    <td>@include('superadmin.reclamaciones._estado', ['r' => $r, 'que' => 'estado'])</td>
    <td>@include('superadmin.reclamaciones._estado', ['r' => $r, 'que' => 'plazo'])</td>
    <td style="text-align:right;"><a class="btn btn-g btn-sm" href="{{ route('superadmin.reclamaciones.mostrar', $r->id) }}">Ver</a></td>
</tr>
