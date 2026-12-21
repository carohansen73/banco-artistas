<?php

namespace App\Http\Requests\Concerns;

use App\Models\Localidad;

trait ResuelveLocalidad
{
    /**
     * El formulario envía `localidad_id` (id de la lista u "otra") y, si es
     * "otra", el texto en `localidad`. Se deja siempre `localidad` (texto que
     * se muestra en el sitio) y `localidad_id` (null si es "otra" sin coincidencia).
     */
    /**
     * Datos validados, con la localidad resuelta. Si eligió "Otra" y la ciudad
     * no está en la lista, se crea en `localidades` y se usa su id.
     * Se llama después de validar, para no crear filas por formularios inválidos.
     */
    public function validatedConLocalidad(): array
    {
        $data = $this->validated();

        if (empty($data['localidad_id']) && ! empty($data['localidad'])) {
            $localidad = Localidad::create([
                'nombre'   => $data['localidad'],
                'es_local' => false,
                'activa'   => true,
            ]);
            $data['localidad_id'] = $localidad->id;
        }

        // El texto solo sirve para resolver la localidad; no se guarda en el perfil
        unset($data['localidad']);

        return $data;
    }

    protected function resolverLocalidad(): void
    {
        $seleccion = $this->input('localidad_id');
        $localidad = null;

        if (is_numeric($seleccion)) {
            $localidad = Localidad::activas()->find($seleccion);
        } elseif ($seleccion === 'otra') {
            // Si el texto coincide con una de la lista, se vincula igual
            $localidad = Localidad::buscarPorTexto($this->input('localidad'));
        }

        $this->merge([
            'localidad_id' => $localidad?->id,
            'localidad'    => $localidad?->nombre ?? trim((string) $this->input('localidad')),
        ]);
    }
}
