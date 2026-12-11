{{--
    Botón "Buscar" de RUC/DNI (Configuración general > Consultas externas). Incluir una vez por página, solo si
    \App\Support\ConsultaDocumento::disponible(). Solo completa campos: no cambia la validación ni el envío.

    Uso con atributos:
      <button type="button" data-buscar-doc
              data-numero-from="#ruc"            selector del campo con el número
              data-tipo="ruc"                    opcional: ruc | dni (si falta, data-tipo-from o el largo del número)
              data-tipo-from="[name=tipo]"       opcional: campo con ruc/dni o 01 (factura) / 03 (boleta)
              data-fill-nombre="#nombre"         campo para el nombre o la razón social
              data-fill-direccion="#direccion">  campo para la dirección
    Uso desde JS: ghBuscarDocumento('ruc', '20123456789').then(r => r.ok && console.log(r.data))
    Los selectores se buscan primero dentro del formulario del botón y luego en toda la página.
--}}
@once
<style>
    .gh-doc-fila { display:flex; gap:6px; align-items:stretch; }
    .gh-doc-fila > .inp, .gh-doc-fila > .inp-ico { flex:1; min-width:0; }
    .gh-doc-fila > .btn { flex:none; white-space:nowrap; }
    .gh-doc-msg { font-size:12px; margin-top:4px; color:var(--fg3, #475569); }
    .gh-doc-msg.ok { color:var(--green, #16A34A); }
    .gh-doc-msg.mal { color:var(--red, #DC2626); }
</style>
<script>
(function () {
    // La navegación sin recargar vuelve a ejecutar este script: el listener se registra una sola vez
    if (window.ghBuscarDocumento) return;
    const URL_CONSULTA = @js(route('consultas.documento'));

    const csrf = () => (window.gh && window.gh.csrf) || document.querySelector('meta[name="csrf-token"]')?.content || '';

    /** Consulta un RUC o DNI. Siempre resuelve: { ok, data, message }. */
    window.ghBuscarDocumento = async function (tipo, numero) {
        numero = String(numero || '').replace(/\D/g, '');
        if (tipo !== 'ruc' && tipo !== 'dni') tipo = numero.length === 11 ? 'ruc' : 'dni';
        try {
            const res = await fetch(URL_CONSULTA, {
                method: 'POST', credentials: 'same-origin',
                headers: { 'Accept': 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf(), 'X-Requested-With': 'XMLHttpRequest' },
                body: JSON.stringify({ tipo, numero }),
            });
            const j = await res.json().catch(() => ({}));
            if (res.ok && j.ok) return { ok: true, data: j.data, message: '' };
            if (res.status === 429) return { ok: false, data: null, message: 'Hiciste muchas consultas seguidas. Espera un minuto.' };
            return { ok: false, data: null, message: j.message || 'No se encontró el documento o el servicio no respondió.' };
        } catch (e) {
            return { ok: false, data: null, message: 'Sin conexión con el servidor.' };
        }
    };

    const buscarEl = (btn, sel) => {
        if (!sel) return null;
        return btn.closest('form')?.querySelector(sel) || document.querySelector(sel);
    };
    // Cambia el valor y avisa a Alpine (x-model) y a los validadores
    const llenar = (el, valor) => {
        if (!el || valor == null || valor === '') return;
        el.value = valor;
        el.dispatchEvent(new Event('input', { bubbles: true }));
        el.dispatchEvent(new Event('change', { bubbles: true }));
    };
    const mensaje = (btn, texto, clase) => {
        const fila = btn.closest('.gh-doc-fila') || btn;
        let m = fila.nextElementSibling;
        if (!m || !m.classList.contains('gh-doc-msg')) {
            m = document.createElement('div');
            m.className = 'gh-doc-msg';
            m.setAttribute('aria-live', 'polite');
            fila.after(m);
        }
        m.className = 'gh-doc-msg ' + (clase || '');
        m.textContent = texto;
    };
    const tipoDe = (btn, numero) => {
        let t = (btn.dataset.tipo || '').toLowerCase();
        if (!t && btn.dataset.tipoFrom) {
            const v = String(buscarEl(btn, btn.dataset.tipoFrom)?.value || '').toLowerCase();
            t = v === '01' ? 'ruc' : (v === '03' ? 'dni' : v);
        }
        return t === 'ruc' || t === 'dni' ? t : (numero.length === 11 ? 'ruc' : 'dni');
    };

    document.addEventListener('click', async (e) => {
        const btn = e.target instanceof Element ? e.target.closest('[data-buscar-doc]') : null;
        if (!btn || btn.disabled) return;
        e.preventDefault();
        const numero = String(buscarEl(btn, btn.dataset.numeroFrom)?.value || '').replace(/\D/g, '');
        if (!numero) { mensaje(btn, 'Escribe primero el número del documento.', 'mal'); return; }
        btn.disabled = true;
        btn.setAttribute('aria-busy', 'true');
        mensaje(btn, 'Buscando...', '');
        const r = await window.ghBuscarDocumento(tipoDe(btn, numero), numero);
        btn.disabled = false;
        btn.removeAttribute('aria-busy');
        if (!r.ok) { mensaje(btn, r.message, 'mal'); return; }
        llenar(buscarEl(btn, btn.dataset.fillNombre), r.data.razon_social || r.data.nombre);
        llenar(buscarEl(btn, btn.dataset.fillDireccion), r.data.direccion);
        const extra = [r.data.estado, r.data.condicion].filter(Boolean).join(' · ');
        mensaje(btn, 'Datos completados' + (extra ? ' (' + extra + ')' : '') + '. Revísalos antes de guardar.', 'ok');
    });
})();
</script>
@endonce
