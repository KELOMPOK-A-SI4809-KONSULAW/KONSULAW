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
    <a
        href="#konten-utama"
        class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-50 focus:rounded-full focus:bg-accent focus:px-4 focus:py-2 focus:text-sm focus:font-semibold focus:text-white focus:shadow-btn focus:outline-none focus:ring-3 focus:ring-accent-soft"
    >
        Lewati ke konten utama
    </a>

    {{-- Sidebar Desktop Advokat (Ramping, aktif = navy) --}}
    <aside class="hidden md:flex md:w-64 md:flex-col md:sticky md:top-0 md:h-dvh border-r border-line bg-paper shrink-0 overflow-y-auto">
        <div class="flex items-center justify-between px-5 py-4 border-b border-line">
            <a href="{{ route('advokat.home') }}" class="flex items-center gap-2">
                <span class="font-display text-xl font-bold text-ink">Konsu<span class="text-accent">law</span></span>
            </a>
            <span class="rounded-full bg-navy px-2.5 py-0.5 text-[11px] font-bold text-white">Advokat</span>
        </div>

        <nav class="flex-1 px-3 py-4 space-y-1" aria-label="Menu Advokat">
            <a href="{{ route('advokat.home') }}"
               class="flex min-h-[44px] items-center gap-3 rounded-[14px] px-3.5 py-2.5 text-sm font-semibold transition {{ request()->routeIs('advokat.home', 'advokat.dashboard') ? 'bg-navy text-white' : 'text-ink-soft hover:bg-ivory hover:text-ink' }}">
                <span>Beranda</span>
            </a>
            <a href="{{ route('advokat.konsultasi.index') }}"
               class="flex min-h-[44px] items-center gap-3 rounded-[14px] px-3.5 py-2.5 text-sm font-semibold transition {{ request()->routeIs('advokat.konsultasi.*') ? 'bg-navy text-white' : 'text-ink-soft hover:bg-ivory hover:text-ink' }}">
                <span>Konsultasi</span>
            </a>
            <a href="{{ route('advokat.kuota.edit') }}"
               class="flex min-h-[44px] items-center gap-3 rounded-[14px] px-3.5 py-2.5 text-sm font-semibold transition {{ request()->routeIs('advokat.kuota.*') ? 'bg-navy text-white' : 'text-ink-soft hover:bg-ivory hover:text-ink' }}">
                <span>Kuota Pro Bono</span>
            </a>
            <a href="{{ route('advokat.profil.edit') }}"
               class="flex min-h-[44px] items-center gap-3 rounded-[14px] px-3.5 py-2.5 text-sm font-semibold transition {{ request()->routeIs('advokat.profil.*') ? 'bg-navy text-white' : 'text-ink-soft hover:bg-ivory hover:text-ink' }}">
                <span>Profil</span>
            </a>
        </nav>

        <div class="border-t border-line p-4">
            <form id="advokat-logout-form" method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="w-full min-h-[44px] rounded-full border border-line bg-ivory px-4 py-2 text-xs font-semibold text-ink-soft hover:text-accent hover:border-accent transition cursor-pointer">
                    Keluar
                </button>
            </form>
        </div>
    </aside>

    {{-- Main Workspace --}}
    <div class="flex-1 flex flex-col min-w-0">
        {{-- Top Bar Advokat dengan Lonceng Notifikasi & Keluar Mobile --}}
        <header class="sticky top-0 z-30 border-b border-line bg-paper px-4 py-2.5 sm:px-6 flex items-center justify-between gap-2">
            <div class="flex items-center gap-2 min-w-0 md:hidden">
                <a href="{{ route('advokat.home') }}" class="font-display text-lg font-bold text-ink shrink-0">
                    Konsu<span class="text-accent">law</span>
                </a>
                <span class="rounded-full bg-navy px-2.5 py-0.5 text-[11px] font-bold text-white shrink-0">Advokat</span>
            </div>
            <div class="hidden md:block text-sm font-semibold text-ink-soft truncate">
                {{ auth()->user()->nama ?? 'Advokat' }}
            </div>

            <div class="flex items-center gap-2 shrink-0">
                <a href="{{ route('notifikasi.index') }}"
                   aria-label="Notifikasi"
                   class="relative flex h-11 w-11 items-center justify-center rounded-full border border-line bg-ivory text-ink hover:border-navy transition">
                    <svg class="h-5 w-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M14.857 17.082a23.848 23.848 0 0 0 5.454-1.31A8.967 8.967 0 0 1 18 9.75V9A6 6 0 0 0 6 9v.75a8.967 8.967 0 0 1-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 0 1-5.714 0m5.714 0a3 3 0 1 1-5.714 0" />
                    </svg>
                    <span
                        data-notif-badge
                        class="{{ ($unreadNotifikasiCount ?? 0) > 0 ? 'flex' : 'hidden' }} absolute -top-1 -right-1 h-5 min-w-5 items-center justify-center rounded-full bg-accent px-1 text-[10px] font-bold text-white"
                    >
                        {{ ($unreadNotifikasiCount ?? 0) > 99 ? '99+' : ($unreadNotifikasiCount ?? 0) }}
                    </span>
                </a>

                {{-- Tombol Keluar khusus Mobile (< md) memakai form sidebar yang sama --}}
                <button
                    type="submit"
                    form="advokat-logout-form"
                    aria-label="Keluar dari akun"
                    title="Keluar"
                    class="md:hidden flex h-11 w-11 items-center justify-center rounded-full border border-line bg-ivory text-ink-soft hover:border-accent hover:text-accent transition cursor-pointer"
                >
                    <svg class="h-5 w-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0 0 13.5 3h-6a2.25 2.25 0 0 0-2.25 2.25v13.5A2.25 2.25 0 0 0 7.5 21h6a2.25 2.25 0 0 0 2.25-2.25V15m3 0 3-3m0 0-3-3m3 3H9" />
                    </svg>
                </button>
            </div>
        </header>

        <main id="konten-utama" class="flex-1 pb-24 md:pb-10">
            @yield('content')
            {{ $slot ?? '' }}
        </main>
    </div>

    {{-- Bottom Nav Mobile Advokat (Floating Dark Pill sesuai baselineui.md) --}}
    <nav aria-label="Navigasi Mobile Advokat" class="fixed inset-x-0 bottom-3 z-50 flex justify-center px-3 md:hidden pointer-events-none">
        <div class="pointer-events-auto flex items-center justify-between gap-1 rounded-full bg-dark px-2 py-1.5 text-white/75 shadow-2xl border border-white/10 max-w-md w-full">
            <a href="{{ route('advokat.home') }}" class="flex flex-1 min-h-[44px] flex-col items-center justify-center rounded-full px-1 py-1 text-center transition {{ request()->routeIs('advokat.home', 'advokat.dashboard') ? 'bg-accent text-white font-bold shadow-btn' : 'hover:text-white hover:bg-white/10' }}">
                <svg class="h-4.5 w-4.5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="m2.25 12 8.954-8.955c.44-.439 1.152-.439 1.591 0L21.75 12M4.5 9.75v10.125c0 .621.504 1.125 1.125 1.125H9.75v-4.875c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125V21h4.125c.621 0 1.125-.504 1.125-1.125V9.75M8.25 21h8.25" />
                </svg>
                <span class="text-[10px] leading-tight mt-0.5">Beranda</span>
            </a>
            <a href="{{ route('advokat.konsultasi.index') }}" class="flex flex-1 min-h-[44px] flex-col items-center justify-center rounded-full px-1 py-1 text-center transition {{ request()->routeIs('advokat.konsultasi.*') ? 'bg-accent text-white font-bold shadow-btn' : 'hover:text-white hover:bg-white/10' }}">
                <svg class="h-4.5 w-4.5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M8.625 12a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm0 0H8.25m4.125 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm0 0H12m4.125 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm0 0h-.375M21 12c0 4.556-4.03 8.25-9 8.25a9.764 9.764 0 0 1-2.555-.337A5.972 5.972 0 0 1 5.41 20.97a.75.75 0 0 1-.974-.94 5.942 5.942 0 0 0 .97-2.73A8.77 8.77 0 0 1 3 12c0-4.556 4.03-8.25 9-8.25s9 3.694 9 8.25Z" />
                </svg>
                <span class="text-[10px] leading-tight mt-0.5">Konsultasi</span>
            </a>
            <a href="{{ route('advokat.kuota.edit') }}" class="flex flex-1 min-h-[44px] flex-col items-center justify-center rounded-full px-1 py-1 text-center transition {{ request()->routeIs('advokat.kuota.*') ? 'bg-accent text-white font-bold shadow-btn' : 'hover:text-white hover:bg-white/10' }}">
                <svg class="h-4.5 w-4.5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M21 8.25c0-2.485-2.099-4.5-4.688-4.5-1.935 0-3.597 1.126-4.312 2.733-.715-1.607-2.377-2.733-4.313-2.733C5.1 3.75 3 5.765 3 8.25c0 7.22 9 12 9 12s9-4.78 9-12Z" />
                </svg>
                <span class="text-[10px] leading-tight mt-0.5">Kuota</span>
            </a>
            <a href="{{ route('advokat.profil.edit') }}" class="flex flex-1 min-h-[44px] flex-col items-center justify-center rounded-full px-1 py-1 text-center transition {{ request()->routeIs('advokat.profil.*') ? 'bg-accent text-white font-bold shadow-btn' : 'hover:text-white hover:bg-white/10' }}">
                <svg class="h-4.5 w-4.5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0ZM4.501 20.118a7.5 7.5 0 0 1 14.998 0A17.933 17.933 0 0 1 12 21.75c-2.676 0-5.216-.584-7.499-1.632Z" />
                </svg>
                <span class="text-[10px] leading-tight mt-0.5">Profil</span>
            </a>
        </div>
    </nav>

    <script>
        (function () {
            const urlJumlah = @json(route('notifikasi.jumlah'));
            async function segarkanLonceng() {
                if (document.hidden) return;
                try {
                    const res = await fetch(urlJumlah, { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' });
                    if (!res.ok) return;
                    const data = await res.json();
                    const jumlah = Number(data.jumlah || 0);
                    document.querySelectorAll('[data-notif-badge]').forEach((el) => {
                        if (jumlah > 0) {
                            el.textContent = jumlah > 99 ? '99+' : String(jumlah);
                            el.classList.remove('hidden');
                            el.classList.add('flex');
                        } else {
                            el.classList.add('hidden');
                            el.classList.remove('flex');
                        }
                    });
                } catch (_) {}
            }
            setInterval(segarkanLonceng, 30000);
        })();
    </script>
</body>
</html>
