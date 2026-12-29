{{-- Komponen Navigasi Bawah Khusus Tampilan Mobile — Soft Editorial (Floating Dark Pill, tepat 4 item sesuai baselineui.md §4 & §7) --}}
<nav
    id="navigasi-bawah-mobile"
    aria-label="Navigasi Bawah Mobile"
    class="fixed inset-x-0 bottom-3 z-50 flex justify-center px-3 lg:hidden pointer-events-none"
>
    <div class="pointer-events-auto flex items-center justify-between gap-1 rounded-full bg-dark px-2 py-1.5 text-white/75 shadow-2xl border border-white/10 max-w-md w-full">
        {{-- 1. Beranda --}}
        <a
            href="{{ route('home') }}"
            data-bottom-nav-item
            class="group flex flex-1 min-h-[44px] flex-col items-center justify-center rounded-full px-1 py-1 text-center transition {{ request()->routeIs('home', 'advokat.index', 'advokat.show') ? 'text-white font-bold bg-accent shadow-btn' : 'hover:text-white hover:bg-white/10' }}"
        >
            <div class="flex h-5 w-5 items-center justify-center">
                <svg class="h-4.5 w-4.5 transition group-hover:scale-105" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="m2.25 12 8.954-8.955c.44-.439 1.152-.439 1.591 0L21.75 12M4.5 9.75v10.125c0 .621.504 1.125 1.125 1.125H9.75v-4.875c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125V21h4.125c.621 0 1.125-.504 1.125-1.125V9.75M8.25 21h8.25" />
                </svg>
            </div>
            <span class="text-[10px] leading-tight mt-0.5 truncate max-w-full">Beranda</span>
        </a>

        {{-- 2. Konsultasi (atau pintasan peran untuk Admin/Advokat saat di halaman publik) --}}
        @auth
            @if(auth()->user()->role === 'admin')
                <a
                    href="{{ route('admin.home') }}"
                    data-bottom-nav-item
                    class="group flex flex-1 min-h-[44px] flex-col items-center justify-center rounded-full px-1 py-1 text-center transition {{ request()->is('admin*') ? 'text-white font-bold bg-accent shadow-btn' : 'hover:text-white hover:bg-white/10' }}"
                >
                    <div class="flex h-5 w-5 items-center justify-center">
                        <svg class="h-4.5 w-4.5 transition group-hover:scale-105" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6A2.25 2.25 0 0 1 6 3.75h2.25A2.25 2.25 0 0 1 10.5 6v2.25a2.25 2.25 0 0 1-2.25 2.25H6a2.25 2.25 0 0 1-2.25-2.25V6ZM3.75 15.75A2.25 2.25 0 0 1 6 13.5h2.25a2.25 2.25 0 0 1 2.25 2.25V18a2.25 2.25 0 0 1-2.25 2.25H6A2.25 2.25 0 0 1 3.75 18v-2.25ZM13.5 6a2.25 2.25 0 0 1 2.25-2.25H18A2.25 2.25 0 0 1 20.25 6v2.25A2.25 2.25 0 0 1 18 10.5h-2.25a2.25 2.25 0 0 1-2.25-2.25V6ZM13.5 15.75a2.25 2.25 0 0 1 2.25-2.25H18a2.25 2.25 0 0 1 2.25 2.25V18A2.25 2.25 0 0 1 18 20.25h-2.25A2.25 2.25 0 0 1 13.5 18v-2.25Z" />
                        </svg>
                    </div>
                    <span class="text-[10px] leading-tight mt-0.5 truncate max-w-full">Dashboard</span>
                </a>
            @elseif(auth()->user()->role === 'advokat')
                <a
                    href="{{ route('advokat.konsultasi.index') }}"
                    data-bottom-nav-item
                    class="group flex flex-1 min-h-[44px] flex-col items-center justify-center rounded-full px-1 py-1 text-center transition {{ request()->routeIs('advokat.konsultasi.*', 'advokat.dashboard', 'advokat.home') ? 'text-white font-bold bg-accent shadow-btn' : 'hover:text-white hover:bg-white/10' }}"
                >
                    <div class="flex h-5 w-5 items-center justify-center">
                        <svg class="h-4.5 w-4.5 transition group-hover:scale-105" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M8.625 12a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm0 0H8.25m4.125 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm0 0H12m4.125 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm0 0h-.375M21 12c0 4.556-4.03 8.25-9 8.25a9.764 9.764 0 0 1-2.555-.337A5.972 5.972 0 0 1 5.41 20.97a.75.75 0 0 1-.974-.94 5.942 5.942 0 0 0 .97-2.73A8.77 8.77 0 0 1 3 12c0-4.556 4.03-8.25 9-8.25s9 3.694 9 8.25Z" />
                        </svg>
                    </div>
                    <span class="text-[10px] leading-tight mt-0.5 truncate max-w-full">Konsultasi</span>
                </a>
            @else
                <a
                    href="{{ route('masyarakat.profil.edit', ['tab' => 'konsultasi-saya']) }}"
                    data-bottom-nav-item
                    class="group flex flex-1 min-h-[44px] flex-col items-center justify-center rounded-full px-1 py-1 text-center transition {{ (request()->is('masyarakat/profil*') && request('tab') === 'konsultasi-saya') || request()->routeIs('konsultasi.*', 'pembayaran.*') ? 'text-white font-bold bg-accent shadow-btn' : 'hover:text-white hover:bg-white/10' }}"
                >
                    <div class="flex h-5 w-5 items-center justify-center">
                        <svg class="h-4.5 w-4.5 transition group-hover:scale-105" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M8.625 12a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm0 0H8.25m4.125 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm0 0H12m4.125 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm0 0h-.375M21 12c0 4.556-4.03 8.25-9 8.25a9.764 9.764 0 0 1-2.555-.337A5.972 5.972 0 0 1 5.41 20.97a.75.75 0 0 1-.974-.94 5.942 5.942 0 0 0 .97-2.73A8.77 8.77 0 0 1 3 12c0-4.556 4.03-8.25 9-8.25s9 3.694 9 8.25Z" />
                        </svg>
                    </div>
                    <span class="text-[10px] leading-tight mt-0.5 truncate max-w-full">Konsultasi</span>
                </a>
            @endif
        @else
            <a
                href="{{ route('konsultasi.create') }}"
                data-bottom-nav-item
                class="group flex flex-1 min-h-[44px] flex-col items-center justify-center rounded-full px-1 py-1 text-center transition {{ request()->routeIs('konsultasi.*') ? 'text-white font-bold bg-accent shadow-btn' : 'hover:text-white hover:bg-white/10' }}"
            >
                <div class="flex h-5 w-5 items-center justify-center">
                    <svg class="h-4.5 w-4.5 transition group-hover:scale-105" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M8.625 12a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm0 0H8.25m4.125 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm0 0H12m4.125 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm0 0h-.375M21 12c0 4.556-4.03 8.25-9 8.25a9.764 9.764 0 0 1-2.555-.337A5.972 5.972 0 0 1 5.41 20.97a.75.75 0 0 1-.974-.94 5.942 5.942 0 0 0 .97-2.73A8.77 8.77 0 0 1 3 12c0-4.556 4.03-8.25 9-8.25s9 3.694 9 8.25Z" />
                    </svg>
                </div>
                <span class="text-[10px] leading-tight mt-0.5 truncate max-w-full">Konsultasi</span>
            </a>
        @endauth

        {{-- 3. Kamus --}}
        <a
            href="{{ route('kamus.index') }}"
            data-bottom-nav-item
            class="group flex flex-1 min-h-[44px] flex-col items-center justify-center rounded-full px-1 py-1 text-center transition {{ request()->routeIs('kamus.*', 'peraturan.*') ? 'text-white font-bold bg-accent shadow-btn' : 'hover:text-white hover:bg-white/10' }}"
        >
            <div class="flex h-5 w-5 items-center justify-center">
                <svg class="h-4.5 w-4.5 transition group-hover:scale-105" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 6.042A8.967 8.967 0 0 0 6 3.75c-1.052 0-2.062.18-3 .512v14.25A8.987 8.987 0 0 1 6 18c2.305 0 4.408.867 6 2.292m0-14.25a8.966 8.966 0 0 1 6-2.292c1.052 0 2.062.18 3 .512v14.25A8.987 8.987 0 0 0 18 18a8.967 8.967 0 0 0-6 2.292m0-14.25v14.25" />
                </svg>
            </div>
            <span class="text-[10px] leading-tight mt-0.5 truncate max-w-full">Kamus</span>
        </a>

        {{-- 4. Akun --}}
        <a
            href="{{ auth()->check() ? route('profil.index') : route('login') }}"
            data-bottom-nav-item
            class="group flex flex-1 min-h-[44px] flex-col items-center justify-center rounded-full px-1 py-1 text-center transition {{ ((request()->is('profil*') || request()->is('*/profil*')) && request('tab') !== 'konsultasi-saya') || request()->is('pro-bono*') || request()->is('login*') || request()->is('register*') ? 'text-white font-bold bg-accent shadow-btn' : 'hover:text-white hover:bg-white/10' }}"
        >
            <div class="flex h-5 w-5 items-center justify-center">
                <svg class="h-4.5 w-4.5 transition group-hover:scale-105" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0ZM4.501 20.118a7.5 7.5 0 0 1 14.998 0A17.933 17.933 0 0 1 12 21.75c-2.676 0-5.216-.584-7.499-1.632Z" />
                </svg>
            </div>
            <span class="text-[10px] leading-tight mt-0.5 truncate max-w-full">Akun</span>
        </a>
    </div>
</nav>
