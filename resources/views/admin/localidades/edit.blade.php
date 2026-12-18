<x-admin-layout>
    <x-slot name="header">
        <div class="flex items-center gap-3 min-w-0">
            <a href="{{ route('admin.localidades.index') }}"
               class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-300 shrink-0">
                ← Localidades
            </a>
            <span class="text-gray-300 dark:text-gray-600">/</span>
            <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight truncate">
                Editar localidad
            </h2>
        </div>
    </x-slot>

    <div class="max-w-2xl mx-auto py-8 px-4 sm:px-6 space-y-6">

        @if (session('error'))
            <div class="rounded-md bg-red-50 p-4 text-sm text-red-800 dark:bg-red-900/30 dark:text-red-300">
                {{ session('error') }}
            </div>
        @endif

        {{-- Datos --}}
        <div class="bg-white dark:bg-gray-800 shadow-sm rounded-lg p-6">
            <h3 class="text-sm font-semibold text-gray-700 dark:text-gray-200 mb-4">Datos</h3>

            <form method="POST" action="{{ route('admin.localidades.update', $localidad) }}">
                @csrf
                @method('PUT')

                <div class="mb-4">
                    <label class="block text-sm font-semibold text-gray-700 dark:text-gray-200 mb-2">Nombre</label>
                    <input type="text" name="nombre" value="{{ old('nombre', $localidad->nombre) }}" required maxlength="255"
                           class="w-full rounded-md border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-700 px-3 py-2 text-sm text-gray-900 dark:text-gray-100">
                    @error('nombre') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>

                <label class="flex items-center gap-2 mb-3 text-sm text-gray-700 dark:text-gray-200">
                    <input type="checkbox" name="es_local" value="1" @checked(old('es_local', $localidad->es_local))>
                    Pertenece al partido de Tres Arroyos
                </label>

                <label class="flex items-center gap-2 mb-6 text-sm text-gray-700 dark:text-gray-200">
                    <input type="checkbox" name="activa" value="1" @checked(old('activa', $localidad->activa))>
                    Mostrar en el formulario de inscripción
                </label>

                <button type="submit"
                        class="inline-flex items-center rounded-md bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-700 transition">
                    Guardar
                </button>
            </form>
        </div>

        {{-- Unir --}}
        <div class="bg-white dark:bg-gray-800 shadow-sm rounded-lg p-6">
            <h3 class="text-sm font-semibold text-gray-700 dark:text-gray-200 mb-1">Unir con otra localidad</h3>
            <p class="text-xs text-gray-500 dark:text-gray-400 mb-4">
                Los {{ $localidad->artistas_count }} perfil(es) de esta localidad pasan a la que elijas y esta se elimina.
                Sirve para corregir errores de escritura.
            </p>

            <form method="POST" action="{{ route('admin.localidades.merge', $localidad) }}"
                  onsubmit="return confirm('¿Unir «{{ addslashes($localidad->nombre) }}» con la localidad elegida? Esta localidad se eliminará.')"
                  class="flex items-center gap-2">
                @csrf
                <select name="destino_id" required
                        class="flex-1 rounded-md border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-700 px-3 py-2 text-sm text-gray-900 dark:text-gray-100">
                    <option value="">— Elegir localidad —</option>
                    @foreach ($otras as $otra)
                        <option value="{{ $otra->id }}">{{ $otra->nombre }}</option>
                    @endforeach
                </select>
                <button type="submit"
                        class="inline-flex items-center rounded-md bg-gray-100 dark:bg-gray-700 px-4 py-2 text-sm font-medium text-gray-700 dark:text-gray-300 hover:bg-gray-200 dark:hover:bg-gray-600 transition">
                    Unir
                </button>
            </form>
            @error('destino_id') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
        </div>

        {{-- Eliminar --}}
        <div class="bg-white dark:bg-gray-800 shadow-sm rounded-lg p-6">
            <h3 class="text-sm font-semibold text-gray-700 dark:text-gray-200 mb-1">Eliminar</h3>
            @if ($localidad->artistas_count === 0)
                <form method="POST" action="{{ route('admin.localidades.destroy', $localidad) }}"
                      onsubmit="return confirm('¿Eliminar «{{ addslashes($localidad->nombre) }}»?')">
                    @csrf
                    @method('DELETE')
                    <button type="submit"
                            class="inline-flex items-center gap-1.5 rounded-md px-3 py-1.5 text-xs font-medium text-red-600 dark:text-red-400 bg-red-50 dark:bg-red-900/20 hover:bg-red-100 dark:hover:bg-red-900/40 transition">
                        <i class="fa-solid fa-trash"></i>
                        Eliminar localidad
                    </button>
                </form>
            @else
                <p class="text-xs text-gray-500 dark:text-gray-400">
                    No se puede eliminar porque tiene perfiles asignados. Unila con otra localidad.
                </p>
            @endif
        </div>
    </div>
</x-admin-layout>
