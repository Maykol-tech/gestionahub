{{-- Pestaña Comprobantes: valores con que nace la facturación de cada negocio nuevo y resumen de solo lectura
     de la facturación electrónica de todos los negocios. Del token solo se muestra si está configurado. --}}
@php
    $cp = $comprobantes;
    $ambSel = old('ambiente_defecto', $cp['ambiente_defecto']);
    $nombresAmb = ['simulado' => 'Simulado', 'demo' => 'Demo', 'produccion' => 'Producción'];
@endphp
<style>
    .cf-comprobantes-serie { max-width:140px; text-transform:uppercase; }
    .cf-comprobantes-amb { border-color:#FDE68A; background:#FFFBEB; color:#92400E; margin-top:12px; }
    .cf-comprobantes-stats { display:grid; grid-template-columns:repeat(5, minmax(0, 1fr)); gap:10px; margin-bottom:14px; }
    .cf-comprobantes-stat { border:1px solid var(--border); border-radius:12px; padding:12px 14px; background:#fff; }
    .cf-comprobantes-stat b { display:block; font-size:20px; font-weight:700; color:var(--fg); font-variant-numeric:tabular-nums; }
    .cf-comprobantes-stat span { font-size:12px; color:var(--fg3); }
    .cf-comprobantes-badge { display:inline-flex; align-items:center; font-size:11px; font-weight:600; border:1px solid var(--border); border-radius:99px; padding:2px 9px; background:#fff; color:var(--fg2); white-space:nowrap; }
    .cf-comprobantes-badge.prod { color:#15803D; border-color:#BBF7D0; background:#F0FDF4; }
    .cf-comprobantes-badge.inc { color:#92400E; border-color:#FDE68A; background:#FFFBEB; margin-left:4px; }
    .cf-comprobantes-badge.off { color:var(--fg3); background:var(--surface3); }
    .cf-comprobantes-err { color:#DC2626; font-weight:600; }
    .cf-comprobantes-sub { font-size:11px; color:var(--fg3); }
    @media (max-width:1000px) { .cf-comprobantes-stats { grid-template-columns:repeat(3, minmax(0, 1fr)); } }
    @media (max-width:640px) { .cf-comprobantes-stats { grid-template-columns:repeat(2, minmax(0, 1fr)); } }
</style>

<div class="cf-body">
    <form method="POST" action="{{ route('superadmin.configuracion.comprobantes') }}" x-data="{ amb: @js($ambSel) }">
        @csrf
        <div class="sec-ttl">Valores para negocios nuevos</div>
        <div class="cf-ayuda" style="margin-top:0;margin-bottom:10px;">Con estos valores nace la facturación de cada negocio la primera vez que emite. No cambian a los negocios que ya tienen su configuración.</div>
        <div class="cf-grid">
            <div class="full">
                <label class="lbl" for="ambiente_defecto">Ambiente por defecto</label>
                <select class="inp" id="ambiente_defecto" name="ambiente_defecto" x-model="amb" style="max-width:360px;">
                    @foreach ($cp['ambientes'] as $clave => $nombre)
                        <option value="{{ $clave }}" @selected($ambSel === $clave)>{{ $nombre }}</option>
                    @endforeach
                </select>
                <div class="cf-ayuda">Simulado emite boletas de prueba sin conectarse a SUNAT. Es lo recomendado.</div>
            </div>
            <div>
                <label class="lbl" for="serie_factura_defecto">Serie de factura</label>
                <input class="inp cf-comprobantes-serie" id="serie_factura_defecto" name="serie_factura_defecto" maxlength="4" required value="{{ old('serie_factura_defecto', $cp['serie_factura_defecto']) }}" placeholder="F001">
                <div class="cf-ayuda">F más 3 letras o números.</div>
            </div>
            <div>
                <label class="lbl" for="serie_boleta_defecto">Serie de boleta</label>
                <input class="inp cf-comprobantes-serie" id="serie_boleta_defecto" name="serie_boleta_defecto" maxlength="4" required value="{{ old('serie_boleta_defecto', $cp['serie_boleta_defecto']) }}" placeholder="B001">
                <div class="cf-ayuda">B más 3 letras o números.</div>
            </div>
        </div>
        <div class="nota cf-comprobantes-amb" x-show="amb === 'produccion'" @if ($ambSel !== 'produccion') style="display:none;" @endif>
            <x-icon name="alert" size="16" />
            <div>Con Producción, los comprobantes de los negocios nuevos van a SUNAT de verdad. Igual no se emite nada hasta que cada negocio cargue su propia ruta y token de Nubefact. Recomendado: Simulado.</div>
        </div>
        <div class="cf-pie"><button class="btn btn-p" type="submit">Guardar cambios</button></div>
    </form>

    <div class="nota" style="margin-top:18px;">
        <x-icon name="alert" size="16" />
        <div>
            Cada negocio configura su propio emisor (RUC, ruta y token de Nubefact) desde su panel, en el módulo Comprobantes.
            @if ($cp['modulo_oculto'])
                Ahora ese módulo está oculto para todos los negocios (MODULOS_EXTRA=false en el .env).
            @endif
            Facturar las suscripciones de la plataforma es otra función y todavía no está disponible.
        </div>
    </div>

    <div class="sec-ttl cf-sec">Facturación por negocio</div>
    <div class="cf-comprobantes-stats">
        <div class="cf-comprobantes-stat"><b>{{ $cp['total'] }}</b><span>Negocios</span></div>
        <div class="cf-comprobantes-stat"><b>{{ $cp['configurados'] }}</b><span>Configurados</span></div>
        <div class="cf-comprobantes-stat"><b>{{ $cp['produccion'] }}</b><span>En producción</span></div>
        <div class="cf-comprobantes-stat"><b>{{ $cp['sin_configurar'] }}</b><span>Sin configurar</span></div>
        <div class="cf-comprobantes-stat"><b>{{ $cp['mes_aceptados'] }} / {{ $cp['mes_errores'] }}</b><span>Del mes: aceptados / con error</span></div>
    </div>

    @if (empty($cp['filas']))
        <div class="vacio" style="padding:26px 10px;">
            <div class="vacio-ico"><x-icon name="clipboard" size="22" /></div>
            <div class="vacio-ttl">Todavía no hay negocios</div>
            <div class="vacio-txt">Cuando un negocio se registre verás aquí su facturación.</div>
        </div>
    @else
        <div class="tbl-wrap" style="border:1px solid var(--border);border-radius:12px;">
            <table class="tbl">
                <thead><tr><th>Negocio</th><th>Facturación</th><th>Series</th><th>Token</th><th>Activo</th><th class="num">Aceptados</th><th class="num">Errores</th><th class="num">Rechazados</th></tr></thead>
                <tbody>
                    @foreach ($cp['filas'] as $f)
                        <tr>
                            <td><div style="font-weight:600;">{{ $f['nombre'] }}</div><div class="cf-comprobantes-sub">{{ ucfirst($f['estado_negocio']) }}</div></td>
                            <td>
                                @if ($f['ambiente'] === null)
                                    <span class="cf-comprobantes-badge off">Sin configurar</span>
                                @else
                                    <span class="cf-comprobantes-badge {{ $f['ambiente'] === 'produccion' ? 'prod' : '' }}">{{ $nombresAmb[$f['ambiente']] ?? $f['ambiente'] }}</span>
                                    @if ($f['incompleto'])
                                        <span class="cf-comprobantes-badge inc" title="En producción sin ruta o sin token de Nubefact: no puede emitir">Incompleto</span>
                                    @endif
                                @endif
                            </td>
                            <td>{{ $f['ambiente'] === null ? '-' : $f['serie_factura'] . ' / ' . $f['serie_boleta'] }}</td>
                            <td>{{ $f['ambiente'] === null ? '-' : ($f['token'] ? 'Sí' : 'No') }}</td>
                            <td>{{ $f['ambiente'] === null ? '-' : ($f['activo'] ? 'Sí' : 'No') }}</td>
                            <td class="num">{{ $f['aceptados'] }}</td>
                            <td class="num {{ $f['errores'] ? 'cf-comprobantes-err' : '' }}">{{ $f['errores'] }}</td>
                            <td class="num {{ $f['rechazados'] ? 'cf-comprobantes-err' : '' }}">{{ $f['rechazados'] }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="cf-ayuda">
            Solo lectura. Comprobantes creados desde el 1 de este mes.
            @if ($cp['total'] > count($cp['filas']))
                Se muestran los primeros {{ count($cp['filas']) }} de {{ $cp['total'] }} negocios, por nombre.
            @else
                Se muestran hasta {{ $cp['tope'] }} negocios.
            @endif
        </div>
    @endif
</div>
