<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', $title ?? 'Ruang Kerja Advokat — Konsulaw')</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Fraunces:ital,opsz,wght@0,9..144,500..800;1,9..144,500..800&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-dvh flex bg-ivory text-ink font-sans antialiased">
    {{-- Sidebar Desktop Advokat (Ramping, aktif = navy) --}}
    <aside class="hidden md:flex md:w-64 md:flex-col border-r border-line bg-paper shrink-0">
        <div class="flex items-center justify-between px-5 py-4 border-b border-line">
            <a href="{{ route('advokat.home') }}" class="flex items-center gap-2">
                <span class="font-display text-xl font-bold text-ink">Konsu<span class="text-accent">law</span></span>
            </a>
            <span class="rounded-full bg-navy px-2.5 py-0.5 text-[11px] font-bold text-white">Advokat</span>
        </div>

        <nav class="flex-1 px-3 py-4 space-y-1" aria-label="Menu Advokat">
            <a href="{{ route('advokat.home') }}"
               class="flex items-center gap-3 rounded-[14px] px-3.5 py-2.5 text-sm font-semibold transition {{ request()->routeIs('advokat.home', 'advokat.dashboard') ? 'bg-navy text-white' : 'text-ink-soft hover:bg-ivory hover:text-ink' }}">
                <span>Beranda</span>
            </a>
            <a href="{{ route('advokat.konsultasi.index') }}"
               class="flex items-center gap-3 rounded-[14px] px-3.5 py-2.5 text-sm font-semibold transition {{ request()->routeIs('advokat.konsultasi.*') ? 'bg-navy text-white' : 'text-ink-soft hover:bg-ivory hover:text-ink' }}">
                <span>Konsultasi</span>
            </a>
            <a href="{{ route('advokat.kuota.edit') }}"
               class="flex items-center gap-3 rounded-[14px] px-3.5 py-2.5 text-sm font-semibold transition {{ request()->routeIs('advokat.kuota.*') ? 'bg-navy text-white' : 'text-ink-soft hover:bg-ivory hover:text-ink' }}">
                <span>Kuota Pro Bono</span>
            </a>
            <a href="{{ route('advokat.profil.edit') }}"
               class="flex items-center gap-3 rounded-[14px] px-3.5 py-2.5 text-sm font-semibold transition {{ request()->routeIs('advokat.profil.*') ? 'bg-navy text-white' : 'text-ink-soft hover:bg-ivory hover:text-ink' }}">
                <span>Profil</span>
            </a>
        </nav>

        <div class="border-t border-line p-4">
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="w-full min-h-[44px] rounded-full border border-line bg-ivory px-4 py-2 text-xs font-semibold text-ink-soft hover:text-accent hover:border-accent transition cursor-pointer">
                    Keluar
                </button>
            </form>
        </div>
    </aside>

    {{-- Main Workspace --}}
    <div class="flex-1 flex flex-col min-w-0">
        {{-- Top Bar Advokat dengan Lonceng Notifikasi --}}
        <header class="sticky top-0 z-30 border-b border-line bg-paper px-4 py-3 sm:px-6 flex items-center justify-between gap-3">
            <div class="flex items-center gap-2 md:hidden">
                <a href="{{ route('advokat.home') }}" class="font-display text-lg font-bold text-ink">
                    Konsu<span class="text-accent">law</span>
                </a>
                <span class="rounded-full bg-navy px-2.5 py-0.5 text-[11px] font-bold text-white">Advokat</span>
            </div>
            <div class="hidden md:block text-sm font-semibold text-ink-soft">
                {{ auth()->user()->nama ?? 'Advokat' }}
            </div>

            <div class="flex items-center gap-3">
                <a href="{{ route('notifikasi.index') }}"
                   aria-label="Notifikasi"
                   class="relative flex h-10 w-10 items-center justify-center rounded-full border border-line bg-ivory text-ink hover:border-navy transition">
                    <svg class="h-5 w-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M14.857 17.082a23.848 23.848 0 0 0 5.454-1.31A8.967 8.967 0 0 1 18 9.75V9A6 6 0 0 0 6 9v.75a8.967 8.967 0 0 1-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 0 1-5.714 0m5.714 0a3 3 0 1 1-5.714 0" />
                    </svg>
                    @if(($unreadNotifikasiCount ?? 0) > 0)
                        <span class="absolute -top-1 -right-1 flex h-5 min-w-5 items-center justify-center rounded-full bg-accent px-1 text-[10px] font-bold text-white">
                            {{ $unreadNotifikasiCount > 99 ? '99+' : $unreadNotifikasiCount }}
                        </span>
                    @endif
                </a>
            </div>
        </header>

        <main id="konten-utama" class="flex-1 pb-24 md:pb-10">
            @yield('content')
            {{ $slot ?? '' }}
        </main>
    </div>

    {{-- Bottom Nav Mobile Advokat --}}
    <nav aria-label="Navigasi Mobile Advokat" class="fixed inset-x-0 bottom-4 z-50 flex justify-center px-4 md:hidden pointer-events-none">
        <div class="pointer-events-auto flex items-center justify-between gap-1 rounded-full bg-dark px-2.5 py-1.5 text-white/75 border border-white/10 max-w-sm w-full">
            <a href="{{ route('advokat.home') }}" class="flex-1 text-center rounded-full py-2 text-[11px] font-semibold {{ request()->routeIs('advokat.home', 'advokat.dashboard') ? 'bg-accent text-white font-bold' : '' }}">Beranda</a>
            <a href="{{ route('advokat.konsultasi.index') }}" class="flex-1 text-center rounded-full py-2 text-[11px] font-semibold {{ request()->routeIs('advokat.konsultasi.*') ? 'bg-accent text-white font-bold' : '' }}">Konsultasi</a>
            <a href="{{ route('advokat.kuota.edit') }}" class="flex-1 text-center rounded-full py-2 text-[11px] font-semibold {{ request()->routeIs('advokat.kuota.*') ? 'bg-accent text-white font-bold' : '' }}">Kuota</a>
            <a href="{{ route('advokat.profil.edit') }}" class="flex-1 text-center rounded-full py-2 text-[11px] font-semibold {{ request()->routeIs('advokat.profil.*') ? 'bg-accent text-white font-bold' : '' }}">Profil</a>
        </div>
    </nav>
</body>
</html>
