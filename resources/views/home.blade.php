@extends('layouts.app')

@section('title', 'Pipoto')
@section('body-class', 'page-polka')

@section('content')
    <section class="home">
        <div class="welcome-card">
            <h1 class="welcome-title">Welcome!</h1>
            <p class="welcome-subtitle">ready to take a selca?</p>
        </div>

        <nav class="home-actions" aria-label="Menu utama">
            <a class="home-action" href="{{ route('camera') }}">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M9.2 4.5 7.7 6H5.5A2.5 2.5 0 0 0 3 8.5v8A2.5 2.5 0 0 0 5.5 19h13a2.5 2.5 0 0 0 2.5-2.5v-8A2.5 2.5 0 0 0 18.5 6h-2.2l-1.5-1.5a2 2 0 0 0-1.4-.6H10.6a2 2 0 0 0-1.4.6ZM12 17a4.25 4.25 0 1 1 0-8.5 4.25 4.25 0 0 1 0 8.5Zm0-2a2.25 2.25 0 1 0 0-4.5 2.25 2.25 0 0 0 0 4.5ZM6.4 9.6a1 1 0 1 0 0-2 1 1 0 0 0 0 2Z"/></svg>
                <span>Photo</span>
            </a>
            <a class="home-action" href="{{ route('history') }}">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 2.5A9.5 9.5 0 1 0 21.5 12h-2.1A7.4 7.4 0 1 1 12 4.6c1.2 0 2.35.3 3.36.82L13.7 7.1h5.55V1.55l-1.9 1.9A9.45 9.45 0 0 0 12 2.5Zm-1.05 4.6v6.05l4.7 2.8 1.05-1.75-3.7-2.2V7.1h-2.05Z"/></svg>
                <span>History</span>
            </a>
        </nav>

        <p class="home-note">3 foto, 1 frame lucu, langsung jadi strip photobooth.</p>
    </section>
@endsection
