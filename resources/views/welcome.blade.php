@extends('layouts.warga')

@section('content')
    {{-- Alert Notifikasi Sukses / Pesan Status --}}
    @if (session('success'))
        <div class="mx-auto max-w-7xl px-4 pt-4 sm:px-6 lg:px-8">
            <div class="rounded-[14px] border border-emerald-200 bg-emerald-50 p-4 text-sm text-success flex items-center gap-3">
                <svg class="h-5 w-5 text-success shrink-0" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                </svg>
                <span class="font-medium">{{ session('success') }}</span>
            </div>
        </div>
    @endif

    {{-- 1. HEADER + FILTER AREA DENGAN HEADER-GLOW SESUAI baselineui.md --}}
    <section class="header-glow pt-8 pb-10 sm:pt-12 sm:pb-14 border-b border-line">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            {{-- Judul 1 Baris dengan Aksen Vermilion Italic (.em) & Tombol Utama CTA (B4A.1) --}}
            <div class="flex flex-col md:flex-row md:items-end md:justify-between gap-4">
                <div class="max-w-2xl">
                    <h1 class="font-display text-3xl font-bold tracking-tight text-ink sm:text-4xl lg:text-5xl leading-tight">
                        Cari advokat sesuai <span class="em">kasus</span> Anda
                    </h1>
                    <p class="mt-2 text-sm sm:text-base text-ink-soft">
                        Daftar Advokat Terverifikasi yang siap memberikan konsultasi awal dan pendampingan hukum terpercaya.
                    </p>
                </div>

                {{-- Tombol Utama Besar: "Ajukan Konsultasi" (CTA paling menonjol - B4A.1) --}}
                <div class="shrink-0">
                    <a
                        href="{{ route('konsultasi.create') }}"
                        class="inline-flex w-full sm:w-auto min-h-[48px] items-center justify-center gap-2 rounded-full bg-accent hover:bg-accent-dark px-6 py-3 text-sm font-bold text-white shadow-btn transition hover:-translate-y-0.5 active:scale-95"
                    >
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                        </svg>
                        Ajukan Konsultasi
                    </a>
                </div>
            </div>

            {{-- Form Filter Kasus & Kebutuhan (LAW-13 & LAW-30) --}}
            <form action="{{ route('home') }}" method="GET" class="mt-6 space-y-4">
                @if (request()->filled('bidang') && request('bidang') !== 'semua')
                    <input type="hidden" name="bidang" value="{{ request('bidang') }}">
                @endif

                {{-- Kolom Pencarian Kata Kunci (q) --}}
                <div class="flex flex-col gap-2.5 sm:flex-row">
                    <div class="relative flex-1">
                        <label for="beranda-input-q" class="sr-only">Cari advokat atau kata kunci masalah hukum</label>
                        <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-4 text-ink-soft">
                            <svg class="h-5 w-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z" />
                            </svg>
                        </span>
                        <input
                            id="beranda-input-q"
                            type="search"
                            name="q"
                            value="{{ request('q') }}"
                            placeholder="Contoh: sengketa batas sawah, waris, PHK, atau nama advokat..."
                            class="w-full min-h-[48px] rounded-[14px] border border-line bg-paper pl-11 pr-4 text-sm text-ink placeholder:text-ink-soft/75 focus:border-accent focus:outline-none focus:ring-3 focus:ring-accent-soft"
                        >
                    </div>
                    <button
                        type="submit"
                        class="min-h-[48px] rounded-full bg-accent px-6 text-sm font-bold text-white shadow-btn transition hover:bg-accent-dark active:scale-95 cursor-pointer shrink-0"
                    >
                        Cari
                    </button>
                </div>

                {{-- Chip Kata Kunci Populer --}}
                @php
                    $daftarKataKunci = $kataKunciPopuler ?? ['Sengketa tanah', 'Waris', 'PHK', 'Perdata', 'Pidana', 'UMKM'];
                    $qAktif = trim((string) request('q', ''));
                @endphp
                <div class="flex flex-wrap items-center gap-2">
                    <span class="text-xs font-semibold text-ink-soft">Kata kunci populer:</span>
                    @foreach ($daftarKataKunci as $kata)
                        @php $chipAktif = mb_strtolower($qAktif) === mb_strtolower($kata); @endphp
                        <a
                            href="{{ route('home', array_merge(request()->query(), ['q' => $chipAktif ? null : $kata])) }}"
                            class="inline-flex min-h-[34px] items-center rounded-full px-3 py-1 text-xs font-semibold transition {{ $chipAktif ? 'bg-accent text-white shadow-btn' : 'border border-line bg-paper/90 text-ink hover:border-accent hover:text-accent' }}"
                        >
                            {{ $kata }}
                        </a>
                    @endforeach
                </div>

                {{-- Chip Filter Kasus (Scroll Horizontal) --}}
                @php
                    $bidangAktif = request('bidang', 'semua');
                    $daftarBidang = collect([
                        (object)['nama' => 'semua', 'label' => 'Semua Kasus'],
                    ]);

                    if (isset($bidangHukumList) && $bidangHukumList->isNotEmpty()) {
                        foreach ($bidangHukumList as $b) {
                            $daftarBidang->push((object)['nama' => $b->nama, 'label' => $b->nama]);
                        }
                    } else {
                        $daftarBidang->push((object)['nama' => 'Sengketa Tanah & Desa', 'label' => 'Tanah & Desa']);
                        $daftarBidang->push((object)['nama' => 'Hukum Keluarga & Waris', 'label' => 'Keluarga & Waris']);
                        $daftarBidang->push((object)['nama' => 'Ketenagakerjaan', 'label' => 'Kerja']);
                        $daftarBidang->push((object)['nama' => 'Hukum Pidana', 'label' => 'Pidana']);
                        $daftarBidang->push((object)['nama' => 'Bisnis & UMKM', 'label' => 'Bisnis & UMKM']);
                    }
                @endphp

                <div class="flex items-center gap-2 overflow-x-auto pb-2 scrollbar-none">
                    @foreach ($daftarBidang as $item)
                        @php
                            $isAktif = ($bidangAktif === $item->nama) || ($bidangAktif === 'semua' && $item->nama === 'semua');
                        @endphp
                        <a
                            href="{{ route('home', array_merge(request()->query(), ['bidang' => $item->nama === 'semua' ? null : $item->nama])) }}"
                            class="shrink-0 rounded-full px-4 py-2 text-xs sm:text-sm font-semibold transition {{ $isAktif ? 'bg-accent text-white shadow-btn' : 'bg-paper border border-line text-ink hover:border-accent' }}"
                        >
                            {{ $item->label }}
                        </a>
                    @endforeach
                </div>

                {{-- Baris Filter Tambahan: Wilayah, Pro Bono, Urutkan --}}
                <div class="flex flex-wrap items-center gap-2.5 sm:gap-3 pt-1">
                    {{-- Filter Wilayah --}}
                    <div class="relative max-w-full">
                        <label for="beranda-filter-wilayah" class="sr-only">Filter Wilayah</label>
                        <select
                            id="beranda-filter-wilayah"
                            name="wilayah"
                            onchange="this.form.submit()"
                            class="min-h-[44px] max-w-full rounded-full border border-line bg-paper px-4 py-2 pr-9 text-xs font-semibold text-ink appearance-none focus:outline-none focus:border-accent focus:ring-2 focus:ring-accent-soft cursor-pointer"
                        >
                            <option value="">Semua Wilayah</option>
                            @if (isset($wilayahList) && $wilayahList->isNotEmpty())
                                @foreach ($wilayahList as $w)
                                    <option value="{{ $w->nama }}" {{ request('wilayah') == $w->nama ? 'selected' : '' }}>
                                        {{ $w->nama }}
                                    </option>
                                @endforeach
                            @else
                                <option value="Bandung" {{ request('wilayah') == 'Bandung' ? 'selected' : '' }}>Bandung</option>
                                <option value="Jakarta" {{ request('wilayah') == 'Jakarta' ? 'selected' : '' }}>Jakarta</option>
                                <option value="Surabaya" {{ request('wilayah') == 'Surabaya' ? 'selected' : '' }}>Surabaya</option>
                            @endif
                        </select>
                        <span class="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-3 text-ink-soft">
                            <svg class="h-3.5 w-3.5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5" />
                            </svg>
                        </span>
                    </div>

                    {{-- Toggle Pro Bono --}}
                    <label class="inline-flex min-h-[44px] items-center gap-2 rounded-full border border-line bg-paper px-4 py-2 text-xs font-semibold text-ink cursor-pointer hover:border-accent">
                        <input
                            type="checkbox"
                            name="pro_bono"
                            value="1"
                            {{ request()->boolean('pro_bono') ? 'checked' : '' }}
                            onchange="this.form.submit()"
                            class="h-4 w-4 rounded border-line text-accent focus:ring-accent-soft"
                        >
                        <span>Pro bono tersedia</span>
                    </label>

                    {{-- Urutkan --}}
                    <div class="relative max-w-full">
                        <label for="beranda-filter-urutkan" class="sr-only">Urutkan Advokat</label>
                        <select
                            id="beranda-filter-urutkan"
                            name="urutkan"
                            onchange="this.form.submit()"
                            class="min-h-[44px] max-w-full rounded-full border border-line bg-paper px-4 py-2 pr-9 text-xs font-semibold text-ink appearance-none focus:outline-none focus:border-accent focus:ring-2 focus:ring-accent-soft cursor-pointer"
                        >
                            <option value="terbaru" {{ request('urutkan') == 'terbaru' ? 'selected' : '' }}>Terbaru</option>
                            <option value="tarif_terendah" {{ request('urutkan') == 'tarif_terendah' ? 'selected' : '' }}>Tarif Terendah</option>
                            <option value="tarif_tertinggi" {{ request('urutkan') == 'tarif_tertinggi' ? 'selected' : '' }}>Tarif Tertinggi</option>
                        </select>
                        <span class="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-3 text-ink-soft">
                            <svg class="h-3.5 w-3.5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5" />
                            </svg>
                        </span>
                    </div>

                    @if (request()->hasAny(['q', 'bidang', 'wilayah', 'pro_bono', 'urutkan']))
                        <a
                            href="{{ route('home') }}"
                            class="inline-flex min-h-[44px] items-center rounded-full border border-line bg-ivory px-4 py-2 text-xs font-semibold text-ink-soft hover:text-accent transition"
                        >
                            Reset filter
                        </a>
                    @endif
                </div>
            </form>
        </div>
    </section>

    {{-- 2. DAFTAR CARD ADVOKAT SESUAI baselineui.md --}}
    <section class="py-10 sm:py-14">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            @if (isset($advokatList) && $advokatList->count() > 0)
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                    @foreach ($advokatList as $advokat)
                        <x-advokat-card :advokat="$advokat" />
                    @endforeach
                </div>
            @else
                <div class="rounded-[20px] border border-line bg-paper p-10 text-center max-w-md mx-auto shadow-card">
                    <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-accent-soft text-accent mb-3">
                        <svg class="h-6 w-6" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z" />
                        </svg>
                    </div>
                    <h3 class="font-display font-semibold text-base text-ink">Belum ada advokat untuk kasus ini</h3>
                    <p class="text-xs text-ink-soft mt-1">Silakan sesuaikan pilihan kasus atau reset filter pencarian Anda.</p>
                    <div class="mt-4">
                        <a href="{{ route('home') }}" class="inline-flex rounded-full border border-line bg-ivory px-4 py-2 text-xs font-semibold text-ink hover:border-accent">
                            Reset filter
                        </a>
                    </div>
                </div>
            @endif

            {{-- Banner Informasi Verifikasi Pro Bono (LAW-30 / Mockup 4.5.1) --}}
            <div class="mt-10 rounded-[20px] border border-line bg-paper p-6 sm:p-8 shadow-card">
                <div class="flex flex-col gap-5 md:flex-row md:items-center md:justify-between">
                    <div class="max-w-2xl">
                        <span class="inline-flex items-center gap-1.5 rounded-full bg-accent-soft px-3.5 py-1 text-xs font-bold text-accent-dark">
                            <svg class="h-3.5 w-3.5 text-accent shrink-0" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M21 8.25c0-2.485-2.099-4.5-4.688-4.5-1.935 0-3.597 1.126-4.312 2.733-.715-1.607-2.377-2.733-4.313-2.733C5.1 3.75 3 5.765 3 8.25c0 7.22 9 12 9 12s9-4.78 9-12Z" />
                            </svg>
                            <span>Layanan Bantuan Hukum Gratis (Pro Bono)</span>
                        </span>
                        <h2 class="mt-3 font-display text-xl sm:text-2xl font-bold text-ink">
                            Membutuhkan konsultasi hukum tanpa biaya?
                        </h2>
                        <p class="mt-1.5 text-xs sm:text-sm text-ink-soft leading-relaxed">
                            Masyarakat kurang mampu dapat mengajukan verifikasi status ekonomi dengan mengunggah dokumen pendukung untuk mengakses kuota konsultasi <em>pro bono</em> bulanan dari advokat terverifikasi.
                        </p>
                    </div>
                    <div class="shrink-0">
                        <a
                            href="{{ route('pro-bono.create') }}"
                            class="inline-flex w-full md:w-auto min-h-[48px] items-center justify-center gap-2 rounded-full border border-accent bg-accent-soft/50 px-6 py-3 text-xs sm:text-sm font-bold text-accent-dark transition hover:bg-accent hover:text-white"
                        >
                            <span>Ajukan Verifikasi Pro Bono</span>
                            <svg class="h-4 w-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5 21 12m0 0-7.5 7.5M21 12H3" />
                            </svg>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- 3. PANDUAN SINGKAT WARGA (3 LANGKAH BESAR) SESUAI baselineui.md --}}
    <section class="py-12 sm:py-16 border-t border-line bg-paper">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="flex flex-col md:flex-row md:items-end justify-between gap-4 mb-10">
                <div>
                    <span class="text-xs font-bold uppercase tracking-wider text-accent">Langkah Praktis</span>
                    <h2 class="mt-1 font-display text-2xl sm:text-3xl font-bold text-ink">
                        Panduan singkat warga
                    </h2>
                </div>
                <div>
                    <a href="{{ route('kamus.index') }}" class="inline-flex items-center gap-1.5 text-xs sm:text-sm font-semibold text-accent hover:text-accent-dark transition">
                        <span>Lihat Kamus Hukum</span>
                        <svg class="h-4 w-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5 21 12m0 0-7.5 7.5M21 12H3" />
                        </svg>
                    </a>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
                {{-- Langkah 01 --}}
                <div class="border-t border-line pt-5">
                    <span class="font-display text-4xl sm:text-5xl font-bold text-accent">01</span>
                    <h3 class="mt-3 font-display text-base sm:text-lg font-bold text-ink">
                        Pilih advokat sesuai kasus
                    </h3>
                    <p class="mt-1.5 text-xs sm:text-sm text-ink-soft leading-relaxed">
                        Cari praktisi hukum berlisensi resmi berdasarkan keahlian perkara dan wilayah tempat tinggal Anda.
                    </p>
                </div>

                {{-- Langkah 02 --}}
                <div class="border-t border-line pt-5">
                    <span class="font-display text-4xl sm:text-5xl font-bold text-accent">02</span>
                    <h3 class="mt-3 font-display text-base sm:text-lg font-bold text-ink">
                        Ajukan konsultasi awal
                    </h3>
                    <p class="mt-1.5 text-xs sm:text-sm text-ink-soft leading-relaxed">
                        Kirimkan ringkasan kronologi masalah hukum Anda secara tertib, baik melalui jalur reguler maupun pro bono.
                    </p>
                </div>

                {{-- Langkah 03 --}}
                <div class="border-t border-line pt-5">
                    <span class="font-display text-4xl sm:text-5xl font-bold text-accent">03</span>
                    <h3 class="mt-3 font-display text-base sm:text-lg font-bold text-ink">
                        Mulai chat setelah disetujui
                    </h3>
                    <p class="mt-1.5 text-xs sm:text-sm text-ink-soft leading-relaxed">
                        Lakukan komunikasi konsultasi awal dua arah secara privat langsung dengan advokat terkait.
                    </p>
                </div>
            </div>
        </div>
    </section>

    {{-- 4. TENTANG KONSULAW (RINGKAS) SESUAI baselineui.md --}}
    <section class="py-10 sm:py-12 border-t border-line bg-ivory">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="max-w-3xl">
                <p class="text-sm sm:text-base text-ink leading-relaxed">
                    <strong>Konsulaw</strong> menghubungkan warga dengan advokat terverifikasi. Informasi di sini bersifat edukasi dan bukan pengganti konsultasi advokat.
                </p>
            </div>
        </div>
    </section>

    {{-- INFORMASI BATASAN LAYANAN (PBI-08 & Bab 1.3 Proposal) --}}
    @include('components.scope-limitations')

@endsection
