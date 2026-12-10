{{-- Pestaña Portal público: accesos a la landing, registro de negocios, páginas legales y Libro de Reclamaciones --}}
@php
    $po = $c['portal'];
    $abierto = \App\Support\Plataforma::registroAbierto();
    $correoPlataforma = (string) $c['plataforma']['correo'];
    $mailRegistro = in_array(config('mail.default'), ['log', 'array'], true);
    $accesos = [
        ['ico' => 'pen', 'tit' => 'Editor de la landing', 'txt' => 'Textos, secciones, preguntas, testimonios y popup.', 'url' => route('superadmin.landing')],
        ['ico' => 'search', 'tit' => 'SEO y analítica', 'txt' => 'Título para Google y Google Tag Manager.', 'url' => route('superadmin.landing', ['tab' => 'seo'])],
        ['ico' => 'clipboard', 'tit' => 'Blog', 'txt' => 'Artículos que se publican en la landing.', 'url' => route('superadmin.landing', ['tab' => 'blog'])],
        ['ico' => 'users', 'tit' => 'Leads', 'txt' => 'Personas que dejaron sus datos en la landing.', 'url' => route('superadmin.leads')],
        ['ico' => 'globe', 'tit' => 'Ver landing', 'txt' => 'Abre la página pública en otra pestaña.', 'url' => route('landing') . '?visitante=1', 'nueva' => true],
    ];
@endphp
<style>
    .cf-portal-acc { display:grid; grid-template-columns:repeat(5, minmax(0, 1fr)); gap:10px; margin-bottom:22px; }
    .cf-portal-acc a { display:flex; flex-direction:column; gap:4px; padding:14px; border:1px solid var(--border); border-radius:12px; background:#fff; text-decoration:none; transition:border-color .15s, box-shadow .15s; }
    .cf-portal-acc a:hover { border-color:var(--accent); box-shadow:0 6px 16px rgba(26,35,50,.06); }
    .cf-portal-acc strong { display:flex; align-items:center; gap:8px; font-size:14px; color:var(--fg); }
    .cf-portal-acc span { font-size:12px; color:var(--fg3); }
    .cf-portal-sw { display:flex; align-items:center; gap:10px; font-size:14px; font-weight:600; color:var(--fg); cursor:pointer; margin:4px 0 10px; }
    .cf-portal-sw input { width:18px; height:18px; accent-color:var(--accent); }
    .cf-portal-cifras { display:flex; gap:10px; flex-wrap:wrap; align-items:center; margin-top:12px; }
    .cf-portal-cifra { border:1px solid var(--border); border-radius:12px; padding:10px 14px; min-width:130px; background:#fff; }
    .cf-portal-cifra b { display:block; font-size:20px; color:var(--fg); }
    .cf-portal-cifra small { font-size:12px; color:var(--fg3); }
    .cf-portal-cifra.mal b { color:var(--red); }
    .cf-portal-amb { border-color:#FDE68A; background:#FFFBEB; color:#92400E; margin-top:12px; }
    @media (max-width:1100px) { .cf-portal-acc { grid-template-columns:repeat(2, minmax(0, 1fr)); } }
    @media (max-width:640px) { .cf-portal-acc { grid-template-columns:1fr; } }
</style>

<div class="cf-body">
    <div class="sec-ttl">Accesos del portal</div>
    <div class="cf-portal-acc">
        @foreach ($accesos as $a)
            <a href="{{ $a['url'] }}" @if (! empty($a['nueva'])) target="_blank" rel="noopener" @endif>
                <strong><x-icon :name="$a['ico']" size="16" /> {{ $a['tit'] }}</strong>
                <span>{{ $a['txt'] }}</span>
            </a>
        @endforeach
    </div>

    <form method="POST" action="{{ route('superadmin.configuracion.portal') }}" x-data="{ abierto: @js((bool) old('registro_abierto', $abierto)) }">
        @csrf
        <div class="sec-ttl">Registro de nuevos negocios</div>
        <input type="hidden" name="registro_abierto" value="0">
        <label class="cf-portal-sw"><input type="checkbox" name="registro_abierto" value="1" x-model="abierto" @checked(old('registro_abierto', $abierto))> Permitir que nuevos negocios creen su cuenta</label>
        <div class="cf-ayuda" style="margin-top:0;">Si lo apagas, <a href="{{ route('registro') }}" target="_blank" rel="noopener">{{ url('/registro') }}</a> muestra un aviso, los botones de la landing llevan al formulario de contacto y no se crean cuentas nuevas (tampoco con Google). Quienes ya tienen cuenta siguen entrando.</div>
        <div x-show="! abierto" x-cloak style="margin-top:12px;">
            <label class="lbl" for="registro_mensaje">Mensaje para los visitantes</label>
            <textarea class="inp" id="registro_mensaje" name="registro_mensaje" rows="2" maxlength="300" placeholder="{{ \App\Http\Controllers\RegistroController::MENSAJE_CERRADO }}">{{ old('registro_mensaje', $po['registro_mensaje']) }}</textarea>
            <div class="cf-ayuda">Déjalo vacío para usar el texto de ejemplo.</div>
        </div>

        <div class="sec-ttl cf-sec">Páginas legales</div>
        <div class="cf-grid">
            <div class="full">
                <label class="lbl" for="privacidad">Política de privacidad (Ley 29733)</label>
                <textarea class="inp" id="privacidad" name="privacidad" rows="7" maxlength="20000" placeholder="Texto de la política de protección de datos personales">{{ old('privacidad', $c['plataforma']['privacidad']) }}</textarea>
                <div class="cf-ayuda">Se publica en <a href="{{ route('privacidad') }}" target="_blank" rel="noopener">{{ url('/privacidad') }}</a>. Déjalo vacío para usar el enlace externo configurado en el editor de la landing.</div>
            </div>
            <div class="full" style="margin-top:12px;">
                <label class="lbl" for="terminos">Términos y condiciones</label>
                <textarea class="inp" id="terminos" name="terminos" rows="7" maxlength="20000" placeholder="Condiciones de uso del servicio">{{ old('terminos', $po['terminos']) }}</textarea>
                <div class="cf-ayuda">Se publica en <a href="{{ route('terminos') }}" target="_blank" rel="noopener">{{ url('/terminos') }}</a>. Déjalo vacío para usar el enlace externo configurado en el editor de la landing.</div>
            </div>
        </div>

        <div class="sec-ttl cf-sec">Libro de Reclamaciones</div>
        <div class="cf-grid">
            <div>
                <label class="lbl" for="reclamos_correo">Correo que recibe los avisos</label>
                <input class="inp" type="email" id="reclamos_correo" name="reclamos_correo" maxlength="150" value="{{ old('reclamos_correo', $po['reclamos_correo']) }}" placeholder="{{ $correoPlataforma ?: 'reclamos@tunegocio.pe' }}">
                <div class="cf-ayuda">Cada reclamo nuevo llega a este correo. Si lo dejas vacío, se usa el correo de contacto de la pestaña Negocio{{ $correoPlataforma ? ' (' . $correoPlataforma . ')' : '' }}.</div>
            </div>
        </div>
        <div class="cf-portal-cifras">
            <div class="cf-portal-cifra"><b>{{ $portal['pendientes'] ?? 0 }}</b><small>Sin responder</small></div>
            <div class="cf-portal-cifra {{ ($portal['vencidos'] ?? 0) > 0 ? 'mal' : '' }}"><b>{{ $portal['vencidos'] ?? 0 }}</b><small>Fuera de plazo (30 días)</small></div>
            <a class="btn btn-g" href="{{ route('superadmin.reclamaciones') }}"><x-icon name="inbox" size="15" /> Ver reclamaciones</a>
        </div>
        @if ($mailRegistro)
            <div class="nota cf-portal-amb">
                <x-icon name="alert" size="16" />
                <div>El envío de correos está en modo registro: los avisos se guardan en storage/logs y no llegan a nadie hasta configurar un servidor de correo (MAIL_MAILER) en el .env.</div>
            </div>
        @endif

        <div class="cf-pie"><button class="btn btn-p" type="submit">Guardar cambios</button></div>
    </form>
</div>
