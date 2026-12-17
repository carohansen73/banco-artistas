
@if ($artistas->isEmpty())
    <p class="text-sm text-gray-600 dark:text-gray-400">
        No se encontraron artistas.
    </p>
@else

    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
            <thead>
                <tr>
                    <th scope="col" class="py-3 pe-4 text-left text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">
                        Proyecto artístico
                    </th>
                    <th scope="col" class="py-3 pe-4 text-left text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">
                        Usuario
                    </th>
                    <th scope="col" class="py-3 px-4 text-left text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">
                        Disciplina
                    </th>
                    <th scope="col" class="py-3 px-4 text-left text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">
                        Estado
                    </th>
                    <th scope="col" class="py-3 text-center text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">
                        Visible
                    </th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                @foreach ($artistas as $artista)

                    @php
                        $estadoClases = [
                            'pendiente' => 'bg-orange-100 text-orange-800 dark:bg-orange-900/30 dark:text-orange-300',
                            'aprobado'  => 'bg-green-100 text-green-800 dark:bg-green-900/30 dark:text-green-300',
                            'rechazado' => 'bg-red-100 text-red-800 dark:bg-red-900/30 dark:text-red-300',
                        ];
                        $colores = [
                            'artes-plasticas' => 'bg-emerald-700 text-white',
                            'artesanias'      => 'bg-yellow-700 text-white',
                            'audiovisual'     => 'bg-violet-700 text-white',
                            'danza'           => 'bg-pink-700 text-white',
                            'diseno'          => 'bg-lime-700 text-white',
                            'literatura'      => 'bg-orange-700 text-white',
                            'musica'          => 'bg-red-700 text-white',
                            'productorgestor' => 'bg-zinc-700 text-white',
                            'teatro'          => 'bg-indigo-700 text-white',
                        ];

                        $colorDisciplina = $colores[$artista->disciplina->slug ?? ''] ?? 'bg-gray-700 text-gray-100';
                    @endphp

                    <tr data-toggle-row="{{ $artista->id }}">
                        <td class="py-4 pe-4 align-middle text-sm ">
                            <a class="text-gray-900 dark:text-gray-100 hover:text-indigo-600 dark:hover:text-indigo-400 hover:underline transition-colors duration-150"
                                href="{{ route('admin.artistas.show', $artista) }}">
                                {{ $artista->nombre_artistico }}
                            </a>
                        </td>
                        <td class="py-4 pe-4 align-middle">
                            <div class="text-sm font-medium text-gray-900 dark:text-gray-100">
                                {{ trim($artista->user->name.' '.$artista->user->lastname) ?: '—' }}
                            </div>
                            <div class="text-sm text-gray-500 dark:text-gray-400">
                                {{ $artista->user->email }}
                            </div>
                        </td>
                        <td class="py-3 px-4 align-middle">
                            <span class="inline-flex items-center text-xs px-2 py-0.5 rounded
                                        {{ $colorDisciplina }}">
                                {{ $artista->disciplina->nombre ?? '—' }}
                            </span>
                        </td>
                        <td class="py-4 px-4 align-middle">
                            <span class="inline-flex items-center text-xs px-2 py-0.5 rounded {{ $estadoClases[$artista->estado] ?? '' }}">
                                {{ ucfirst($artista->estado) }}
                            </span>
                            @if ($artista->estado === 'aprobado' && ! $artista->acepta_difusion)
                                <div class="text-xs text-gray-500 dark:text-gray-400 mt-1">Sin difusión</div>
                            @endif
                        </td>
                        <td class="py-4 align-middle">
                            <div class="flex flex-col items-center gap-1">
                                <label class="relative inline-flex cursor-pointer items-center">
                                    <input
                                        type="checkbox"
                                        class="peer sr-only"
                                        data-visibility-toggle
                                        data-url="{{ route('admin.artistas.visibility', $artista) }}"
                                        @checked($artista->visible)
                                        @disabled($artista->estado !== 'aprobado')
                                        aria-label="Visible al público: {{ $artista->nombre_artistico }}"
                                    >
                                    <span class="relative h-6 w-11 rounded-full bg-gray-200 after:absolute after:start-[2px] after:top-[2px] after:h-5 after:w-5 after:rounded-full after:border after:border-gray-300 after:bg-white after:transition-all after:content-[''] peer-checked:bg-indigo-600 peer-checked:after:translate-x-full peer-checked:after:border-white peer-focus:outline-none peer-focus:ring-4 peer-focus:ring-indigo-300 dark:border-gray-600 dark:bg-gray-700 dark:peer-focus:ring-indigo-800 dark:peer-checked:bg-indigo-500 rtl:peer-checked:after:-translate-x-full"></span>
                                </label>
                                <span
                                    class="text-xs text-gray-500 dark:text-gray-400"
                                    data-visibility-label
                                >
                                    {{ $artista->visible ? 'Visible' : 'Oculto' }}
                                </span>
                            </div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endif
