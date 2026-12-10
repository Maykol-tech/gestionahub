{{-- Pestaña Planes y Suscripciones: prueba gratis, avisos, días de gracia, precio anual y resumen de planes y cobros --}}
@php
    $aj = \App\Support\AjustesSuscripcion::class;
    $avisosTxt = old('avisos', implode(', ', $aj::avisos()));
    $mailRegistro = in_array(config('mail.default'), ['log', 'array'], true);
    $cobros = \App\Support\Suscripciones::cobros();
    $manuales = array_filter([
        'Yape' => $cobros['yape'] !== '',
        'Plin' => $cobros['plin'] !== '',
        'Transferencia' => $cobros['cuenta'] !== '' || $cobros['cci'] !== '',
    ]);
    $niubiz = \App\Support\Niubiz::configurado();
    $nombresModulos = \App\Support\PlantillasRubro::MODULOS_OPCIONALES;
@endphp
<style>
    .cf-planes-num { max-width:160px; }
    .cf-planes-vivo { font-size:13px; font-weight:600; color:var(--fg); margin-top:8px; }
    .cf-planes-amb { border-color:#FDE68A; background:#FFFBEB; color:#92400E; margin:10px 0 0; }
    .cf-planes-cobros { display:flex; gap:10px; flex-wrap:wrap; align-items:center; font-size:13px; color:var(--fg2); }
    .cf-planes-chip { display:inline-flex; align-items:center; gap:6px; font-size:12px; font-weight:600; border:1px solid var(--border); border-radius:99px; padding:4px 10px; background:#fff; color:var(--fg2); }
    .cf-planes-chip.si { color:#15803D; border-color:#BBF7D0; background:#F0FDF4; }
</style>

<div class="cf-body">
    <form method="POST" action="{{ route('superadmin.configuracion.planes') }}"
          x-data="{ meses: @js((float) old('meses_anual', $aj::mesesAnual())),
                    get desc() { const m = Number(this.meses) || 0; return Math.round((1 - m / 12) * 100); },
                    get gratis() { const g = Math.round((12 - (Number(this.meses) || 0)) * 100) / 100; return g; } }">
        @csrf
        <div class="sec-ttl">Prueba gratis</div>
        <div class="cf-grid">
            <div>
                <label class="lbl" for="dias_prueba">Días de prueba gratis</label>
                <input class="inp cf-planes-num" type="number" id="dias_prueba" name="dias_prueba" min="1" max="90" step="1" required value="{{ old('dias_prueba', $aj::diasPrueba()) }}">
                <div class="cf-ayuda">Solo aplica a los negocios que se registren desde ahora.</div>
            </div>
        </div>

        <div class="sec-ttl cf-sec">Avisos antes de que termine la prueba</div>
        <div class="cf-grid">
            <div>
                <label class="lbl" for="avisos">Días antes del fin en que se avisa por correo</label>
                <input class="inp" id="avisos" name="avisos" maxlength="40" placeholder="7, 3, 1" value="{{ $avisosTxt }}">
                <div class="cf-ayuda">Números separados por comas, entre 1 y 60, hasta 5 avisos. Cada aviso se envía una sola vez. Déjalo vacío para no enviar avisos.</div>
            </div>
        </div>
        @if ($mailRegistro)
            <div class="nota cf-planes-amb">
                <x-icon name="alert" size="16" />
                <div>El envío de correos está en modo registro: los avisos se guardan en storage/logs y no llegan a nadie hasta configurar un servidor de correo (MAIL_MAILER) en el .env.</div>
            </div>
        @endif

        <div class="sec-ttl cf-sec">Días de gracia tras vencer el pago</div>
        <div class="cf-grid">
            <div>
                <label class="lbl" for="gracia">Días de gracia</label>
                <input class="inp cf-planes-num" type="number" id="gracia" name="gracia" min="0" max="30" step="1" required value="{{ old('gracia', $aj::gracia()) }}">
                <div class="cf-ayuda">Días que un negocio con pago vencido sigue trabajando antes de quedar en solo lectura.</div>
            </div>
        </div>
        <div class="nota cf-planes-amb">
            <x-icon name="alert" size="16" />
            <div>Se aplica de inmediato a todos los negocios con pago vencido.</div>
        </div>

        <div class="sec-ttl cf-sec">Precio anual</div>
        <div class="cf-grid">
            <div>
                <label class="lbl" for="meses_anual">Meses que se cobran por un año</label>
                <input class="inp cf-planes-num" type="number" id="meses_anual" name="meses_anual" min="1" max="12" step="0.5" required x-model="meses" value="{{ old('meses_anual', $aj::numero($aj::mesesAnual())) }}">
                <div class="cf-planes-vivo">
                    <span x-show="gratis > 0">Equivale a <span x-text="desc"></span>% de descuento / <span x-text="gratis"></span> <span x-text="gratis === 1 ? 'mes gratis' : 'meses gratis'"></span>.</span>
                    <span x-show="gratis <= 0" x-cloak>Sin descuento: el año cuesta 12 meses.</span>
                </div>
                <div class="cf-ayuda">El precio anual de cada plan es su precio mensual por estos meses. Los planes con un precio anual propio lo mantienen.</div>
            </div>
        </div>

        <div class="cf-pie"><button class="btn btn-p" type="submit">Guardar cambios</button></div>
    </form>

    <div class="sec-ttl cf-sec" style="display:flex;align-items:center;gap:10px;">
        <span>Planes</span>
        <a class="btn btn-g btn-sm" style="margin-left:auto;" href="{{ route('superadmin.panel', ['tab' => 'planes']) }}"><x-icon name="pen" size="14" /> Editar planes</a>
    </div>
    @if (empty($planes))
        <div class="vacio" style="padding:26px 10px;">
            <div class="vacio-ico"><x-icon name="card" size="22" /></div>
            <div class="vacio-ttl">Todavía no hay planes</div>
            <div class="vacio-txt">Créalos con «Editar planes».</div>
        </div>
    @else
        <div class="tbl-wrap" style="border:1px solid var(--border);border-radius:12px;">
            <table class="tbl">
                <thead><tr><th>Plan</th><th class="num">Mensual</th><th class="num">Anual</th><th class="num">Usuarios</th><th class="num">Sucursales</th><th>Módulos</th><th>Estado</th></tr></thead>
                <tbody>
                    @foreach ($planes as $pl)
                        <tr>
                            <td><div style="font-weight:600;">{{ $pl['nombre'] }}</div><div style="font-size:11px;color:var(--fg3);">{{ $pl['slug'] }}</div></td>
                            <td class="num">S/ {{ number_format($pl['precio_mensual'], 2) }}</td>
                            <td class="num">S/ {{ number_format($pl['precio_anual'], 2) }}<div style="font-size:11px;color:var(--fg3);">{{ $pl['precio_anual_propio'] !== null ? 'Precio propio' : 'Automático' }}</div></td>
                            <td class="num">{{ $pl['max_usuarios'] }}</td>
                            <td class="num">{{ $pl['max_sucursales'] }}</td>
                            <td title="{{ implode(', ', array_map(fn ($k) => $nombresModulos[$k] ?? $k, $pl['modulos'])) }}">{{ $pl['modulos'] ? count($pl['modulos']) . ' ' . (count($pl['modulos']) === 1 ? 'módulo' : 'módulos') : 'Todos' }}</td>
                            <td>{{ $pl['activo'] ? 'Activo' : 'Oculto' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="cf-ayuda">Los módulos del plan son informativos: todavía no bloquean el acceso.</div>
    @endif

    <div class="sec-ttl cf-sec">Cobros</div>
    <div class="cf-planes-cobros">
        <span class="cf-planes-chip {{ $manuales ? 'si' : '' }}"><x-icon name="cash" size="14" /> Yape, Plin y transferencia: {{ $manuales ? implode(', ', array_keys($manuales)) . ' con datos' : 'sin datos' }}</span>
        <span class="cf-planes-chip {{ $niubiz ? 'si' : '' }}"><x-icon name="card" size="14" /> Tarjeta (Niubiz): {{ $niubiz ? 'configurado' : 'no configurado' }}</span>
        <a class="btn btn-g btn-sm" href="{{ route('superadmin.suscripciones') }}"><x-icon name="arrow-right" size="14" /> Ir a Suscripciones</a>
    </div>
    <div class="cf-ayuda">Los datos de Yape, Plin y transferencia se editan en Suscripciones. Las credenciales de Niubiz se configuran en el archivo .env del servidor.</div>
</div>
