@extends('layouts.warga')

@section('content')
    @php
        $hasFilter = request()->filled('q')
            || request()->filled('wilayah')
            || (request()->filled('bidang') && request('bidang') !== 'semua')
            || request()->filled('rating_min')
            || request()->boolean('pro_bono')
            || request()->boolean('tersedia')
            || (request()->filled('urutkan') && request('urutkan') !== 'terbaru');
    @endphp

    {{-- Header Halaman Direktori & Pencarian (Polos Ivory sesuai baselineui.md) --}}
    <section class="border-b border-line bg-ivory pt-8 pb-8 sm:pt-12 sm:pb-10">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="flex flex-col gap-5 md:flex-row md:items-end md:justify-between">
                <div class="max-w-2xl">
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-accent-soft px-3.5 py-1 text-xs font-bold text-accent-dark">
                        Direktori Advokat Terverifikasi
                    </span>
                    <h1 class="mt-3 font-display text-3xl font-bold tracking-tight text-ink sm:text-4xl leading-tight">
                        Pencarian &amp; Direktori Lengkap Advokat
                    </h1>
                    <p class="mt-2 text-sm sm:text-base text-ink-soft leading-relaxed">
                        Temukan praktisi hukum berlisensi sesuai wilayah praktik, bidang keahlian, rating klien, serta ketersediaan layanan reguler maupun <em>pro bono</em>.
                    </p>
                </div>

                {{-- Ringkasan Dinamis dari Database --}}
                <div class="flex flex-wrap items-center gap-3 shrink-0">
                    <div class="rounded-[14px] border border-line bg-paper px-4 py-2.5 shadow-card">
                        <span class="block text-[11px] font-semibold uppercase tracking-wider text-ink-soft">Advokat Terverifikasi</span>
                        <span class="font-display text-xl font-bold text-ink">{{ $totalTerverifikasi }}</span>
                    </div>
                    <div class="rounded-[14px] border border-line bg-paper px-4 py-2.5 shadow-card">
                        <span class="block text-[11px] font-semibold uppercase tracking-wider text-ink-soft">Buka Pro Bono</span>
                        <span class="font-display text-xl font-bold text-accent">{{ $totalProBonoTersedia }}</span>
                    </div>
                </div>
            </div>

            {{-- Bilah Pencarian Cepat Kata Kunci --}}
            <form action="{{ route('advokat.index') }}" method="GET" class="mt-6">
                {{-- Pertahankan filter lain saat submit dari kotak pencarian --}}
                @foreach (['wilayah', 'bidang', 'rating_min', 'urutkan'] as $param)
                    @if (request()->filled($param))
                        <input type="hidden" name="{{ $param }}" value="{{ request($param) }}">
                    @endif
                @endforeach
                @if (request()->boolean('pro_bono'))
                    <input type="hidden" name="pro_bono" value="1">
                @endif
                @if (request()->boolean('tersedia'))
                    <input type="hidden" name="tersedia" value="1">
                @endif

                <div class="flex flex-col gap-3 sm:flex-row">
                    <div class="relative flex-1">
                        <label for="search-advokat" class="sr-only">Cari nama advokat, bidang keahlian, atau wilayah</label>
                        <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-4 text-ink-soft">
                            <svg class="h-5 w-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z" />
                            </svg>
                        </span>
                        <input
                            id="search-advokat"
                            type="search"
                            name="q"
                            value="{{ request('q') }}"
                            placeholder="Cari nama advokat, bidang (mis. pertanahan, waris), atau kota..."
                            class="w-full min-h-[48px] rounded-[14px] border border-line bg-paper pl-11 pr-4 text-sm text-ink placeholder:text-ink-soft/70 focus:border-accent focus:outline-none focus:ring-3 focus:ring-accent-soft"
                        >
                    </div>
                    <button
                        type="submit"
                        class="min-h-[48px] rounded-full bg-accent px-7 text-sm font-bold text-white shadow-btn transition hover:bg-accent-dark active:scale-95 cursor-pointer shrink-0"
                    >
                        Cari Advokat
                    </button>
                </div>
            </form>
        </div>
    </section>

    {{-- Konten Utama: Panel Filter Kiri (Desktop) + Grid Hasil (Kanan) sesuai Proposal Bab 4.5.2 --}}
    <section class="py-8 sm:py-12 pb-24 md:pb-16">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            {{-- Tombol Toggle Filter di Mobile --}}
            <div class="mb-5 flex items-center justify-between gap-3 lg:hidden">
                <button
                    type="button"
                    aria-expanded="false"
                    aria-controls="panel-filter-direktori"
                    onclick="const panel = document.getElementById('panel-filter-direktori'); const expanded = this.getAttribute('aria-expanded') === 'true'; panel.classList.toggle('hidden', expanded); this.setAttribute('aria-expanded', String(!expanded));"
                    class="inline-flex min-h-[44px] items-center gap-2 rounded-full border border-line bg-paper px-4 py-2 text-xs font-bold text-ink shadow-card hover:border-accent cursor-pointer"
                >
                    <svg class="h-4 w-4 text-accent" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 6h9.75M10.5 6a1.5 1.5 0 1 1-3 0m3 0a1.5 1.5 0 1 0-3 0M3.75 6H7.5m3 12h9.75m-9.75 0a1.5 1.5 0 0 1-3 0m3 0a1.5 1.5 0 0 0-3 0m-3.75 0H7.5m9-6h3.75m-3.75 0a1.5 1.5 0 0 1-3 0m3 0a1.5 1.5 0 0 0-3 0m-9.75 0h9.75" />
                    </svg>
                    <span>Filter Pencarian</span>
                </button>

                @if ($hasFilter)
                    <a
                        href="{{ route('advokat.index') }}"
                        class="inline-flex min-h-[44px] items-center px-2 text-xs font-semibold text-accent hover:text-accent-dark underline underline-offset-2"
                    >
                        Reset filter
                    </a>
                @endif
            </div>

            <div class="grid grid-cols-1 gap-8 lg:grid-cols-12">
                {{-- PANEL FILTER SISI KIRI (Mockup 4.5.2) --}}
                <aside
                    id="panel-filter-direktori"
                    class="hidden lg:block lg:col-span-3"
                    aria-label="Panel Filter Advokat"
                >
                    <form
                        action="{{ route('advokat.index') }}"
                        method="GET"
                        class="rounded-[20px] border border-line bg-paper p-5 shadow-card space-y-5 lg:sticky lg:top-24"
                    >
                        @if (request()->filled('q'))
                            <input type="hidden" name="q" value="{{ request('q') }}">
                        @endif

                        <div class="flex items-center justify-between border-b border-line pb-3">
                            <h2 class="font-display text-lg font-semibold text-ink">
                                Saring Advokat
                            </h2>
                            @if ($hasFilter)
                                <a
                                    href="{{ route('advokat.index') }}"
                                    class="text-xs font-semibold text-accent hover:text-accent-dark"
                                >
                                    Reset
                                </a>
                            @endif
                        </div>

                        {{-- Filter Wilayah Praktik --}}
                        <div>
                            <label for="filter-wilayah" class="block text-xs font-semibold text-ink mb-1.5">
                                Wilayah Praktik
                            </label>
                            <select
                                id="filter-wilayah"
                                name="wilayah"
                                class="w-full min-h-[44px] rounded-[14px] border border-line bg-ivory/60 px-3.5 text-xs font-medium text-ink focus:border-accent focus:outline-none focus:ring-3 focus:ring-accent-soft"
                            >
                                <option value="">Semua Wilayah</option>
                                @foreach ($wilayahList as $w)
                                    <option value="{{ $w->nama }}" {{ request('wilayah') == $w->nama || request('wilayah') == (string) $w->id ? 'selected' : '' }}>
                                        {{ $w->nama }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        {{-- Filter Bidang Keahlian --}}
                        <div>
                            <label for="filter-bidang" class="block text-xs font-semibold text-ink mb-1.5">
                                Bidang Keahlian
                            </label>
                            <select
                                id="filter-bidang"
                                name="bidang"
                                class="w-full min-h-[44px] rounded-[14px] border border-line bg-ivory/60 px-3.5 text-xs font-medium text-ink focus:border-accent focus:outline-none focus:ring-3 focus:ring-accent-soft"
                            >
                                <option value="">Semua Bidang Hukum</option>
                                @foreach ($bidangHukumList as $b)
                                    <option value="{{ $b->nama }}" {{ request('bidang') == $b->nama || request('bidang') == (string) $b->id ? 'selected' : '' }}>
                                        {{ $b->nama }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        {{-- Filter Rating Minimum --}}
                        <div>
                            <label for="filter-rating" class="block text-xs font-semibold text-ink mb-1.5">
                                Rating Minimum
                            </label>
                            <select
                                id="filter-rating"
                                name="rating_min"
                                class="w-full min-h-[44px] rounded-[14px] border border-line bg-ivory/60 px-3.5 text-xs font-medium text-ink focus:border-accent focus:outline-none focus:ring-3 focus:ring-accent-soft"
                            >
                                <option value="">Semua Rating</option>
                                <option value="4" {{ request('rating_min') === '4' ? 'selected' : '' }}>4.0 ke atas</option>
                                <option value="4.5" {{ request('rating_min') === '4.5' ? 'selected' : '' }}>4.5 ke atas</option>
                                <option value="4.8" {{ request('rating_min') === '4.8' ? 'selected' : '' }}>4.8 ke atas</option>
                            </select>
                        </div>

                        {{-- Filter Ketersediaan Layanan & Kuota Pro Bono --}}
                        <div class="space-y-2.5 border-t border-line pt-4">
                            <span class="block text-xs font-semibold text-ink">Ketersediaan Layanan</span>

                            <label class="flex items-start gap-2.5 rounded-[14px] border border-line bg-ivory/40 p-3 cursor-pointer hover:border-accent transition">
                                <input
                                    type="checkbox"
                                    name="pro_bono"
                                    value="1"
                                    {{ request()->boolean('pro_bono') ? 'checked' : '' }}
                                    class="mt-0.5 h-4 w-4 rounded border-line text-accent focus:ring-accent-soft"
                                >
                                <span class="text-xs leading-snug text-ink">
                                    <strong class="block font-semibold">Kuota Pro Bono Tersedia</strong>
                                    <span class="text-ink-soft">Hanya tampilkan advokat dengan kuota gratis bulan ini</span>
                                </span>
                            </label>

                            <label class="flex items-start gap-2.5 rounded-[14px] border border-line bg-ivory/40 p-3 cursor-pointer hover:border-accent transition">
                                <input
                                    type="checkbox"
                                    name="tersedia"
                                    value="1"
                                    {{ request()->boolean('tersedia') ? 'checked' : '' }}
                                    class="mt-0.5 h-4 w-4 rounded border-line text-accent focus:ring-accent-soft"
                                >
                                <span class="text-xs leading-snug text-ink">
                                    <strong class="block font-semibold">Sedang Buka Konsultasi</strong>
                                    <span class="text-ink-soft">Sembunyikan advokat yang berstatus tutup</span>
                                </span>
                            </label>
                        </div>

                        {{-- Urutkan Hasil --}}
                        <div class="border-t border-line pt-4">
                            <label for="filter-urutkan" class="block text-xs font-semibold text-ink mb-1.5">
                                Urutkan Berdasarkan
                            </label>
                            <select
                                id="filter-urutkan"
                                name="urutkan"
                                class="w-full min-h-[44px] rounded-[14px] border border-line bg-ivory/60 px-3.5 text-xs font-medium text-ink focus:border-accent focus:outline-none focus:ring-3 focus:ring-accent-soft"
                            >
                                <option value="terbaru" {{ request('urutkan', 'terbaru') === 'terbaru' ? 'selected' : '' }}>Tersedia &amp; Terbaru</option>
                                <option value="rating_tertinggi" {{ request('urutkan') === 'rating_tertinggi' ? 'selected' : '' }}>Rating Tertinggi</option>
                                <option value="tarif_terendah" {{ request('urutkan') === 'tarif_terendah' ? 'selected' : '' }}>Tarif Terendah</option>
                                <option value="tarif_tertinggi" {{ request('urutkan') === 'tarif_tertinggi' ? 'selected' : '' }}>Tarif Tertinggi</option>
                                <option value="pro_bono_terbanyak" {{ request('urutkan') === 'pro_bono_terbanyak' ? 'selected' : '' }}>Kuota Pro Bono Terbanyak</option>
                            </select>
                        </div>

                        <div class="pt-1 flex flex-col gap-2">
                            <button
                                type="submit"
                                class="w-full min-h-[44px] rounded-full bg-accent px-5 py-2.5 text-xs font-bold text-white shadow-btn transition hover:bg-accent-dark cursor-pointer"
                            >
                                Terapkan Filter
                            </button>
                            @if ($hasFilter)
                                <a
                                    href="{{ route('advokat.index') }}"
                                    class="w-full min-h-[40px] inline-flex items-center justify-center rounded-full border border-line bg-paper px-4 py-2 text-xs font-semibold text-ink-soft hover:text-ink transition"
                                >
                                    Reset Semua Filter
                                </a>
                            @endif
                        </div>
                    </form>
                </aside>

                {{-- KOLOM KANAN: RINGKASAN HASIL, CHIP FILTER AKTIF & GRID KARTU --}}
                <div class="lg:col-span-9">
                    <div class="mb-5 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                        <div>
                            @if ($advokatList->count() > 0)
                                <p class="text-xs sm:text-sm text-ink-soft">
                                    Menampilkan <strong class="text-ink">{{ $advokatList->firstItem() }}&ndash;{{ $advokatList->lastItem() }}</strong> dari <strong class="text-ink">{{ $advokatList->total() }}</strong> advokat terverifikasi
                                </p>
                            @else
                                <p class="text-xs sm:text-sm text-ink-soft">
                                    Ditemukan <strong class="text-ink">0</strong> advokat
                                </p>
                            @endif
                        </div>

                        {{-- Chip Filter Aktif --}}
                        @if ($hasFilter)
                            <div class="flex flex-wrap items-center gap-1.5">
                                @if (request()->filled('q'))
                                    <a
                                        href="{{ route('advokat.index', request()->except(['q', 'page'])) }}"
                                        class="inline-flex items-center gap-1 rounded-full bg-accent-soft px-3 py-1 text-[11px] font-semibold text-accent-dark hover:bg-accent hover:text-white transition"
                                    >
                                        <span>Kata kunci: "{{ request('q') }}"</span>
                                        <span aria-hidden="true">&times;</span>
                                    </a>
                                @endif
                                @if (request()->filled('wilayah'))
                                    <a
                                        href="{{ route('advokat.index', request()->except(['wilayah', 'page'])) }}"
                                        class="inline-flex items-center gap-1 rounded-full bg-accent-soft px-3 py-1 text-[11px] font-semibold text-accent-dark hover:bg-accent hover:text-white transition"
                                    >
                                        <span>Wilayah: {{ request('wilayah') }}</span>
                                        <span aria-hidden="true">&times;</span>
                                    </a>
                                @endif
                                @if (request()->filled('bidang') && request('bidang') !== 'semua')
                                    <a
                                        href="{{ route('advokat.index', request()->except(['bidang', 'page'])) }}"
                                        class="inline-flex items-center gap-1 rounded-full bg-accent-soft px-3 py-1 text-[11px] font-semibold text-accent-dark hover:bg-accent hover:text-white transition"
                                    >
                                        <span>Bidang: {{ request('bidang') }}</span>
                                        <span aria-hidden="true">&times;</span>
                                    </a>
                                @endif
                                @if (request()->filled('rating_min'))
                                    <a
                                        href="{{ route('advokat.index', request()->except(['rating_min', 'page'])) }}"
                                        class="inline-flex items-center gap-1 rounded-full bg-accent-soft px-3 py-1 text-[11px] font-semibold text-accent-dark hover:bg-accent hover:text-white transition"
                                    >
                                        <span>Rating &ge; {{ request('rating_min') }}</span>
                                        <span aria-hidden="true">&times;</span>
                                    </a>
                                @endif
                                @if (request()->boolean('pro_bono'))
                                    <a
                                        href="{{ route('advokat.index', request()->except(['pro_bono', 'page'])) }}"
                                        class="inline-flex items-center gap-1 rounded-full bg-accent-soft px-3 py-1 text-[11px] font-semibold text-accent-dark hover:bg-accent hover:text-white transition"
                                    >
                                        <span>Pro Bono Tersedia</span>
                                        <span aria-hidden="true">&times;</span>
                                    </a>
                                @endif
                                @if (request()->boolean('tersedia'))
                                    <a
                                        href="{{ route('advokat.index', request()->except(['tersedia', 'page'])) }}"
                                        class="inline-flex items-center gap-1 rounded-full bg-accent-soft px-3 py-1 text-[11px] font-semibold text-accent-dark hover:bg-accent hover:text-white transition"
                                    >
                                        <span>Sedang Buka</span>
                                        <span aria-hidden="true">&times;</span>
                                    </a>
                                @endif
                            </div>
                        @endif
                    </div>

                    {{-- Skeleton Loading Kartu Advokat (tampil saat filter disubmit — baselineui.md §7) --}}
                    <div id="direktori-skeleton-advokat" class="hidden">
                        <x-skeleton variant="card-advokat" :count="3" />
                    </div>

                    <div id="direktori-daftar-advokat">
                        @if ($advokatList->count() > 0)
                            <div class="grid grid-cols-1 gap-6 md:grid-cols-2 xl:grid-cols-3">
                                @foreach ($advokatList as $advokat)
                                    <x-advokat-card :advokat="$advokat" />
                                @endforeach
                            </div>

                            @if ($advokatList->hasPages())
                                <div class="mt-10 border-t border-line pt-6">
                                    {{ $advokatList->links() }}
                                </div>
                            @endif
                        @else
                            <div class="mx-auto max-w-md rounded-[20px] border border-line bg-paper p-10 text-center shadow-card">
                                <div class="mx-auto mb-3 flex h-12 w-12 items-center justify-center rounded-full bg-accent-soft text-accent">
                                    <svg class="h-6 w-6" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z" />
                                    </svg>
                                </div>
                                @if ($hasFilter)
                                    <h2 class="font-display text-lg font-semibold text-ink">Tidak ada advokat yang sesuai</h2>
                                    <p class="mt-1.5 text-xs sm:text-sm text-ink-soft leading-relaxed">
                                        Coba ubah kata kunci pencarian, perluas pilihan wilayah, atau atur ulang filter yang sedang aktif.
                                    </p>
                                    <div class="mt-5">
                                        <a
                                            href="{{ route('advokat.index') }}"
                                            class="inline-flex items-center rounded-full bg-accent px-6 py-2.5 text-xs sm:text-sm font-bold text-white shadow-btn transition hover:bg-accent-dark"
                                        >
                                            Reset Filter
                                        </a>
                                    </div>
                                @else
                                    <h2 class="font-display text-lg font-semibold text-ink">Belum ada advokat terverifikasi</h2>
                                    <p class="mt-1.5 text-xs sm:text-sm text-ink-soft leading-relaxed">
                                        Saat ini belum ada praktisi hukum yang selesai diverifikasi dan tampil di direktori publik.
                                    </p>
                                    <div class="mt-5">
                                        <a
                                            href="{{ route('home') }}"
                                            class="inline-flex items-center rounded-full bg-accent px-6 py-2.5 text-xs sm:text-sm font-bold text-white shadow-btn transition hover:bg-accent-dark"
                                        >
                                            Kembali ke Beranda
                                        </a>
                                    </div>
                                @endif
                            </div>
                        @endif
                    </div>

                    <script>
                        document.addEventListener('DOMContentLoaded', function () {
                            const skeleton = document.getElementById('direktori-skeleton-advokat');
                            const daftar = document.getElementById('direktori-daftar-advokat');
                            document.querySelectorAll('form[action="{{ route('advokat.index') }}"]').forEach(function (f) {
                                f.addEventListener('submit', function () {
                                    if (skeleton && daftar) {
                                        daftar.classList.add('hidden');
                                        skeleton.classList.remove('hidden');
                                    }
                                });
                            });
                        });
                    </script>
                </div>
            </div>
        </div>
    </section>
@endsection
