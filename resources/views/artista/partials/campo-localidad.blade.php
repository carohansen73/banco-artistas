{{-- Localidad: lista del partido + "Otra" (texto libre). Espera $localidades y opcional $artista --}}
@php
    $actual = old('localidad_id', isset($artista)
        ? ($artista->localidad_id ?: ($artista->localidad ? 'otra' : ''))
        : '');
    $textoOtra = old('localidad', isset($artista) && ! $artista->localidad_id ? $artista->localidad : '');
@endphp
<div class="form-group col-sm-6 p-2" data-localidad-campo>
    <label class="ps-1"><strong>Localidad</strong> <span class="text-red">*</span></label>
    <select name="localidad_id" class="form-control @error('localidad_id') is-invalid @enderror" required data-localidad-select>
        <option value="">— Seleccioná —</option>
        @foreach ($localidades as $loc)
            <option value="{{ $loc->id }}" {{ (string) $actual === (string) $loc->id ? 'selected' : '' }}>{{ $loc->nombre }}</option>
        @endforeach
        <option value="otra" {{ $actual === 'otra' ? 'selected' : '' }}>Otra</option>
    </select>
    @error('localidad_id') <small class="text-danger">{{ $message }}</small> @enderror

    <input type="text" name="localidad" maxlength="255"
        class="form-control mt-2 @error('localidad') is-invalid @enderror"
        placeholder="¿Cuál es tu localidad?" value="{{ $textoOtra }}" data-localidad-texto>
    @error('localidad') <small class="text-danger">{{ $message }}</small> @enderror
</div>

<script>
    (function () {
        var campo = document.currentScript.previousElementSibling;
        var select = campo.querySelector('[data-localidad-select]');
        var texto = campo.querySelector('[data-localidad-texto]');
        function actualizar() {
            var otra = select.value === 'otra';
            texto.style.display = otra ? '' : 'none';
            texto.disabled = !otra;
            texto.required = otra;
        }
        select.addEventListener('change', actualizar);
        actualizar();
    })();
</script>
