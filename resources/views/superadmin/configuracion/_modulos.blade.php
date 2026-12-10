{{-- Pestaña Módulos: catálogo de módulos del panel y qué módulos opcionales ve cada negocio en su menú --}}
@php
    $cat = \App\Support\CatalogoModulos::class;
    $catalogo = $mod['catalogo'] ?? [];
    $negocios = $mod['negocios'] ?? [];
    $sel = $mod['negocio'] ?? null;
    $ocultosNeg = $mod['ocultos'] ?? [];
    $porClave = collect($catalogo)->keyBy('clave');
    $fueraAhora = \App\Support\ModulosPrototipo::ocultos();
    $marcados = old('visibles');
@endphp
<style>
    .cf-modulos-tag { display:inline-block; font-size:11px; font-weight:600; border:1px solid var(--border); border-radius:99px; padding:2px 9px; background:#fff; color:var(--fg2); white-space:nowrap; }
    .cf-modulos-mod { display:flex; align-items:center; gap:10px; }
    .cf-modulos-mod small { display:block; font-size:11px; color:var(--fg3); font-weight:400; }
    .cf-modulos-ico { width:30px; height:30px; border-radius:8px; border:1px solid var(--border); display:grid; place-items:center; color:var(--fg2); flex:none; }
    .cf-modulos-sub { font-size:12px; color:var(--fg2); }
    .cf-modulos-sel { display:flex; gap:8px; align-items:flex-end; flex-wrap:wrap; }
    .cf-modulos-sel .inp { max-width:360px; }
    .cf-modulos-lista { display:grid; grid-template-columns:repeat(3, minmax(0, 1fr)); gap:8px; }
    .cf-modulos-chk { display:flex; align-items:center; gap:8px; padding:10px 12px; border:1px solid var(--border); border-radius:10px; font-size:13px; color:var(--fg); background:#fff; }
    .cf-modulos-chk.off { background:var(--surface3); color:var(--fg3); }
    .cf-modulos-chk .cf-modulos-tag { margin-left:auto; }
    .cf-modulos-amb { border-color:#FDE68A; background:#FFFBEB; color:#92400E; }
    @media (max-width:1000px) { .cf-modulos-lista { grid-template-columns:repeat(2, minmax(0, 1fr)); } }
    @media (max-width:640px) { .cf-modulos-lista { grid-template-columns:1fr; } }
</style>

<div class="cf-body">
    <div class="sec-ttl">Módulos por negocio</div>
    @if (empty($negocios))
        <div class="vacio" style="padding:26px 10px;">
            <div class="vacio-ico"><x-icon name="briefcase" size="22" /></div>
            <div class="vacio-ttl">Todavía no hay negocios</div>
            <div class="vacio-txt">Cuando un negocio se registre podrás elegir aquí sus módulos.</div>
        </div>
    @else
        <form method="GET" action="{{ route('superadmin.configuracion') }}" class="cf-modulos-sel">
            <input type="hidden" name="tab" value="modulos">
            <div>
                <label class="lbl" for="negocio">Negocio</label>
                <select class="inp" id="negocio" name="negocio" onchange="this.form.submit()">
                    <option value="">Elige un negocio</option>
                    @foreach ($negocios as $n)
                        <option value="{{ $n['id'] }}" @selected($sel && $sel['id'] === $n['id'])>{{ $n['nombre'] }}{{ $n['rubro'] !== '' ? ' · ' . $n['rubro'] : '' }}</option>
                    @endforeach
                </select>
            </div>
            <button class="btn btn-g" type="submit"><x-icon name="search" size="14" /> Ver módulos</button>
        </form>

        @if ($sel)
            <form method="POST" action="{{ route('superadmin.configuracion.modulos') }}" style="margin-top:16px;">
                @csrf
                <input type="hidden" name="tenant_id" value="{{ $sel['id'] }}">
                <div class="nota cf-modulos-amb" style="margin-bottom:12px;">
                    <x-icon name="alert" size="16" />
                    <div>Ocultar un módulo lo quita del menú de ese negocio. Todavía no bloquea el acceso por URL ni depende del plan.</div>
                </div>

                <div class="lbl">Siempre visibles</div>
                <div class="cf-modulos-lista" style="margin-bottom:14px;">
                    @foreach (\App\Support\PlantillasRubro::MODULOS_BASE as $clave)
                        <label class="cf-modulos-chk off"><input type="checkbox" checked disabled> {{ $porClave[$clave]['nombre'] ?? $clave }} <span class="cf-modulos-tag">Siempre visible</span></label>
                    @endforeach
                </div>

                <div class="lbl">Opcionales de {{ $sel['nombre'] }}</div>
                <div class="cf-modulos-lista">
                    @foreach (\App\Support\PlantillasRubro::MODULOS_OPCIONALES as $clave => $nombre)
                        @php
                            $visible = ! in_array($clave, $ocultosNeg, true);
                            $fuera = in_array($clave, $fueraAhora, true);
                        @endphp
                        @if ($fuera)
                            <label class="cf-modulos-chk off"><input type="checkbox" disabled @checked($visible)> {{ $nombre }} <span class="cf-modulos-tag">Fuera del prototipo</span></label>
                        @else
                            <label class="cf-modulos-chk"><input type="checkbox" name="visibles[]" value="{{ $clave }}" @checked(is_array($marcados) ? in_array($clave, $marcados, true) : $visible)> {{ $nombre }}</label>
                        @endif
                    @endforeach
                </div>
                <div class="cf-ayuda">Marcado = se ve en el menú del negocio. Los módulos fuera del prototipo conservan lo que ya tenían.</div>

                <div class="cf-pie">
                    <a class="btn btn-g" href="{{ route('superadmin.configuracion', ['tab' => 'modulos']) }}">Cancelar</a>
                    <button class="btn btn-p" type="submit">Guardar módulos</button>
                </div>
            </form>
        @endif
    @endif

    <div class="sec-ttl cf-sec">Catálogo de módulos</div>
    <div class="cf-ayuda" style="margin:0 0 10px;">Tipo A: negocios de servicios. Tipo B: negocios de productos. «Siempre visible» no se puede ocultar; «Opcional» lo elige cada negocio.</div>
    <div class="nota">
        <x-icon name="alert" size="16" />
        <div>Los módulos «Fuera del prototipo» están ocultos para todos los negocios mientras MODULOS_EXTRA=false en el .env.{{ $fueraAhora ? '' : ' Ahora MODULOS_EXTRA está activo: se muestran.' }}</div>
    </div>
    <div class="tbl-wrap" style="border:1px solid var(--border);border-radius:12px;">
        <table class="tbl">
            <thead><tr><th>Módulo</th><th>Tipo</th><th>Grupo</th><th>Sugerido para</th><th>Roles</th></tr></thead>
            <tbody>
                @foreach ($catalogo as $m)
                    <tr>
                        <td>
                            <div class="cf-modulos-mod">
                                <span class="cf-modulos-ico"><x-icon :name="$m['icono']" size="15" /></span>
                                <div style="font-weight:600;">{{ $m['nombre'] }}<small>{{ $m['clave'] }}</small></div>
                            </div>
                        </td>
                        <td><span class="cf-modulos-tag">{{ $cat::NOMBRES_TIPO[$m['tipo']] }}</span></td>
                        <td>
                            <span class="cf-modulos-tag">{{ $cat::NOMBRES_GRUPO[$m['grupo']] }}</span>
                            @if ($m['fuera'] && $m['grupo'] !== 'prototipo')<span class="cf-modulos-tag">Fuera del prototipo</span>@endif
                        </td>
                        <td class="cf-modulos-sub">{{ $m['rubros'] ? implode(', ', $m['rubros']) : ($m['grupo'] === 'base' ? 'Todos' : '-') }}</td>
                        <td class="cf-modulos-sub">{{ implode(', ', $m['roles']) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
