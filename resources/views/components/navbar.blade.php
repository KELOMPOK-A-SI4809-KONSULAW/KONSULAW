{{-- Komponen Top Bar / Navbar Utama — Soft Editorial sesuai baselineui.md --}}
<header class="sticky top-0 z-40 bg-ivory border-b border-line transition-all">
    <nav class="mx-auto flex max-w-7xl items-center justify-between px-4 py-3 sm:px-6 lg:px-8" aria-label="Navigasi Utama">
        {{-- Logo Konsulaw --}}
        <a href="{{ url('/') }}" class="group flex items-center gap-2 shrink-0 focus:outline-none">
            <div class="flex h-9 w-9 items-center justify-center rounded-full bg-accent text-white shadow-btn transition group-hover:bg-accent-dark">
                <svg class="h-5 w-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 3v17.25m0 0c-1.472 0-2.882.265-4.185.75M12 20.25c1.472 0 2.882.265 4.185.75M18.75 4.97A48.416 48.416 0 0 0 12 4.5c-2.291 0-4.545.16-6.75.47m13.5 0c1.01.143 2.01.317 3 .52m-3-.52 2.62 10.726c.122.499-.106 1.028-.589 1.202a5.988 5.988 0 0 1-2.031.352 5.988 5.988 0 0 1-2.031-.352c-.483-.174-.711-.703-.59-1.202L18.75 4.971Zm-16.5.52c.99-.203 1.99-.377 3-.52m0 0 2.62 10.726c.122.499-.106 1.028-.589 1.202a5.989 5.989 0 0 1-2.031.352 5.989 5.989 0 0 1-2.031-.352c-.483-.174-.711-.703-.59-1.202L5.25 5.491Z" />
                </svg>
            </div>
            <div>
                <span class="font-display text-xl sm:text-2xl font-bold tracking-tight text-ink">
                    Konsu<span class="text-accent">law</span>
                </span>
            </div>
        </a>

        {{-- Menu Navigasi Desktop (lg+ sesuai baselineui.md agar tablet 768px tidak overflow) --}}
        <div class="hidden items-center gap-1 lg:flex xl:gap-2">
            <a
                href="{{ route('home') }}"
                class="whitespace-nowrap rounded-full px-3 xl:px-4 py-2 text-sm font-semibold transition {{ request()->routeIs('home') ? 'text-accent bg-accent-soft' : 'text-ink-soft hover:text-accent hover:bg-white/60' }}"
            >
                Beranda
            </a>

            @auth
                @if(auth()->user()->role === 'admin')
                    {{-- Navigasi khusus Administrator --}}
                    <a
                        href="{{ route('admin.home') }}"
                        class="rounded-full px-3 py-2 text-sm font-semibold transition {{ request()->routeIs('admin.home', 'admin.dashboard') ? 'text-accent bg-accent-soft' : 'text-ink-soft hover:text-accent hover:bg-white/60' }}"
                    >
                        Dashboard
                    </a>
                    <a
                        href="{{ route('admin.verifikasi.index') }}"
                        class="rounded-full px-3 py-2 text-sm font-semibold transition {{ request()->routeIs('admin.verifikasi.*') ? 'text-accent bg-accent-soft' : 'text-ink-soft hover:text-accent hover:bg-white/60' }}"
                    >
                        Verifikasi Advokat
                    </a>
                    <a
                        href="{{ route('admin.verifikasi-probono.index') }}"
                        class="rounded-full px-3 py-2 text-sm font-semibold transition {{ request()->routeIs('admin.verifikasi-probono.*') ? 'text-accent bg-accent-soft' : 'text-ink-soft hover:text-accent hover:bg-white/60' }}"
                    >
                        Pro Bono
                    </a>
                    <a
                        href="{{ route('admin.kamus.index') }}"
                        class="rounded-full px-3 py-2 text-sm font-semibold transition {{ request()->routeIs('admin.kamus.*', 'admin.peraturan.*', 'admin.edukasi.*') ? 'text-accent bg-accent-soft' : 'text-ink-soft hover:text-accent hover:bg-white/60' }}"
                    >
                        Edukasi
                    </a>
                    <a
                        href="{{ route('admin.pengguna.index') }}"
                        class="rounded-full px-3 py-2 text-sm font-semibold transition {{ request()->routeIs('admin.pengguna.*') ? 'text-accent bg-accent-soft' : 'text-ink-soft hover:text-accent hover:bg-white/60' }}"
                    >
                        Pengguna
                    </a>
                    <a
                        href="{{ route('admin.laporan.index') }}"
                        class="rounded-full px-3 py-2 text-sm font-semibold transition {{ request()->routeIs('admin.laporan.*') ? 'text-accent bg-accent-soft' : 'text-ink-soft hover:text-accent hover:bg-white/60' }}"
                    >
                        Laporan
                    </a>
                    <a
                        href="{{ route('admin.transaksi.index') }}"
                        class="rounded-full px-3 py-2 text-sm font-semibold transition {{ request()->routeIs('admin.transaksi.*') ? 'text-accent bg-accent-soft' : 'text-ink-soft hover:text-accent hover:bg-white/60' }}"
                    >
                        Transaksi
                    </a>
                @elseif(auth()->user()->role === 'advokat')
                    {{-- Navigasi khusus Advokat --}}
                    <a
                        href="{{ route('advokat.dashboard') }}"
                        class="rounded-full px-4 py-2 text-sm font-semibold transition {{ request()->routeIs('advokat.dashboard') ? 'text-accent bg-accent-soft' : 'text-ink-soft hover:text-accent hover:bg-white/60' }}"
                    >
                        Dasbor
                    </a>
                    <a
                        href="{{ route('kamus.index') }}"
                        class="rounded-full px-4 py-2 text-sm font-semibold transition {{ request()->routeIs('kamus.*') ? 'text-accent bg-accent-soft' : 'text-ink-soft hover:text-accent hover:bg-white/60' }}"
                    >
                        Kamus Hukum
                    </a>
                    <a
                        href="{{ route('advokat.profil.edit') }}"
                        class="rounded-full px-4 py-2 text-sm font-semibold transition {{ request()->is('advokat/profil*') ? 'text-accent bg-accent-soft' : 'text-ink-soft hover:text-accent hover:bg-white/60' }}"
                    >
                        Profil Saya
                    </a>
                @else
                    {{-- Navigasi untuk Masyarakat (B4) --}}
                    <a
                        href="{{ route('advokat.index') }}"
                        class="whitespace-nowrap rounded-full px-3 xl:px-4 py-2 text-sm font-semibold transition {{ request()->routeIs('advokat.*') ? 'text-accent bg-accent-soft' : 'text-ink-soft hover:text-accent hover:bg-white/60' }}"
                    >
                        Cari Advokat
                    </a>
                    <a
                        href="{{ route('kamus.index') }}"
                        class="whitespace-nowrap rounded-full px-3 xl:px-4 py-2 text-sm font-semibold transition {{ request()->routeIs('kamus.*') ? 'text-accent bg-accent-soft' : 'text-ink-soft hover:text-accent hover:bg-white/60' }}"
                    >
                        Kamus Hukum
                    </a>
                    <a
                        href="{{ route('masyarakat.profil.edit', ['tab' => 'konsultasi-saya']) }}"
                        class="whitespace-nowrap rounded-full px-3 xl:px-4 py-2 text-sm font-semibold transition {{ request()->is('masyarakat/profil*') && request('tab') === 'konsultasi-saya' ? 'text-accent bg-accent-soft' : 'text-ink-soft hover:text-accent hover:bg-white/60' }}"
                    >
                        Konsultasi Saya
                    </a>
                    <a
                        href="{{ route('masyarakat.profil.edit', ['tab' => 'status-layanan']) }}"
                        class="whitespace-nowrap rounded-full px-3 xl:px-4 py-2 text-sm font-semibold transition {{ request()->is('masyarakat/profil*') && request('tab') === 'status-layanan' ? 'text-accent bg-accent-soft' : 'text-ink-soft hover:text-accent hover:bg-white/60' }}"
                    >
                        Status Layanan
                    </a>
                @endif
            @else
                {{-- Navigasi Tamu --}}
                <a
                    href="{{ route('advokat.index') }}"
                    class="rounded-full px-4 py-2 text-sm font-semibold transition {{ request()->routeIs('advokat.*') ? 'text-accent bg-accent-soft' : 'text-ink-soft hover:text-accent hover:bg-white/60' }}"
                >
                    Cari Advokat
                </a>
                <a
                    href="{{ route('kamus.index') }}"
                    class="rounded-full px-4 py-2 text-sm font-semibold transition {{ request()->routeIs('kamus.*') ? 'text-accent bg-accent-soft' : 'text-ink-soft hover:text-accent hover:bg-white/60' }}"
                >
                    Kamus Hukum
                </a>
                <a
                    href="{{ url('/pro-bono') }}"
                    class="rounded-full px-4 py-2 text-sm font-semibold transition {{ request()->is('pro-bono*') ? 'text-accent bg-accent-soft' : 'text-ink-soft hover:text-accent hover:bg-white/60' }}"
                >
                    Layanan Pro Bono
                </a>
            @endauth
        </div>

        {{-- Sisi Kanan: Status Pengguna --}}
        <div class="flex items-center gap-1.5 sm:gap-2 shrink-0">
            @auth
                {{-- Lonceng Notifikasi (LAW-9 & S15) --}}
                <div class="relative">
                    <button
                        type="button"
                        id="notif-bell-btn"
                        onclick="toggleNotifDropdown()"
                        aria-label="Notifikasi"
                        aria-expanded="false"
                        class="relative flex h-11 w-11 items-center justify-center rounded-full border border-line bg-paper text-ink transition hover:border-accent hover:text-accent cursor-pointer"
                    >
                        <svg class="h-5 w-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M14.857 17.082a23.848 23.848 0 0 0 5.454-1.31A8.967 8.967 0 0 1 18 9.75V9A6 6 0 0 0 6 9v.75a8.967 8.967 0 0 1-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 0 1-5.714 0m5.714 0a3 3 0 1 1-5.714 0" />
                        </svg>
                        @if(($unreadNotifikasiCount ?? 0) > 0)
                            <span data-notif-badge class="absolute -top-1 -right-1 flex h-5 min-w-5 items-center justify-center rounded-full bg-accent px-1 text-[10px] font-bold text-white">
                                {{ $unreadNotifikasiCount > 99 ? '99+' : $unreadNotifikasiCount }}
                            </span>
                        @else
                            <span data-notif-badge class="hidden absolute -top-1 -right-1 h-5 min-w-5 items-center justify-center rounded-full bg-accent px-1 text-[10px] font-bold text-white">0</span>
                        @endif
                    </button>

                    <div id="notif-dropdown" class="hidden fixed inset-x-3 top-[68px] sm:absolute sm:inset-x-auto sm:right-0 sm:top-auto sm:mt-2 sm:w-80 rounded-[20px] border border-line bg-paper p-3 shadow-xl z-50">
                        <div class="flex items-center justify-between border-b border-line pb-2 mb-2 px-1">
                            <span class="font-display text-sm font-bold text-ink">Notifikasi</span>
                            @if(($unreadNotifikasiCount ?? 0) > 0)
                                <form method="POST" action="{{ route('notifikasi.baca-semua') }}">
                                    @csrf
                                    <button type="submit" class="min-h-[36px] px-2 text-[11px] font-semibold text-accent hover:underline cursor-pointer">
                                        Tandai semua dibaca
                                    </button>
                                </form>
                            @endif
                        </div>

                        @if(($recentNotifikasi ?? collect())->isEmpty())
                            <p class="py-4 text-center text-xs text-ink-soft">Belum ada notifikasi.</p>
                        @else
                            <div class="space-y-1.5 max-h-72 overflow-y-auto">
                                @foreach($recentNotifikasi as $notif)
                                    @php $belum = ! $notif->sudahDibaca(); @endphp
                                    <form method="POST" action="{{ route('notifikasi.baca', $notif->id) }}">
                                        @csrf
                                        <button type="submit"
                                                class="w-full text-left rounded-[12px] p-2.5 transition cursor-pointer {{ $belum ? 'bg-accent-soft/45 hover:bg-accent-soft/70' : 'hover:bg-ivory' }}">
                                            <div class="flex items-start justify-between gap-2">
                                                <p class="text-xs font-bold text-ink line-clamp-1">{{ $notif->judul ?? 'Pemberitahuan' }}</p>
                                                @if($belum)
                                                    <span class="mt-1 h-2 w-2 rounded-full bg-accent shrink-0"></span>
                                                @endif
                                            </div>
                                            <p class="mt-0.5 text-[11px] text-ink-soft line-clamp-2">{{ $notif->isi }}</p>
                                            <p class="mt-1 text-[10px] text-ink-soft/80">{{ $notif->created_at?->diffForHumans() }}</p>
                                        </button>
                                    </form>
                                @endforeach
                            </div>
                        @endif

                        <div class="mt-2 border-t border-line pt-2 text-center">
                            <a href="{{ route('notifikasi.index') }}" class="inline-flex min-h-[40px] items-center text-xs font-semibold text-accent hover:underline">
                                Lihat semua notifikasi
                            </a>
                        </div>
                    </div>
                </div>

                <script>
                    function toggleNotifDropdown() {
                        const dd = document.getElementById('notif-dropdown');
                        const btn = document.getElementById('notif-bell-btn');
                        const hidden = dd.classList.toggle('hidden');
                        btn.setAttribute('aria-expanded', hidden ? 'false' : 'true');
                    }
                    document.addEventListener('click', function (e) {
                        const dd = document.getElementById('notif-dropdown');
                        const btn = document.getElementById('notif-bell-btn');
                        if (dd && btn && !dd.contains(e.target) && !btn.contains(e.target)) {
                            dd.classList.add('hidden');
                            btn.setAttribute('aria-expanded', 'false');
                        }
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

                @php
                    $namaUser = auth()->user()->nama ?? auth()->user()->name ?? 'Pengguna';
                    $bagianNama = preg_split('/\s+/', trim($namaUser)) ?: ['A', 'N'];
                    $inisialUser = mb_strtoupper(mb_substr($bagianNama[0] ?? 'A', 0, 1) . mb_substr($bagianNama[1] ?? 'N', 0, 1));
                @endphp
                <div class="flex items-center gap-1 sm:gap-2 rounded-full border border-neutral-300 bg-neutral-100 py-0.5 pr-1 pl-1 shadow-2xs shrink-0">
                    <a href="{{ route('profil.index') }}" class="flex min-h-[40px] items-center gap-2 hover:opacity-85 transition min-w-0 pl-0.5" title="Buka Profil Saya">
                        @if(auth()->user()->foto_profil)
                            <img src="{{ asset('storage/' . auth()->user()->foto_profil) }}" alt="{{ $namaUser }}" class="h-8 w-8 shrink-0 rounded-full object-cover">
                        @else
                            <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-accent text-xs font-bold text-white">
                                {{ $inisialUser }}
                            </div>
                        @endif
                        <div class="hidden text-left sm:block max-w-[140px] lg:max-w-[120px] xl:max-w-[170px]">
                            <p class="truncate text-xs font-bold text-neutral-950 leading-tight">{{ $namaUser }}</p>
                            <p class="mt-0.5 truncate text-[10px] font-extrabold uppercase tracking-wider {{ auth()->user()->role === 'admin' ? 'text-accent font-black' : (auth()->user()->role === 'advokat' ? 'text-amber-800' : 'text-ink-soft') }}">
                                {{ auth()->user()->role ?? 'masyarakat' }}
                            </p>
                        </div>
                    </a>

                    {{-- Tombol Logout / Keluar --}}
                    <form method="POST" action="{{ route('logout') }}" class="inline">
                        @csrf
                        <button
                            type="submit"
                            class="flex h-10 w-10 items-center justify-center rounded-full text-ink-soft transition hover:bg-accent-soft hover:text-accent cursor-pointer"
                            title="Keluar dari akun Konsulaw"
                            aria-label="Keluar / Logout"
                        >
                            <svg class="h-4.5 w-4.5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0 0 13.5 3h-6a2.25 2.25 0 0 0-2.25 2.25v13.5A2.25 2.25 0 0 0 7.5 21h6a2.25 2.25 0 0 0 2.25-2.25V15m3 0 3-3m0 0-3-3m3 3H9" />
                            </svg>
                        </button>
                    </form>
                </div>
            @else
                <div class="flex items-center gap-1.5 sm:gap-2">
                    <a
                        href="{{ route('login') }}"
                        class="inline-flex min-h-[44px] items-center whitespace-nowrap rounded-full border border-line bg-paper px-3 sm:px-4 text-xs sm:text-sm font-semibold text-ink transition hover:border-accent hover:text-accent"
                    >
                        Masuk
                    </a>
                    <a
                        href="{{ route('register') }}"
                        class="inline-flex min-h-[44px] items-center whitespace-nowrap rounded-full bg-accent px-3.5 sm:px-4.5 text-xs sm:text-sm font-bold text-white shadow-btn transition hover:bg-accent-dark"
                    >
                        Daftar Akun
                    </a>
                </div>
            @endauth
        </div>
    </nav>
</header>
