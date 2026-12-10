{{-- Pestaña Leads: etapas del embudo del tablero de leads y aviso por correo de cada lead nuevo --}}
@php
    $le = $c['leads'];
    $correoPlataforma = (string) $c['plataforma']['correo'];
    $mailRegistro = in_array(config('mail.default'), ['log', 'array'], true);
    $porClave = collect($leadsEtapas)->keyBy('clave');
    // Si la validación falló, se recupera lo que se escribió (con los datos de cada etapa existente)
    $filas = is_array(old('etapas'))
        ? collect(old('etapas'))->values()->map(function ($e) use ($porClave) {
            $clave = is_array($e) ? (string) ($e['clave'] ?? '') : '';
            $info = $porClave->get($clave);

            return [
                'clave' => $info ? $clave : '',
                'nombre' => is_array($e) ? (string) ($e['nombre'] ?? '') : '',
                'sistema' => (bool) ($info['sistema'] ?? false),
                'leads' => (int) ($info['leads'] ?? 0),
            ];
        })->all()
        : $leadsEtapas;
    $avisoActivo = old('aviso_activo', $le['aviso_activo']);
    $avisoActivo = $avisoActivo === true || $avisoActivo === 1 || $avisoActivo === '1';
@endphp
<style>
    .cf-leads-lista { display:grid; gap:8px; max-width:720px; }
    .cf-leads-fila { display:flex; align-items:center; gap:8px; padding:8px 10px; border:1px solid var(--border); border-radius:12px; background:#fff; }
    .cf-leads-fila .num { width:22px; text-align:center; font-size:12px; font-weight:700; color:var(--fg3); flex:none; }
    .cf-leads-fila .inp { flex:1; min-width:0; }
    .cf-leads-fila .cant { font-size:12px; color:var(--fg3); white-space:nowrap; min-width:64px; text-align:right; }
    .cf-leads-fila .sis { font-size:11px; font-weight:700; border-radius:99px; padding:2px 8px; background:var(--surface2); color:var(--fg2); white-space:nowrap; }
    .cf-leads-btn { width:32px; height:32px; display:grid; place-items:center; border:1px solid var(--border); border-radius:8px; background:#fff; color:var(--fg2); cursor:pointer; flex:none; padding:0; }
    .cf-leads-btn:hover:not(:disabled) { border-color:var(--accent); color:var(--accent); }
    .cf-leads-btn:disabled { opacity:.35; cursor:default; }
    .cf-leads-btn.quitar:hover:not(:disabled) { border-color:var(--red); color:var(--red); }
    .cf-leads-hueco { width:32px; flex:none; }
    .cf-leads-up { transform:rotate(180deg); }
    .cf-leads-sw { display:flex; align-items:center; gap:10px; font-size:14px; font-weight:600; color:var(--fg); cursor:pointer; margin:4px 0 10px; }
    .cf-leads-sw input { width:18px; height:18px; accent-color:var(--accent); }
    .cf-leads-amb { border-color:#FDE68A; background:#FFFBEB; color:#92400E; margin-top:12px; }
    @media (max-width:640px) { .cf-leads-fila { flex-wrap:wrap; } .cf-leads-fila .cant { min-width:0; } }
</style>

<form method="POST" action="{{ route('superadmin.configuracion.leads') }}" class="cf-body"
      x-data="{ etapas: @js($filas), agregar() { if (this.etapas.length < 12) this.etapas.push({ clave: '', nombre: '', sistema: false, leads: 0 }); this.$nextTick(() => { const i = this.$root.querySelectorAll('.cf-leads-fila input[type=text]'); if (i.length) i[i.length - 1].focus(); }); }, mover(i, d) { const j = i + d; if (j < 0 || j >= this.etapas.length) return; const e = this.etapas.splice(i, 1)[0]; this.etapas.splice(j, 0, e); }, quitar(i) { this.etapas.splice(i, 1); } }">
    @csrf
    <div style="display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap;">
        <div class="sec-ttl" style="margin:0;">Etapas del embudo</div>
        <a class="btn btn-g" href="{{ route('superadmin.leads') }}"><x-icon name="users" size="15" /> Abrir el tablero de leads</a>
    </div>
    <div class="cf-ayuda" style="margin:6px 0 12px;">Son las columnas del tablero de leads, en este orden. Puedes renombrarlas, ordenarlas y agregar las tuyas (hasta 12). Las marcadas "del sistema" no se pueden quitar porque el sistema las usa: Nuevo al llegar un lead, Demo al registrarse y Ganado al pagar un plan.</div>

    <div class="cf-leads-lista">
        <template x-for="(e, i) in etapas" :key="i + '-' + e.clave">
            <div class="cf-leads-fila">
                <span class="num" x-text="i + 1"></span>
                <input type="hidden" :name="'etapas[' + i + '][clave]'" :value="e.clave">
                <input type="text" class="inp" :name="'etapas[' + i + '][nombre]'" x-model="e.nombre" maxlength="40" required placeholder="Nombre de la etapa" :aria-label="'Nombre de la etapa ' + (i + 1)">
                <span class="cant" x-text="e.clave ? (e.leads === 1 ? '1 lead' : e.leads + ' leads') : 'Nueva'"></span>
                <button type="button" class="cf-leads-btn" @click="mover(i, -1)" :disabled="i === 0" title="Subir" aria-label="Subir"><span class="cf-leads-up" style="display:grid;"><x-icon name="chev-d" size="15" /></span></button>
                <button type="button" class="cf-leads-btn" @click="mover(i, 1)" :disabled="i === etapas.length - 1" title="Bajar" aria-label="Bajar"><x-icon name="chev-d" size="15" /></button>
                <template x-if="e.sistema"><span class="sis">del sistema</span></template>
                <template x-if="! e.sistema"><button type="button" class="cf-leads-btn quitar" @click="quitar(i)" :disabled="e.leads > 0" :title="e.leads > 0 ? 'Mueve sus leads a otra etapa antes de quitarla' : 'Quitar etapa'" aria-label="Quitar etapa"><x-icon name="trash" size="15" /></button></template>
            </div>
        </template>
    </div>
    <div style="margin-top:10px;">
        <button type="button" class="btn btn-g" @click="agregar()" :disabled="etapas.length >= 12"><x-icon name="plus" size="15" /> Agregar etapa</button>
    </div>

    <div class="sec-ttl cf-sec">Aviso de lead nuevo</div>
    <input type="hidden" name="aviso_activo" value="0">
    <label class="cf-leads-sw"><input type="checkbox" name="aviso_activo" value="1" @checked($avisoActivo)> Enviar un correo cada vez que llega un lead nuevo</label>
    <div class="cf-grid">
        <div>
            <label class="lbl" for="aviso_correo">Correo que recibe los avisos</label>
            <input class="inp" type="email" id="aviso_correo" name="aviso_correo" maxlength="150" value="{{ old('aviso_correo', $le['aviso_correo']) }}" placeholder="{{ $correoPlataforma ?: 'ventas@tunegocio.pe' }}">
            <div class="cf-ayuda">Si lo dejas vacío, se usa el correo de contacto de la pestaña Negocio{{ $correoPlataforma ? ' (' . $correoPlataforma . ')' : '' }}. Si una persona vuelve a escribir, no se envía otro aviso: se anota en su lead.</div>
        </div>
    </div>
    @if ($mailRegistro)
        <div class="nota cf-leads-amb">
            <x-icon name="alert" size="16" />
            <div>El envío de correos está en modo registro: los avisos se guardan en storage/logs y no llegan a nadie hasta configurar un servidor de correo (MAIL_MAILER) en el .env.</div>
        </div>
    @endif

    <div class="cf-pie"><button class="btn btn-p" type="submit">Guardar cambios</button></div>
</form>
