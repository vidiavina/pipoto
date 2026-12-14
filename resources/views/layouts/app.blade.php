<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Pipoto') [¯◉°]</title>
    <link rel="icon" href="{{ asset('favicon.svg') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Fredoka:wght@400;500;600;700&family=Pacifico&family=Quicksand:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/pipoto.css') }}?v={{ @filemtime(public_path('css/pipoto.css')) ?: 1 }}">
</head>
<body class="@yield('body-class', 'page-polka')">
    <header class="topbar">
        @if (request()->routeIs('home'))
            <span class="brand">pipoto <span class="brand-face">[¯◉°]</span></span>
        @else
            <a class="home-link" href="{{ route('home') }}" aria-label="Kembali ke halaman utama" title="Home">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3.2 3.5 10.6c-.4.35-.45 1-.1 1.4.35.4 1 .45 1.4.1L6 11v8.2c0 .83.67 1.5 1.5 1.5h9c.83 0 1.5-.67 1.5-1.5V11l1.2 1.1c.4.35 1.05.3 1.4-.1.35-.4.3-1.05-.1-1.4L12 3.2Zm0 15.1c-2.2-1.55-3.6-2.9-3.6-4.55 0-1.05.8-1.9 1.85-1.9.68 0 1.32.37 1.75.95.43-.58 1.07-.95 1.75-.95 1.05 0 1.85.85 1.85 1.9 0 1.65-1.4 3-3.6 4.55Z"/></svg>
            </a>
            <span class="brand brand-small">pipoto <span class="brand-face">[¯◉°]</span></span>
        @endif
    </header>

    <main>
        @yield('content')
    </main>

    @stack('scripts')
</body>
</html>
