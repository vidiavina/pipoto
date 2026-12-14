@extends('layouts.app')

@section('title', 'Pipoto History')
@section('body-class', 'page-polka')

@section('content')
    <section class="history">
        <div class="history-head">
            <h1>Photo History</h1>
            <p>Your recent selcas will appear here.</p>
        </div>

        @if (session('success'))
            <p class="notice">{{ session('success') }}</p>
        @endif

        @if ($photos->isEmpty())
            <div class="empty-state">
                <p>Belum ada foto yang tersimpan.</p>
                <a class="btn btn-pink" href="{{ route('camera') }}">Ambil Foto Pertama</a>
            </div>
        @else
            <div class="history-grid">
                @foreach ($photos as $photo)
                    <article class="history-card">
                        <img src="{{ $photo->url }}" alt="Strip photobooth frame {{ $photo->frame_name }}">
                        <div class="history-meta">
                            <strong>{{ $photo->frame_name }}</strong>
                            <span>{{ $photo->created_at->translatedFormat('d M Y, H:i') }}</span>
                        </div>
                        <div class="history-actions">
                            <a class="btn btn-pink btn-small" href="{{ route('photos.download', $photo->filename) }}">Download</a>
                            <form method="POST" action="{{ route('photos.destroy', $photo->filename) }}" onsubmit="return confirm('Hapus foto ini dari History?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-soft btn-small">Hapus</button>
                            </form>
                        </div>
                    </article>
                @endforeach
            </div>
        @endif
    </section>
@endsection
