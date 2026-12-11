{{-- Pestaña Consultas externas: proveedor de consulta RUC (SUNAT) / DNI (RENIEC) y su token.
     El token nunca se imprime (ni en claro ni cifrado): solo se muestra si está configurado. --}}
@php
    $co = $consultas;
    $activoVal = (bool) old('activo', $co['activo']);
@endphp
<style>
    .cf-consultas-sw { display:flex; align-items:center; gap:10px; font-size:14px; font-weight:600; color:var(--fg); cursor:pointer; margin:4px 0 10px; }
    .cf-consultas-sw input { width:18px; height:18px; accent-color:var(--accent); }
    .cf-consultas-badge { display:inline-flex; align-items:center; gap:5px; font-size:11px; font-weight:700; border-radius:99px; padding:3px 10px; background:var(--surface2); color:var(--fg2); margin-left:6px; vertical-align:middle; }
    .cf-consultas-badge.si { background:#DCFCE7; color:#15803D; }
    .cf-consultas-amb { border-color:#FDE68A; background:#FFFBEB; color:#92400E; margin-top:12px; }
    .cf-consultas-check { display:flex; align-items:center; gap:8px; font-size:13px; color:var(--fg2); margin-top:8px; cursor:pointer; }
    .cf-consultas-prueba { display:grid; grid-template-columns:140px minmax(0, 1fr) auto; gap:8px; align-items:end; }
    .cf-consultas-res { margin-top:12px; border:1px solid var(--border); border-radius:12px; padding:12px 14px; background:var(--surface3, #F8FAFC); font-size:13px; }
    .cf-consultas-res dl { display:grid; grid-template-columns:140px minmax(0, 1fr); gap:4px 12px; margin:0; }
    .cf-consultas-res dt { color:var(--fg3); }
    .cf-consultas-res dd { margin:0; color:var(--fg); font-weight:600; word-break:break-word; }
    .cf-consultas-res.mal { border-color:#FECACA; background:#FEF2F2; color:#991B1B; }
    @media (max-width:640px) { .cf-consultas-prueba { grid-template-columns:1fr; } }
</style>

<div class="cf-body">
    <form method="POST" action="{{ route('superadmin.configuracion.consultas') }}" autocomplete="off">
        @csrf
        <div class="sec-ttl">Consulta de RUC y DNI</div>
        <div class="cf-ayuda" style="margin-top:0;margin-bottom:10px;">Con esto aparece un botón «Buscar» junto al RUC o DNI en el alta de clientes, al emitir comprobantes y en la pestaña Negocio: completa la razón social o el nombre y la dirección. Cada consulta puede tener costo o un límite mensual según el plan del proveedor.</div>

        <input type="hidden" name="activo" value="0">
        <label class="cf-consultas-sw"><input type="checkbox" name="activo" value="1" @checked($activoVal)> Activar la consulta de documentos</label>

        <div class="cf-grid">
            <div>
                <label class="lbl" for="proveedor">Proveedor</label>
                <select class="inp" id="proveedor" name="proveedor">
                    <option value="">Elige un proveedor</option>
                    @foreach ($co['proveedores'] as $clave => $nombre)
                        <option value="{{ $clave }}" @selected(old('proveedor', $co['proveedor']) === $clave)>{{ $nombre }}</option>
                    @endforeach
                </select>
                <div class="cf-ayuda">El token se obtiene en la cuenta que crees en la web del proveedor.</div>
            </div>
            <div>
                <label class="lbl" for="token">Token de acceso
                    <span class="cf-consultas-badge {{ $co['configurado'] ? 'si' : '' }}">Configurado: {{ $co['configurado'] ? 'Sí' : 'No' }}</span>
                </label>
                <input class="inp" type="password" id="token" name="token" maxlength="500" autocomplete="off" spellcheck="false" placeholder="{{ $co['configurado'] ? 'Token guardado' : 'Pega aquí el token' }}">
                <div class="cf-ayuda">Déjalo en blanco para conservar el actual. Se guarda cifrado y no se vuelve a mostrar.</div>
                @if ($co['configurado'])
                    <label class="cf-consultas-check"><input type="checkbox" name="quitar_token" value="1"> Quitar el token guardado</label>
                @endif
            </div>
        </div>

        @if (! $co['activo'] || ! $co['configurado'])
            <div class="nota cf-consultas-amb">
                <x-icon name="alert" size="16" />
                <div>
                    @if (! $co['configurado'])
                        Falta el token del proveedor: sin él la consulta no funciona y el botón «Buscar» no aparece.
                    @else
                        La consulta está apagada: el botón «Buscar» no aparece en los formularios.
                    @endif
                </div>
            </div>
        @endif

        <div class="cf-pie"><button class="btn btn-p" type="submit">Guardar cambios</button></div>
    </form>

    <div class="sec-ttl cf-sec">Probar consulta</div>
    <div class="cf-ayuda" style="margin-top:0;margin-bottom:10px;">Usa la configuración guardada. Sirve para confirmar que el token y el proveedor responden bien antes de usarlo en los formularios.</div>
    <div x-data="{
            tipo: 'ruc', numero: '', cargando: false, res: null, error: '',
            async probar() {
                this.cargando = true; this.res = null; this.error = '';
                try {
                    const r = await fetch(@js(route('consultas.documento')), {
                        method: 'POST', credentials: 'same-origin',
                        headers: { 'Accept': 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content, 'X-Requested-With': 'XMLHttpRequest' },
                        body: JSON.stringify({ tipo: this.tipo, numero: this.numero.replace(/\D/g, '') }),
                    });
                    const j = await r.json().catch(() => ({}));
                    if (r.ok && j.ok) this.res = j.data;
                    else this.error = r.status === 429 ? 'Hiciste muchas consultas seguidas. Espera un minuto.' : (j.message || 'No se encontró el documento o el servicio no respondió.');
                } catch (e) { this.error = 'Sin conexión con el servidor.'; }
                this.cargando = false;
            } }">
        <form class="cf-consultas-prueba" @submit.prevent="probar()">
            <div>
                <label class="lbl" for="prueba_tipo">Documento</label>
                <select class="inp" id="prueba_tipo" x-model="tipo"><option value="ruc">RUC</option><option value="dni">DNI</option></select>
            </div>
            <div>
                <label class="lbl" for="prueba_numero">Número</label>
                <input class="inp" id="prueba_numero" x-model="numero" inputmode="numeric" :maxlength="tipo === 'ruc' ? 11 : 8" :placeholder="tipo === 'ruc' ? '20123456789' : '12345678'">
            </div>
            <button class="btn btn-g" type="submit" :disabled="cargando || ! numero"><x-icon name="search" size="15" /> <span x-text="cargando ? 'Consultando...' : 'Probar consulta'">Probar consulta</span></button>
        </form>
        <template x-if="error"><div class="cf-consultas-res mal" x-text="error"></div></template>
        <template x-if="res">
            <div class="cf-consultas-res">
                <dl>
                    <dt>Documento</dt><dd x-text="(res.tipo || '').toUpperCase() + ' ' + res.documento"></dd>
                    <dt x-text="res.tipo === 'ruc' ? 'Razón social' : 'Nombre'"></dt><dd x-text="res.razon_social || res.nombre"></dd>
                    <dt>Dirección</dt><dd x-text="res.direccion || '-'"></dd>
                    <template x-if="res.tipo === 'ruc'"><dt>Estado</dt></template><template x-if="res.tipo === 'ruc'"><dd x-text="res.estado || '-'"></dd></template>
                    <template x-if="res.tipo === 'ruc'"><dt>Condición</dt></template><template x-if="res.tipo === 'ruc'"><dd x-text="res.condicion || '-'"></dd></template>
                </dl>
            </div>
        </template>
    </div>
</div>
