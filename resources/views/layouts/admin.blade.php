<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', $title ?? 'Panel Admin — Konsulaw')</title>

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

    {{-- Sidebar Desktop Admin (Latar dark #1A1412) --}}
    <aside class="hidden md:flex md:w-64 md:flex-col md:sticky md:top-0 md:h-dvh bg-dark text-white shrink-0 overflow-y-auto">
        <div class="flex items-center justify-between px-5 py-4 border-b border-white/10">
            <a href="{{ route('admin.home') }}" class="font-display text-xl font-bold text-white">
                Konsu<span class="text-accent">law</span>
            </a>
            <span class="rounded-full bg-white/15 px-2.5 py-0.5 text-[11px] font-bold text-white">Admin</span>
        </div>

        <nav class="flex-1 px-3 py-4 space-y-1 text-sm" aria-label="Menu Admin">
            <a href="{{ route('admin.home') }}" class="block rounded-[12px] px-3.5 py-2.5 font-semibold {{ request()->routeIs('admin.home', 'admin.dashboard') ? 'bg-accent text-white' : 'text-white/75 hover:bg-white/10 hover:text-white' }}">
                Dashboard
            </a>
            <a href="{{ route('admin.verifikasi.index') }}" class="block rounded-[12px] px-3.5 py-2.5 font-semibold {{ request()->routeIs('admin.verifikasi.*') ? 'bg-accent text-white' : 'text-white/75 hover:bg-white/10 hover:text-white' }}">
                Verifikasi Advokat
            </a>
            <a href="{{ route('admin.verifikasi-probono.index') }}" class="block rounded-[12px] px-3.5 py-2.5 font-semibold {{ request()->routeIs('admin.verifikasi-probono.*') ? 'bg-accent text-white' : 'text-white/75 hover:bg-white/10 hover:text-white' }}">
                Verifikasi Warga Pro Bono
            </a>
            <a href="{{ route('admin.kamus.index') }}" class="block rounded-[12px] px-3.5 py-2.5 font-semibold {{ request()->routeIs('admin.kamus.*') || (request()->routeIs('admin.edukasi.*') && request('tab', 'kamus') === 'kamus') ? 'bg-accent text-white' : 'text-white/75 hover:bg-white/10 hover:text-white' }}">
                Kamus Hukum
            </a>
            <a href="{{ route('admin.peraturan.index') }}" class="block rounded-[12px] px-3.5 py-2.5 font-semibold {{ request()->routeIs('admin.peraturan.*') || (request()->routeIs('admin.edukasi.*') && request('tab') === 'peraturan') ? 'bg-accent text-white' : 'text-white/75 hover:bg-white/10 hover:text-white' }}">
                Peraturan
            </a>
            <a href="{{ route('admin.pengguna.index') }}" class="block rounded-[12px] px-3.5 py-2.5 font-semibold {{ request()->routeIs('admin.pengguna.*') || (request()->routeIs('admin.profil.*') && request('tab') === 'manajemen-pengguna') ? 'bg-accent text-white' : 'text-white/75 hover:bg-white/10 hover:text-white' }}">
                Pengguna
            </a>
            <a href="{{ route('admin.laporan.index') }}" class="block rounded-[12px] px-3.5 py-2.5 font-semibold {{ request()->routeIs('admin.laporan.*') ? 'bg-accent text-white' : 'text-white/75 hover:bg-white/10 hover:text-white' }}">
                Laporan &amp; Moderasi
            </a>
            <a href="{{ route('admin.transaksi.index') }}" class="block rounded-[12px] px-3.5 py-2.5 font-semibold {{ request()->routeIs('admin.transaksi.*') ? 'bg-accent text-white' : 'text-white/75 hover:bg-white/10 hover:text-white' }}">
                Transaksi
            </a>
            <a href="{{ route('admin.profil.edit') }}" class="block rounded-[12px] px-3.5 py-2.5 font-semibold {{ request()->routeIs('admin.profil.*') && request('tab') !== 'manajemen-pengguna' ? 'bg-accent text-white' : 'text-white/75 hover:bg-white/10 hover:text-white' }}">
                Profil Admin
            </a>
        </nav>

        <div class="border-t border-white/10 p-4">
            <form id="admin-logout-form" method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="w-full min-h-[44px] rounded-full border border-white/20 px-4 py-2 text-xs font-semibold text-white/80 hover:bg-white/10 transition cursor-pointer">
                    Keluar
                </button>
            </form>
        </div>
    </aside>

    <div class="flex-1 flex flex-col min-w-0">
        {{-- Top Bar Mobile (Hamburger) & Desktop --}}
        <header class="sticky top-0 z-30 border-b border-line bg-paper px-4 py-2.5 sm:px-6 flex items-center justify-between gap-2">
            <div class="flex items-center gap-2 min-w-0">
                <button type="button" id="admin-mobile-toggle" onclick="toggleAdminMobileMenu(true)" aria-label="Buka menu" aria-expanded="false" aria-controls="admin-mobile-menu" class="md:hidden flex h-11 w-11 shrink-0 items-center justify-center rounded-[12px] border border-line text-ink hover:border-accent cursor-pointer">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5" />
                    </svg>
                </button>
                <span class="rounded-full bg-dark px-2.5 py-0.5 text-[11px] font-bold text-white shrink-0">Admin</span>
                <span class="text-sm font-semibold text-ink truncate">{{ auth()->user()->nama ?? 'Administrator' }}</span>
            </div>
            <a href="{{ route('notifikasi.index') }}" aria-label="Notifikasi" class="relative flex h-11 w-11 shrink-0 items-center justify-center rounded-full border border-line bg-ivory text-ink hover:border-accent transition">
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
        </header>

        {{-- Backdrop & Side Drawer Mobile Admin (muncul dari samping kiri, tanpa blur berat) --}}
        <div
            id="admin-mobile-backdrop"
            onclick="toggleAdminMobileMenu(false)"
            class="hidden md:hidden fixed inset-0 z-40 bg-dark/65 transition-opacity"
            aria-hidden="true"
        ></div>

        <aside
            id="admin-mobile-menu"
            class="md:hidden fixed inset-y-0 left-0 z-50 flex w-72 max-w-[82vw] -translate-x-full flex-col bg-dark text-white shadow-2xl transition-transform duration-200 ease-out"
            aria-label="Menu Mobile Admin"
        >
            <div class="flex items-center justify-between px-5 py-4 border-b border-white/10">
                <div class="flex items-center gap-2">
                    <a href="{{ route('admin.home') }}" class="font-display text-xl font-bold text-white">
                        Konsu<span class="text-accent">law</span>
                    </a>
                    <span class="rounded-full bg-white/15 px-2.5 py-0.5 text-[11px] font-bold text-white">Admin</span>
                </div>
                <button
                    type="button"
                    onclick="toggleAdminMobileMenu(false)"
                    aria-label="Tutup menu"
                    class="flex h-11 w-11 items-center justify-center rounded-[12px] border border-white/15 text-white/80 hover:bg-white/10 hover:text-white cursor-pointer"
                >
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <nav class="flex-1 overflow-y-auto px-3 py-4 space-y-1 text-sm">
                <a href="{{ route('admin.home') }}" class="flex min-h-[44px] items-center rounded-[12px] px-3.5 py-2 font-semibold {{ request()->routeIs('admin.home', 'admin.dashboard') ? 'bg-accent text-white' : 'text-white/75 hover:bg-white/10 hover:text-white' }}">Dashboard</a>
                <a href="{{ route('admin.verifikasi.index') }}" class="flex min-h-[44px] items-center rounded-[12px] px-3.5 py-2 font-semibold {{ request()->routeIs('admin.verifikasi.*') ? 'bg-accent text-white' : 'text-white/75 hover:bg-white/10 hover:text-white' }}">Verifikasi Advokat</a>
                <a href="{{ route('admin.verifikasi-probono.index') }}" class="flex min-h-[44px] items-center rounded-[12px] px-3.5 py-2 font-semibold {{ request()->routeIs('admin.verifikasi-probono.*') ? 'bg-accent text-white' : 'text-white/75 hover:bg-white/10 hover:text-white' }}">Verifikasi Warga Pro Bono</a>
                <a href="{{ route('admin.kamus.index') }}" class="flex min-h-[44px] items-center rounded-[12px] px-3.5 py-2 font-semibold {{ request()->routeIs('admin.kamus.*') || (request()->routeIs('admin.edukasi.*') && request('tab', 'kamus') === 'kamus') ? 'bg-accent text-white' : 'text-white/75 hover:bg-white/10 hover:text-white' }}">Kamus Hukum</a>
                <a href="{{ route('admin.peraturan.index') }}" class="flex min-h-[44px] items-center rounded-[12px] px-3.5 py-2 font-semibold {{ request()->routeIs('admin.peraturan.*') || (request()->routeIs('admin.edukasi.*') && request('tab') === 'peraturan') ? 'bg-accent text-white' : 'text-white/75 hover:bg-white/10 hover:text-white' }}">Peraturan</a>
                <a href="{{ route('admin.pengguna.index') }}" class="flex min-h-[44px] items-center rounded-[12px] px-3.5 py-2 font-semibold {{ request()->routeIs('admin.pengguna.*') || (request()->routeIs('admin.profil.*') && request('tab') === 'manajemen-pengguna') ? 'bg-accent text-white' : 'text-white/75 hover:bg-white/10 hover:text-white' }}">Pengguna</a>
                <a href="{{ route('admin.laporan.index') }}" class="flex min-h-[44px] items-center rounded-[12px] px-3.5 py-2 font-semibold {{ request()->routeIs('admin.laporan.*') ? 'bg-accent text-white' : 'text-white/75 hover:bg-white/10 hover:text-white' }}">Laporan &amp; Moderasi</a>
                <a href="{{ route('admin.transaksi.index') }}" class="flex min-h-[44px] items-center rounded-[12px] px-3.5 py-2 font-semibold {{ request()->routeIs('admin.transaksi.*') ? 'bg-accent text-white' : 'text-white/75 hover:bg-white/10 hover:text-white' }}">Transaksi</a>
                <a href="{{ route('admin.profil.edit') }}" class="flex min-h-[44px] items-center rounded-[12px] px-3.5 py-2 font-semibold {{ request()->routeIs('admin.profil.*') && request('tab') !== 'manajemen-pengguna' ? 'bg-accent text-white' : 'text-white/75 hover:bg-white/10 hover:text-white' }}">Profil Admin</a>
            </nav>

            <div class="border-t border-white/10 p-4">
                <button type="submit" form="admin-logout-form" class="w-full min-h-[44px] rounded-full border border-white/20 px-4 py-2 text-xs font-semibold text-white/80 hover:bg-white/10 transition cursor-pointer">
                    Keluar
                </button>
            </div>
        </aside>

        <script>
            function toggleAdminMobileMenu(buka) {
                const drawer = document.getElementById('admin-mobile-menu');
                const backdrop = document.getElementById('admin-mobile-backdrop');
                const toggleBtn = document.getElementById('admin-mobile-toggle');
                if (!drawer || !backdrop) return;

                if (buka) {
                    backdrop.classList.remove('hidden');
                    drawer.classList.remove('-translate-x-full');
                    document.body.classList.add('overflow-hidden');
                } else {
                    backdrop.classList.add('hidden');
                    drawer.classList.add('-translate-x-full');
                    document.body.classList.remove('overflow-hidden');
                }

                if (toggleBtn) {
                    toggleBtn.setAttribute('aria-expanded', String(buka));
                    toggleBtn.setAttribute('aria-label', buka ? 'Tutup menu' : 'Buka menu');
                }
            }
            document.addEventListener('keydown', function (e) {
                if (e.key === 'Escape') toggleAdminMobileMenu(false);
            });
            (function () {
                const urlJumlah = @json(route('notifikasi.jumlah'));
                setInterval(async function () {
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
                }, 30000);
            })();
        </script>

        <main id="konten-utama" class="flex-1 p-4 sm:p-6">
            @yield('content')
            {{ $slot ?? '' }}
        </main>
    </div>
</body>
</html>
