@extends('emails.layouts.base')

@section('email_title', 'Tu inscripción necesita cambios — Catálogo Cultural')

@section('content')
    <h1 class="email-subject" style="margin-top: 12px;">Tu inscripción necesita cambios</h1>

    <p>Hola, <strong>{{ $artista->nombre_artistico }}</strong>.</p>

    <p>Revisamos tu inscripción en el <strong>Banco de Artistas de Tres Arroyos</strong> y por el momento no pudimos aprobarla.</p>

    <div class="info-card">
        <div class="info-row">
            <span class="info-label">Motivo</span>
            <span class="info-value">{{ $artista->motivo_rechazo }}</span>
        </div>
    </div>

    <p>Podés corregir tu perfil y volver a enviarlo: al guardar los cambios, tu inscripción vuelve a quedar en revisión.</p>

    <div class="btn-wrapper">
        <a href="{{ route('artista.edit', $artista->slug) }}" class="btn-primary">
            Editar mi perfil
        </a>
    </div>

    <hr class="divider">

    <p class="muted">Si tenés consultas, podés contactarnos respondiendo este correo.</p>
@endsection

@section('footer')
    <p>Correo enviado a {{ $artista->user->email }} en relación a tu registro como artista.</p>
@endsection
