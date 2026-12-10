{{--
    Subir, cambiar o quitar una imagen de Configuración general.
    Parámetros: campo, titulo, url (actual o null), ayuda, maxKb, accept, vacio (texto sin imagen), clase (ancha | ico | '').
    Avisa con el evento "imagen-cambiada" ({ campo, url }) para que una vista previa se actualice.
--}}
@php $clase = $clase ?? ''; $vacio = $vacio ?? 'Sin imagen'; @endphp
<div class="cf-img" x-data="{ url: @js($url), quitar: false }">
    <input type="hidden" name="quitar_{{ $campo }}" :value="quitar ? 1 : 0">
    <div class="cf-img-prev {{ $clase }}">
        <template x-if="url && ! quitar"><img :src="url" alt="{{ $titulo }}"></template>
        <span x-show="! url || quitar">{!! $vacio !!}</span>
    </div>
    <div>
        <div class="cf-img-tit">{{ $titulo }}</div>
        <div class="cf-img-acc">
            <button class="btn btn-g btn-sm" type="button" @click="$refs.archivo.click()">{{ $url ? 'Cambiar' : 'Subir' }}</button>
            <button class="btn btn-g btn-sm" type="button" x-show="url && ! quitar" @click="quitar = true; $refs.archivo.value = ''; $dispatch('imagen-cambiada', { campo: @js($campo), url: null })">Quitar</button>
        </div>
        <div class="cf-ayuda">{{ $ayuda }}</div>
    </div>
    <input type="file" name="{{ $campo }}" x-ref="archivo" accept="{{ $accept }}" hidden
           @change="const f = $event.target.files[0]; if (! f) return; if (f.size > {{ $maxKb }} * 1024) { alert(@js('La imagen pesa más de ' . ($maxKb >= 1024 ? ($maxKb / 1024) . ' MB' : $maxKb . ' KB') . '.')); $event.target.value = ''; return; } url = URL.createObjectURL(f); quitar = false; $dispatch('imagen-cambiada', { campo: @js($campo), url })">
</div>
