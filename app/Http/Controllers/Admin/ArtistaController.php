<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Mail\ArtistaAprobado;
use App\Mail\ArtistaRechazado;
use App\Models\Artista;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\View\View;
use Illuminate\Support\Facades\Storage;

class ArtistaController extends Controller
{

    /**
     * Listado de artistas con filtros de busqueda y paginación
     *
     * @param Request $request
     * @return void
     */
    public function index(Request $request)
    {
        $search = $request->string('search');
        $estado = $request->string('estado')->toString();

        $artistas = Artista::query()
            ->with(['user', 'disciplina'])
            ->when(in_array($estado, [Artista::ESTADO_PENDIENTE, Artista::ESTADO_APROBADO, Artista::ESTADO_RECHAZADO], true),
                fn ($query) => $query->where('estado', $estado))
            ->when($search, function ($query) use ($search) {
              $query->where(function ($query) use ($search) {

                $query->where('nombre_artistico', 'like', "%{$search}%")
                    ->orWhereHas('user', function ($q) use ($search) {
                        $q->where('name', 'like', "%{$search}%")
                        ->orWhere('lastname', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                    })
                    ->orWhereHas('disciplina', function ($q) use ($search) {
                        $q->where('nombre', 'like', "%{$search}%");
                    });
              });
            })
            ->paginate(20)
            ->withQueryString();

        if ($request->expectsJson()) {
        return response()->json([
                'table' => view('admin.artistas.index-table', compact('artistas'))->render(),
                'pagination' => $artistas->links()->render(),
                'total' => $artistas->total(),
            ]);
        }

        return view(
            'admin.artistas.index',
            compact('artistas', 'search')
        );
    }


    /**
     * Activa/desactiva la visibilidad pública de un perfil aprobado.
     * Permite mantener artistas aprobados pero solo para uso interno.
     */
    public function updateVisibility(Request $request, Artista $artista): JsonResponse
    {
        $validated = $request->validate([
            'visible' => ['required', 'boolean'],
        ]);

        if ($artista->estado !== Artista::ESTADO_APROBADO) {
            return response()->json([
                'visible' => (bool) $artista->visible,
                'message' => 'Solo se puede cambiar la visibilidad de perfiles aprobados.',
            ], 422);
        }

        $artista->update(['visible' => $validated['visible']]);

        if (! $artista->visible) {
            $mensaje = 'El perfil ya no es visible al público.';
        } elseif (! $artista->acepta_difusion) {
            $mensaje = 'Marcado como visible, pero no se mostrará en el sitio: el artista no aceptó la difusión.';
        } else {
            $mensaje = 'El perfil ahora es visible al público.';
        }

        return response()->json([
            'visible' => $artista->visible,
            'message' => $mensaje,
        ]);
    }

    /**
     * Aprueba la inscripción: queda visible (si el artista acepta difusión
     * se publica en el sitio) y se notifica por mail al artista.
     */
    public function aprobar(Artista $artista): RedirectResponse
    {
        $artista->update([
            'estado'         => Artista::ESTADO_APROBADO,
            'visible'        => true,
            'motivo_rechazo' => null,
        ]);

        // El perfil ya quedó actualizado: un fallo de mail (SMTP caído,
        // timeout, etc.) no debe hacer creer al admin que no se aprobó.
        $mailFallo = false;
        $artista->load(['generos', 'disciplina', 'redes', 'user']);
        try {
            Mail::to($artista->user->email)->send(new ArtistaAprobado($artista));
        } catch (\Throwable $e) {
            $mailFallo = true;
            Log::error('No se pudo enviar el mail de aprobación al artista.', [
                'artista_id' => $artista->id,
                'error'      => $e->getMessage(),
            ]);
        }

        $mensaje = 'Perfil aprobado.';
        if (! $artista->acepta_difusion) {
            $mensaje .= ' No se publicará en el sitio hasta que el artista acepte la difusión.';
        }
        if ($mailFallo) {
            $mensaje .= ' No pudimos enviarle el mail de aviso al artista, avisale por otro medio.';
        }

        return back()->with('success', $mensaje);
    }

    /**
     * Rechaza la inscripción con un motivo obligatorio. El artista puede
     * corregir su perfil y reenviarlo (vuelve a pendiente al editarlo).
     */
    public function rechazar(Request $request, Artista $artista): RedirectResponse
    {
        $validated = $request->validate([
            'motivo_rechazo' => ['required', 'string', 'max:1000'],
        ]);

        $artista->update([
            'estado'         => Artista::ESTADO_RECHAZADO,
            'visible'        => false,
            'motivo_rechazo' => $validated['motivo_rechazo'],
        ]);

        $mailFallo = false;
        $artista->load('user');
        try {
            Mail::to($artista->user->email)->send(new ArtistaRechazado($artista));
        } catch (\Throwable $e) {
            $mailFallo = true;
            Log::error('No se pudo enviar el mail de rechazo al artista.', [
                'artista_id' => $artista->id,
                'error'      => $e->getMessage(),
            ]);
        }

        $mensaje = 'Perfil rechazado.';
        if ($mailFallo) {
            $mensaje .= ' No pudimos enviarle el mail de aviso al artista, avisale por otro medio.';
        }

        return back()->with('success', $mensaje);
    }


    public function show(Artista $artista)
    {
        $artista->load(['user', 'disciplina', 'generos', 'redes', 'media']);

        $fotos      = $artista->media->where('tipo', 'foto');
        $videos     = $artista->media->where('tipo', 'video_link');
        $audios     = $artista->media->where('tipo', 'audio_link');


        return view('admin.artistas.show', compact('artista', 'fotos', 'videos', 'audios'));
    }


    /**
     * DELETE /admin/artistas/{artista}/media/{tipo}/{id}
     *
     * Elimina un elemento de media (foto, video, track) de un artista.
     * Las fotos se borran también del storage local.
     *
     * @param  \App\Models\Artista  $artista
     * @param  string               $tipo     foto | video | track
     * @param  int                  $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function destroyMedia(Artista $artista, string $tipo, int $id): JsonResponse
    {
        // Valida tipo permitido
        if (! in_array($tipo, ['foto', 'video_link', 'audio_link'])) {
            return response()->json(['success' => false, 'message' => 'Tipo no válido.'], 422);
        }

        // Buscar el registro asegurando que pertenece a este artista
        $media = $artista->media()
            ->where('tipo', $tipo)
            ->findOrFail($id);

        // Si es foto, borrar el archivo físico
        if ($tipo === 'foto' && $media->url) {
            Storage::disk('public')->delete($media->url);
        }

        $media->delete();

        return response()->json(['success' => true]);
    }
}
