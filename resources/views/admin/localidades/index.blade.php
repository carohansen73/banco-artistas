<x-admin-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight truncate">
            Localidades
        </h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">

            @if (session('success'))
                <div class="rounded-md bg-green-50 p-4 text-sm text-green-800 dark:bg-green-900/30 dark:text-green-300">
                    {{ session('success') }}
                </div>
            @endif
            @if (session('error'))
                <div class="rounded-md bg-red-50 p-4 text-sm text-red-800 dark:bg-red-900/30 dark:text-red-300">
                    {{ session('error') }}
                </div>
            @endif

            {{-- Perfiles sin localidad asignada --}}
            @if ($sinLocalidad->isNotEmpty())
                <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6">
                        <h3 class="text-lg font-semibold text-gray-900 dark:text-gray-100">
                            Perfiles sin localidad asignada
                        </h3>
                        <p class="text-sm text-gray-500 dark:text-gray-400 mb-4">
                            Elegí la localidad de la lista que corresponde a cada perfil.
                        </p>

                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                                <thead>
                                    <tr>
                                        <th class="py-3 pe-4 text-left text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">Perfil</th>
                                        <th class="py-3 px-4 text-left text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">Escribió</th>
                                        <th class="py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">Asignar</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                                    @foreach ($sinLocalidad as $a)
                                        <tr>
                                            <td class="py-3 pe-4 text-sm">
                                                <a class="text-gray-900 dark:text-gray-100 hover:underline"
                                                   href="{{ route('admin.artistas.show', $a) }}">{{ $a->nombre_artistico }}</a>
                                            </td>
                                            <td class="py-3 px-4 text-sm text-gray-600 dark:text-gray-400">{{ $a->localidad }}</td>
                                            <td class="py-3">
                                                <form method="POST" action="{{ route('admin.localidades.asignar', $a) }}" class="flex items-center gap-2">
                                                    @csrf
                                                    @method('PATCH')
                                                    <select name="localidad_id" required
                                                            class="rounded-md border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-700 px-3 py-1.5 text-sm text-gray-900 dark:text-gray-100">
                                                        <option value="">— Elegir —</option>
                                                        @foreach ($opciones as $op)
                                                            <option value="{{ $op->id }}">{{ $op->nombre }}</option>
                                                        @endforeach
                                                    </select>
                                                    <button type="submit"
                                                            class="inline-flex items-center rounded-md bg-indigo-600 px-3 py-1.5 text-xs font-medium text-white hover:bg-indigo-700 transition">
                                                        Asignar
                                                    </button>
                                                </form>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            @endif

            {{-- Listado --}}
            <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6">
                    <div class="mb-6 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                        <div>
                            <h3 class="text-lg font-semibold text-gray-900 dark:text-gray-100">Listado</h3>
                            <p class="text-sm text-gray-500 dark:text-gray-400">{{ $localidades->total() }} localidad(es)</p>
                        </div>

                        <form method="GET" action="{{ route('admin.localidades.index') }}" class="flex flex-wrap items-center gap-2">
                            <input type="text" name="search" value="{{ $search }}" placeholder="Buscar localidad..."
                                   class="rounded-md border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-700 px-3 py-1.5 text-sm text-gray-900 dark:text-gray-100">
                            <select name="tipo"
                                    class="rounded-md border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-700 px-3 py-1.5 text-sm text-gray-900 dark:text-gray-100">
                                <option value="">Todas</option>
                                <option value="locales" @selected($tipo === 'locales')>Del partido</option>
                                <option value="otras" @selected($tipo === 'otras')>Otras</option>
                            </select>
                            <button type="submit"
                                    class="inline-flex items-center rounded-md bg-gray-100 dark:bg-gray-700 px-3 py-1.5 text-sm text-gray-700 dark:text-gray-300 hover:bg-gray-200 dark:hover:bg-gray-600 transition">
                                Filtrar
                            </button>
                            @if ($search !== '' || $tipo)
                                <a href="{{ route('admin.localidades.index') }}"
                                   class="inline-flex items-center rounded-md border border-gray-300 dark:border-gray-600 px-3 py-1.5 text-sm text-gray-500 dark:text-gray-400 hover:bg-gray-50 dark:hover:bg-gray-700 transition">
                                    Limpiar
                                </a>
                            @endif
                        </form>
                    </div>

                    @if ($localidades->isEmpty())
                        <p class="text-sm text-gray-600 dark:text-gray-400">No se encontraron localidades.</p>
                    @else
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                                <thead>
                                    <tr>
                                        <th class="py-3 pe-4 text-left text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">Localidad</th>
                                        <th class="py-3 px-4 text-left text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">Tipo</th>
                                        <th class="py-3 px-4 text-center text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">Perfiles</th>
                                        <th class="py-3 text-center text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">Edición</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                                    @foreach ($localidades as $localidad)
                                        <tr>
                                            <td class="py-4 pe-4 text-sm font-medium text-gray-900 dark:text-gray-100">
                                                {{ $localidad->nombre }}
                                                @unless ($localidad->activa)
                                                    <span class="ms-2 text-xs text-gray-400 dark:text-gray-500 italic">oculta en el formulario</span>
                                                @endunless
                                            </td>
                                            <td class="py-4 px-4 text-sm text-gray-600 dark:text-gray-400">
                                                {{ $localidad->es_local ? 'Del partido' : 'Otra' }}
                                            </td>
                                            <td class="py-4 px-4 text-center text-sm text-gray-600 dark:text-gray-400">
                                                {{ $localidad->artistas_count }}
                                            </td>
                                            <td class="py-4 text-center">
                                                <a href="{{ route('admin.localidades.edit', $localidad) }}"
                                                   class="inline-flex items-center gap-1.5 rounded-md px-3 py-1.5 text-xs font-medium text-gray-700 dark:text-gray-300 bg-gray-100 dark:bg-gray-700 hover:bg-gray-200 dark:hover:bg-gray-600 transition">
                                                    <i class="fa-solid fa-pen-to-square"></i>
                                                    Editar
                                                </a>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                        <div class="mt-6">
                            {{ $localidades->links() }}
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</x-admin-layout>
