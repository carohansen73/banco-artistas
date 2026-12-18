<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Artista;
use App\Models\Localidad;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class LocalidadController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));
        $tipo   = $request->query('tipo');

        $localidades = Localidad::query()
            ->withCount('artistas')
            ->when($search !== '', fn ($q) => $q->where('nombre', 'like', "%{$search}%"))
            ->when($tipo === 'locales', fn ($q) => $q->where('es_local', true))
            ->when($tipo === 'otras', fn ($q) => $q->where('es_local', false))
            ->orderBy('nombre')
            ->paginate(30)
            ->withQueryString();

        // Perfiles que todavía no tienen localidad asignada de la lista
        $sinLocalidad = Artista::whereNull('localidad_id')->orderBy('nombre_artistico')->get();
        $opciones = Localidad::orderBy('nombre')->get();

        return view('admin.localidades.index', compact('localidades', 'search', 'tipo', 'sinLocalidad', 'opciones'));
    }

    public function edit(Localidad $localidad): View
    {
        $localidad->loadCount('artistas');
        $otras = Localidad::where('id', '!=', $localidad->id)->orderBy('nombre')->get();

        return view('admin.localidades.edit', compact('localidad', 'otras'));
    }

    public function update(Request $request, Localidad $localidad): RedirectResponse
    {
        $data = $request->validate([
            'nombre' => ['required', 'string', 'max:255', Rule::unique('localidades', 'nombre')->ignore($localidad->id)],
        ]);

        DB::transaction(function () use ($request, $localidad, $data) {
            $localidad->update([
                'nombre'   => trim($data['nombre']),
                'es_local' => $request->boolean('es_local'),
                'activa'   => $request->boolean('activa'),
            ]);

            // El texto de los perfiles se mantiene igual al nombre de la localidad
            Artista::where('localidad_id', $localidad->id)->update(['localidad' => $localidad->nombre]);
        });

        return redirect()->route('admin.localidades.index')->with('success', 'Localidad actualizada.');
    }

    /**
     * Une esta localidad con otra: los perfiles pasan a la elegida
     * y esta localidad se elimina.
     */
    public function merge(Request $request, Localidad $localidad): RedirectResponse
    {
        $data = $request->validate([
            'destino_id' => ['required', 'exists:localidades,id', Rule::notIn([$localidad->id])],
        ]);

        $destino = Localidad::findOrFail($data['destino_id']);

        DB::transaction(function () use ($localidad, $destino) {
            Artista::where('localidad_id', $localidad->id)
                ->update(['localidad_id' => $destino->id, 'localidad' => $destino->nombre]);
            $localidad->delete();
        });

        return redirect()->route('admin.localidades.index')
            ->with('success', "Localidad unida a «{$destino->nombre}».");
    }

    public function destroy(Localidad $localidad): RedirectResponse
    {
        if ($localidad->artistas()->exists()) {
            return back()->with('error', 'No se puede eliminar: tiene perfiles asignados. Unila con otra localidad.');
        }

        $localidad->delete();

        return redirect()->route('admin.localidades.index')->with('success', 'Localidad eliminada.');
    }

    /** Asigna una localidad de la lista a un perfil que todavía no tiene. */
    public function asignar(Request $request, Artista $artista): RedirectResponse
    {
        $data = $request->validate([
            'localidad_id' => ['required', 'exists:localidades,id'],
        ]);

        $localidad = Localidad::findOrFail($data['localidad_id']);
        $artista->update(['localidad_id' => $localidad->id, 'localidad' => $localidad->nombre]);

        return back()->with('success', "«{$artista->nombre_artistico}» asignado a {$localidad->nombre}.");
    }
}
