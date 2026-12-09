<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Konsulaw — Platform Bantuan Hukum dan Keterbukaan Layanan Publik Kota dan Desa.">
    <title>@yield('title', $title ?? 'Konsulaw — Bantuan Hukum untuk Warga')</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Fraunces:ital,opsz,wght@0,9..144,500..800;1,9..144,500..800&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-dvh flex flex-col bg-ivory text-ink font-sans antialiased selection:bg-accent selection:text-white">
    <a
        href="#konten-utama"
        class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-50 focus:rounded-full focus:bg-accent focus:px-4 focus:py-2 focus:text-sm focus:font-semibold focus:text-white focus:shadow-btn focus:outline-none focus:ring-3 focus:ring-accent-soft"
    >
        Lewati ke konten utama
    </a>

    @include('components.navbar')

    <main id="konten-utama" class="flex-1">
        @yield('content')
        {{ $slot ?? '' }}
    </main>

    @include('components.footer')
    @include('components.bottom-nav')
</body>
</html>
