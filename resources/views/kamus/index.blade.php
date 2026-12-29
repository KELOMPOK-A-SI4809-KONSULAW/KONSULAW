@extends('layouts.warga')

@section('content')
    @php
        $hasFilter = $kataKunci !== ''
            || $bidangFilter !== ''
            || $kategori !== 'semua'
            || $huruf !== '';

        $kataKunciCepat = ['Pro Bono', 'Wanprestasi', 'Somasi', 'Letter C', 'PHK', 'UU No. 16 Tahun 2011'];
    @endphp

    {{-- Header Halaman Kamus Hukum & Direktori Peraturan (Polos Ivory sesuai baselineui.md) --}}
    <section class="border-b border-line bg-ivory pt-8 pb-8 sm:pt-12 sm:pb-10">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="flex flex-col gap-5 md:flex-row md:items-end md:justify-between">
                <div class="max-w-2xl">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="inline-flex items-center gap-1.5 rounded-full bg-accent-soft px-3.5 py-1 text-xs font-bold text-accent-dark">
                            <svg class="h-3.5 w-3.5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 6.042A8.967 8.967 0 0 0 6 3.75c-1.052 0-2.062.18-3 .512v14.25A8.987 8.987 0 0 1 6 18c2.305 0 4.408.867 6 2.292m0-14.25a8.966 8.966 0 0 1 6-2.292c1.052 0 2.062.18 3 .512v14.25A8.987 8.987 0 0 0 18 18a8.967 8.967 0 0 0-6 2.292m0-14.25v14.25" />
                            </svg>
                            Kamus Istilah Hukum &amp; Peraturan
                        </span>

                        <a
                            href="{{ route('peraturan.index') }}"
                            class="inline-flex items-center gap-1.5 rounded-full border border-line bg-paper px-3.5 py-1 text-xs font-semibold text-ink transition hover:border-accent hover:text-accent"
                        >
                            Daftar Peraturan (/peraturan) &rarr;
                        </a>

                        @auth
                            @if (auth()->user()->role === 'admin')
                                <a
                                    href="{{ route('admin.edukasi.index') }}"
                                    class="inline-flex items-center gap-1.5 rounded-full border border-line bg-paper px-3.5 py-1 text-xs font-semibold text-ink transition hover:border-accent hover:text-accent"
                                >
                                    <svg class="h-3.5 w-3.5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L10.582 16.07a4.5 4.5 0 0 1-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 0 1 1.13-1.897l8.932-8.931Zm0 0L19.5 7.125" />
                                    </svg>
                                    Kelola Konten (Admin)
                                </a>
                            @endif
                        @endauth
                    </div>

                    <h1 class="mt-3 font-display text-3xl font-bold tracking-tight text-ink sm:text-4xl lg:text-5xl leading-[1.1]">
                        Pahami Istilah &amp; Dasar <span class="em">Hukum</span> secara Sederhana
                    </h1>
                    <p class="mt-2.5 text-sm sm:text-base text-ink-soft leading-relaxed">
                        Pelajari arti istilah hukum populer dan telusuri direktori peraturan perundang-undangan per bidang hukum dalam bahasa sehari-hari sebelum memulai konsultasi.
                    </p>
                </div>

                {{-- Ringkasan Dinamis dari Database (Tanpa Angka Palsu sesuai baselineui.md) --}}
                <div class="flex flex-wrap items-center gap-3 shrink-0">
                    <div class="rounded-[14px] border border-line bg-paper px-4 py-2.5 shadow-card">
                        <span class="block text-[11px] font-semibold uppercase tracking-wider text-ink-soft">Istilah Kamus</span>
                        <span class="font-display text-xl font-bold text-ink">{{ $totalKamus }}</span>
                    </div>
                    <div class="rounded-[14px] border border-line bg-paper px-4 py-2.5 shadow-card">
                        <span class="block text-[11px] font-semibold uppercase tracking-wider text-ink-soft">Peraturan</span>
                        <span class="font-display text-xl font-bold text-accent">{{ $totalPeraturan }}</span>
                    </div>
                    <div class="rounded-[14px] border border-line bg-paper px-4 py-2.5 shadow-card">
                        <span class="block text-[11px] font-semibold uppercase tracking-wider text-ink-soft">Bidang Hukum</span>
                        <span class="font-display text-xl font-bold text-ink">{{ $totalBidang }}</span>
                    </div>
                </div>
            </div>

            {{-- Bilah Pencarian Istilah & Peraturan --}}
            <form action="{{ route('kamus.index') }}" method="GET" class="mt-6 space-y-4">
                @if ($bidangFilter !== '')
                    <input type="hidden" name="bidang" value="{{ $bidangFilter }}">
                @endif
                @if ($kategori !== 'semua')
                    <input type="hidden" name="kategori" value="{{ $kategori }}">
                @endif

                <div class="flex flex-col gap-3 sm:flex-row">
                    <div class="relative flex-1">
                        <label for="search-edukasi" class="sr-only">Cari istilah hukum atau nomor peraturan</label>
                        <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-4 text-ink-soft">
                            <svg class="h-5 w-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z" />
                            </svg>
                        </span>
                        <input
                            id="search-edukasi"
                            type="search"
                            name="q"
                            value="{{ $kataKunci }}"
                            placeholder="Cari istilah hukum (mis. wanprestasi, somasi, SHM) atau peraturan (mis. UU No. 16 Tahun 2011)..."
                            class="w-full min-h-[48px] rounded-[14px] border border-line bg-paper pl-11 pr-4 text-sm text-ink placeholder:text-ink-soft/70 focus:border-accent focus:outline-none focus:ring-3 focus:ring-accent-soft"
                        >
                    </div>
                    <button
                        type="submit"
                        class="min-h-[48px] rounded-full bg-accent px-7 text-sm font-bold text-white shadow-btn transition hover:bg-accent-dark active:scale-95 cursor-pointer shrink-0"
                    >
                        Cari Materi
                    </button>
                </div>

                {{-- Kata Kunci Populer --}}
                <div class="flex flex-wrap items-center gap-2 text-xs">
                    <span class="font-semibold text-ink-soft">Pencarian populer:</span>
                    @foreach ($kataKunciCepat as $chipKata)
                        <a
                            href="{{ route('kamus.index', array_filter(['q' => $chipKata, 'bidang' => $bidangFilter ?: null, 'kategori' => $kategori !== 'semua' ? $kategori : null])) }}"
                            class="rounded-full border border-line bg-paper px-3 py-1 font-medium text-ink transition hover:border-accent hover:text-accent"
                        >
                            {{ $chipKata }}
                        </a>
                    @endforeach
                </div>
            </form>

            {{-- Filter Bidang Hukum (Scroll Horizontal) + Mode Tampilan --}}
            <div class="mt-6 space-y-3 border-t border-line pt-5">
                <div class="flex items-center gap-2 overflow-x-auto pb-1 scrollbar-none" role="navigation" aria-label="Filter bidang hukum">
                    <a
                        href="{{ route('kamus.index', array_filter(['q' => $kataKunci ?: null, 'kategori' => $kategori !== 'semua' ? $kategori : null])) }}"
                        class="shrink-0 min-h-[36px] inline-flex items-center rounded-full px-4 py-1.5 text-xs sm:text-sm font-semibold transition {{ $bidangFilter === '' ? 'bg-accent text-white shadow-btn' : 'border border-line bg-paper text-ink hover:border-accent' }}"
                    >
                        Semua Bidang
                    </a>
                    @foreach ($bidangList as $b)
                        @php
                            $isAktifBidang = mb_strtolower($bidangFilter) === mb_strtolower($b->nama) || $bidangFilter === (string) $b->id;
                        @endphp
                        <a
                            href="{{ route('kamus.index', array_filter(['q' => $kataKunci ?: null, 'bidang' => $b->nama, 'kategori' => $kategori !== 'semua' ? $kategori : null])) }}"
                            class="shrink-0 min-h-[36px] inline-flex items-center rounded-full px-4 py-1.5 text-xs sm:text-sm font-semibold transition {{ $isAktifBidang ? 'bg-accent text-white shadow-btn' : 'border border-line bg-paper text-ink hover:border-accent' }}"
                        >
                            {{ $b->nama }}
                        </a>
                    @endforeach
                </div>

                {{-- Tab Bagian Konten + Tombol Reset Filter --}}
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div class="inline-flex flex-wrap items-center gap-1.5 rounded-[20px] sm:rounded-full border border-line bg-paper p-1">
                        @foreach (['semua' => 'Semua Materi', 'kamus' => 'Kamus Hukum (' . $kamusList->count() . ')', 'peraturan' => 'Direktori Peraturan (' . $peraturanList->count() . ')'] as $kode => $labelTab)
                            <a
                                href="{{ route('kamus.index', array_filter(['q' => $kataKunci ?: null, 'bidang' => $bidangFilter ?: null, 'kategori' => $kode === 'semua' ? null : $kode, 'huruf' => $kode === 'peraturan' ? null : ($huruf ?: null)])) }}"
                                class="inline-flex min-h-[40px] items-center rounded-full px-3.5 py-1.5 text-xs font-semibold transition {{ $kategori === $kode ? 'bg-ink text-white' : 'text-ink-soft hover:text-ink' }}"
                            >
                                {{ $labelTab }}
                            </a>
                        @endforeach
                    </div>

                    @if ($hasFilter)
                        <a
                            href="{{ route('kamus.index') }}"
                            class="inline-flex min-h-[44px] items-center gap-1.5 rounded-full border border-line bg-paper px-4 py-1.5 text-xs font-semibold text-accent transition hover:border-accent hover:bg-accent-soft/40"
                        >
                            <svg class="h-3.5 w-3.5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                            </svg>
                            Reset Filter
                        </a>
                    @endif
                </div>
            </div>
        </div>
    </section>

    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 py-10 sm:py-14 pb-28 md:pb-16 space-y-14">
        {{-- ============================================================ --}}
        {{-- BAGIAN 1: KAMUS HUKUM POPULER (FR-14) --}}
        {{-- ============================================================ --}}
        @if ($kategori === 'semua' || $kategori === 'kamus')
            <section id="bagian-kamus" aria-labelledby="judul-kamus-hukum" class="scroll-mt-24">
                <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between border-b border-line pb-4">
                    <div>
                        <span class="text-xs font-bold uppercase tracking-wider text-accent">Literasi Istilah Hukum</span>
                        <h2 id="judul-kamus-hukum" class="mt-1 font-display text-2xl sm:text-3xl font-bold text-ink">
                            Kamus Hukum <span class="em">Populer</span>
                        </h2>
                        <p class="mt-1 text-xs sm:text-sm text-ink-soft">
                            Menampilkan <strong class="text-ink">{{ $kamusList->count() }}</strong> istilah hukum berbahasa awam lengkap dengan contoh kasus sehari-hari.
                        </p>
                    </div>

                    @if ($kategori === 'semua' && $peraturanList->isNotEmpty())
                        <a href="#bagian-peraturan" class="inline-flex items-center gap-1.5 text-xs sm:text-sm font-semibold text-accent hover:text-accent-dark transition self-start sm:self-auto">
                            <span>Loncat ke Direktori Peraturan</span>
                            <svg class="h-4 w-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 13.5 12 21m0 0-7.5-7.5M12 21V3" />
                            </svg>
                        </a>
                    @endif
                </div>

                {{-- Indeks Huruf A-Z untuk Pencarian Cepat Istilah --}}
                @if ($hurufTersedia->isNotEmpty())
                    <div class="mt-4 flex flex-wrap items-center gap-1.5" aria-label="Filter huruf awal istilah">
                        <a
                            href="{{ route('kamus.index', array_filter(['q' => $kataKunci ?: null, 'bidang' => $bidangFilter ?: null, 'kategori' => $kategori !== 'semua' ? $kategori : null])) }}"
                            class="min-h-[34px] min-w-[34px] inline-flex items-center justify-center rounded-full px-3 text-xs font-semibold transition {{ $huruf === '' ? 'bg-accent text-white' : 'border border-line bg-paper text-ink-soft hover:border-accent hover:text-accent' }}"
                        >
                            Semua
                        </a>
                        @foreach ($hurufTersedia as $char)
                            <a
                                href="{{ route('kamus.index', array_filter(['q' => $kataKunci ?: null, 'bidang' => $bidangFilter ?: null, 'kategori' => $kategori !== 'semua' ? $kategori : null, 'huruf' => $char])) }}"
                                class="min-h-[34px] min-w-[34px] inline-flex items-center justify-center rounded-full px-2.5 text-xs font-bold transition {{ $huruf === $char ? 'bg-accent text-white' : 'border border-line bg-paper text-ink hover:border-accent hover:text-accent' }}"
                            >
                                {{ $char }}
                            </a>
                        @endforeach
                    </div>
                @endif

                @if ($kamusList->isEmpty())
                    <div class="mt-6 rounded-[20px] border border-line bg-paper p-10 text-center max-w-lg mx-auto shadow-card">
                        <div class="mx-auto mb-3 flex h-12 w-12 items-center justify-center rounded-full bg-accent-soft text-accent">
                            <svg class="h-6 w-6" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 6.042A8.967 8.967 0 0 0 6 3.75c-1.052 0-2.062.18-3 .512v14.25A8.987 8.987 0 0 1 6 18c2.305 0 4.408.867 6 2.292m0-14.25a8.966 8.966 0 0 1 6-2.292c1.052 0 2.062.18 3 .512v14.25A8.987 8.987 0 0 0 18 18a8.967 8.967 0 0 0-6 2.292m0-14.25v14.25" />
                            </svg>
                        </div>
                        <h3 class="font-display text-lg font-semibold text-ink">Belum ada istilah hukum yang sesuai</h3>
                        <p class="mt-1.5 text-xs sm:text-sm text-ink-soft leading-relaxed">
                            Coba gunakan kata kunci lain atau hapus penyaring bidang hukum untuk melihat seluruh daftar istilah.
                        </p>
                        @if ($hasFilter)
                            <div class="mt-5">
                                <a href="{{ route('kamus.index') }}" class="inline-flex min-h-[44px] items-center rounded-full border border-line bg-ivory px-5 py-2 text-xs font-semibold text-ink transition hover:border-accent hover:text-accent">
                                    Reset Pencarian
                                </a>
                            </div>
                        @endif
                    </div>
                @else
                    <div class="mt-6 grid grid-cols-1 gap-5 md:grid-cols-2 lg:grid-cols-3">
                        @foreach ($kamusList as $item)
                            <article class="flex flex-col justify-between rounded-[20px] border border-line bg-paper p-6 shadow-card transition hover:border-accent">
                                <div>
                                    <div class="flex items-start justify-between gap-3">
                                        <h3 class="font-display text-lg font-bold text-ink leading-snug">
                                            {{ $item->istilah }}
                                        </h3>
                                        <span class="shrink-0 rounded-full bg-accent-soft px-2.5 py-0.5 text-[11px] font-bold text-accent-dark">
                                            {{ $item->bidang_nama }}
                                        </span>
                                    </div>

                                    <p class="mt-3 text-sm text-ink leading-relaxed">
                                        {{ $item->arti_awam }}
                                    </p>
                                </div>

                                @if (! empty($item->contoh))
                                    <div class="mt-4 rounded-[14px] border border-line bg-ivory/80 p-3.5">
                                        <p class="text-[11px] font-bold uppercase tracking-wider text-ink-soft">
                                            Contoh Kasus Sehari-hari
                                        </p>
                                        <p class="mt-1 text-xs text-ink-soft leading-relaxed">
                                            {{ $item->contoh }}
                                        </p>
                                    </div>
                                @endif
                            </article>
                        @endforeach
                    </div>
                @endif
            </section>
        @endif

        {{-- ============================================================ --}}
        {{-- BAGIAN 2: DIREKTORI PERATURAN DIKELOMPOKKAN PER BIDANG HUKUM --}}
        {{-- ============================================================ --}}
        @if ($kategori === 'semua' || $kategori === 'peraturan')
            <section id="bagian-peraturan" aria-labelledby="judul-direktori-peraturan" class="scroll-mt-24">
                <div class="border-b border-line pb-4">
                    <span class="text-xs font-bold uppercase tracking-wider text-accent">Keterbukaan Informasi Hukum (SDG 16.10)</span>
                    <h2 id="judul-direktori-peraturan" class="mt-1 font-display text-2xl sm:text-3xl font-bold text-ink">
                        Direktori Peraturan <span class="em">Perundang-undangan</span>
                    </h2>
                    <p class="mt-1 text-xs sm:text-sm text-ink-soft">
                        Dikelompokkan berdasarkan bidang hukum beserta ringkasan berbahasa awam dan akses lihat atau unduh dokumen PDF.
                    </p>
                </div>

                @if ($peraturanPerBidang->isEmpty())
                    <div class="mt-6 rounded-[20px] border border-line bg-paper p-10 text-center max-w-lg mx-auto shadow-card">
                        <div class="mx-auto mb-3 flex h-12 w-12 items-center justify-center rounded-full bg-accent-soft text-accent">
                            <svg class="h-6 w-6" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m2.25 0H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z" />
                            </svg>
                        </div>
                        <h3 class="font-display text-lg font-semibold text-ink">Belum ada peraturan untuk pencarian ini</h3>
                        <p class="mt-1.5 text-xs sm:text-sm text-ink-soft leading-relaxed">
                            Silakan ubah kata kunci pencarian atau pilih bidang hukum lain untuk menelusuri direktori peraturan.
                        </p>
                        @if ($hasFilter)
                            <div class="mt-5">
                                <a href="{{ route('kamus.index') }}" class="inline-flex min-h-[44px] items-center rounded-full border border-line bg-ivory px-5 py-2 text-xs font-semibold text-ink transition hover:border-accent hover:text-accent">
                                    Reset Pencarian
                                </a>
                            </div>
                        @endif
                    </div>
                @else
                    <div class="mt-8 space-y-10">
                        @foreach ($peraturanPerBidang as $namaBidang => $daftarPeraturan)
                            <div class="space-y-4">
                                {{-- Header Kelompok Bidang Hukum dengan Angka Editorial --}}
                                <div class="flex flex-wrap items-baseline justify-between gap-2 border-b border-line pb-2.5">
                                    <div class="flex items-baseline gap-3">
                                        <span class="font-display text-2xl sm:text-3xl font-bold text-accent">
                                            {{ str_pad((string) $loop->iteration, 2, '0', STR_PAD_LEFT) }}
                                        </span>
                                        <h3 class="font-display text-xl sm:text-2xl font-semibold text-ink">
                                            {{ $namaBidang }}
                                        </h3>
                                    </div>
                                    <span class="rounded-full border border-line bg-paper px-3 py-1 text-xs font-semibold text-ink-soft">
                                        {{ $daftarPeraturan->count() }} peraturan
                                    </span>
                                </div>

                                {{-- Daftar Kartu Peraturan dalam Bidang Hukum Tersebut --}}
                                <div class="grid grid-cols-1 gap-5 md:grid-cols-2">
                                    @foreach ($daftarPeraturan as $peraturan)
                                        @php
                                            $urlLihatPdf = route('kamus.peraturan.pdf', $peraturan->id);
                                            $urlUnduhPdf = route('kamus.peraturan.unduh', $peraturan->id);
                                        @endphp
                                        <article class="flex flex-col justify-between rounded-[20px] border border-line bg-paper p-6 shadow-card transition hover:border-accent">
                                            <div>
                                                <div class="flex flex-wrap items-center justify-between gap-2">
                                                    <span class="inline-flex items-center rounded-full border border-line bg-ivory px-3 py-1 text-xs font-bold text-ink">
                                                        {{ $peraturan->nomor_tahun }}
                                                    </span>

                                                    @if ($peraturan->punya_pdf_upload)
                                                        <span class="inline-flex items-center gap-1 rounded-full border border-emerald-200 bg-emerald-50 px-2.5 py-0.5 text-[11px] font-semibold text-success">
                                                            <svg class="h-3.5 w-3.5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                                                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                                                            </svg>
                                                            PDF Terlampir
                                                        </span>
                                                    @else
                                                        <span class="inline-flex items-center gap-1 rounded-full bg-accent-soft/70 px-2.5 py-0.5 text-[11px] font-semibold text-accent-dark">
                                                            <svg class="h-3.5 w-3.5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                                                                <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m2.25 0H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z" />
                                                            </svg>
                                                            PDF Ringkasan
                                                        </span>
                                                    @endif
                                                </div>

                                                <h4 class="mt-3 font-display text-lg font-bold text-ink leading-snug">
                                                    Tentang {{ $peraturan->judul }}
                                                </h4>

                                                <p class="mt-2 text-sm text-ink-soft leading-relaxed">
                                                    {{ $peraturan->ringkasan_awam }}
                                                </p>
                                            </div>

                                            {{-- Tombol Lihat PDF (Preview Modal / Inline) & Unduh PDF --}}
                                            <div class="mt-5 flex flex-wrap items-center gap-2.5 border-t border-line pt-4">
                                                <button
                                                    type="button"
                                                    onclick="bukaModalPdf(@js($peraturan->nomor_tahun . ' — ' . $peraturan->judul), @js($urlLihatPdf), @js($urlUnduhPdf))"
                                                    class="inline-flex min-h-[44px] items-center gap-2 rounded-full border border-line bg-ivory px-4 py-2 text-xs font-bold text-ink transition hover:border-accent hover:text-accent cursor-pointer"
                                                >
                                                    <svg class="h-4 w-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z" />
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                                                    </svg>
                                                    Lihat PDF
                                                </button>

                                                <a
                                                    href="{{ $urlUnduhPdf }}"
                                                    class="inline-flex min-h-[44px] items-center gap-2 rounded-full bg-accent px-4 py-2 text-xs font-bold text-white shadow-btn transition hover:bg-accent-dark"
                                                >
                                                    <svg class="h-4 w-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5M16.5 12 12 16.5m0 0L7.5 12m4.5 4.5V3" />
                                                    </svg>
                                                    Unduh PDF
                                                </a>

                                                <a
                                                    href="{{ $urlLihatPdf }}"
                                                    target="_blank"
                                                    rel="noopener noreferrer"
                                                    class="ml-auto text-xs font-semibold text-ink-soft underline-offset-4 hover:text-accent hover:underline"
                                                >
                                                    Tab baru &rarr;
                                                </a>
                                            </div>
                                        </article>
                                    @endforeach
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </section>
        @endif

        {{-- ============================================================ --}}
        {{-- BAGIAN 3: CATATAN BATASAN EDUKASI & CTA ADVOKAT (baselineui.md #9) --}}
        {{-- ============================================================ --}}
        <section class="rounded-[20px] border border-line bg-paper p-6 sm:p-8 shadow-card">
            <div class="flex flex-col gap-5 md:flex-row md:items-center md:justify-between">
                <div class="max-w-2xl">
                    <span class="inline-flex items-center gap-1.5 text-xs font-bold uppercase tracking-wider text-accent">
                        <svg class="h-4 w-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m11.25 11.25.041-.02a.75.75 0 0 1 1.063.852l-.708 2.836a.75.75 0 0 0 1.063.853l.041-.021M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9-3.75h.008v.008H12V8.25Z" />
                        </svg>
                        Catatan Edukasi Hukum
                    </span>
                    <p class="mt-2 text-sm text-ink-soft leading-relaxed">
                        Informasi pada Kamus Hukum Populer dan Direktori Peraturan disediakan untuk <strong class="text-ink">edukasi hukum umum</strong>. Materi ini bukan pengganti konsultasi profesional dengan advokat terverifikasi dan tidak menjamin hasil perkara tertentu.
                    </p>
                </div>

                <div class="shrink-0">
                    <a
                        href="{{ route('advokat.index') }}"
                        class="inline-flex min-h-[48px] items-center gap-2 rounded-full bg-accent px-6 py-3 text-sm font-bold text-white shadow-btn transition hover:bg-accent-dark"
                    >
                        <span>Cari Advokat Terverifikasi</span>
                        <svg class="h-4 w-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5 21 12m0 0-7.5 7.5M21 12H3" />
                        </svg>
                    </a>
                </div>
            </div>
        </section>
    </div>

    {{-- Modal Preview PDF Inline (LAW-16) --}}
    <div
        id="modal-preview-pdf"
        role="dialog"
        aria-modal="true"
        aria-labelledby="modal-pdf-judul"
        class="fixed inset-0 z-50 hidden items-center justify-center bg-dark/70 p-3 sm:p-6"
    >
        <div class="flex h-[90dvh] sm:h-[85vh] w-full max-w-4xl flex-col overflow-hidden rounded-[20px] border border-line bg-paper shadow-2xl">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-line bg-ivory px-4 sm:px-5 py-3">
                <div class="min-w-0 flex-1">
                    <p class="text-[11px] font-bold uppercase tracking-wider text-accent">Pratinjau Dokumen Peraturan</p>
                    <h3 id="modal-pdf-judul" class="truncate font-display text-base sm:text-lg font-bold text-ink">
                        Dokumen PDF
                    </h3>
                </div>
                <div class="flex items-center gap-2">
                    <a
                        id="modal-pdf-tab"
                        href="#"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="inline-flex min-h-[44px] items-center rounded-full border border-line bg-paper px-3.5 text-xs font-semibold text-ink transition hover:border-accent hover:text-accent"
                    >
                        Buka Tab Baru
                    </a>
                    <a
                        id="modal-pdf-unduh"
                        href="#"
                        class="inline-flex min-h-[44px] items-center rounded-full bg-accent px-3.5 text-xs font-bold text-white shadow-btn transition hover:bg-accent-dark"
                    >
                        Unduh PDF
                    </a>
                    <button
                        type="button"
                        onclick="tutupModalPdf()"
                        aria-label="Tutup pratinjau PDF"
                        class="inline-flex h-11 w-11 items-center justify-center rounded-full border border-line bg-paper text-ink transition hover:border-accent hover:text-accent cursor-pointer"
                    >
                        <svg class="h-4 w-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>
            </div>

            <div class="relative flex-1 bg-ivory">
                <iframe
                    id="iframe-preview-pdf"
                    title="Pratinjau Dokumen Peraturan PDF"
                    src="about:blank"
                    class="h-full w-full border-0"
                ></iframe>
            </div>
        </div>
    </div>

    <script>
        function bukaModalPdf(judul, urlLihat, urlUnduh) {
            const modal = document.getElementById('modal-preview-pdf');
            const titleEl = document.getElementById('modal-pdf-judul');
            const iframe = document.getElementById('iframe-preview-pdf');
            const linkTab = document.getElementById('modal-pdf-tab');
            const linkUnduh = document.getElementById('modal-pdf-unduh');

            titleEl.textContent = judul;
            iframe.src = urlLihat;
            linkTab.href = urlLihat;
            linkUnduh.href = urlUnduh;

            modal.classList.remove('hidden');
            modal.classList.add('flex');
            document.body.classList.add('overflow-hidden');
        }

        function tutupModalPdf() {
            const modal = document.getElementById('modal-preview-pdf');
            const iframe = document.getElementById('iframe-preview-pdf');

            modal.classList.add('hidden');
            modal.classList.remove('flex');
            iframe.src = 'about:blank';
            document.body.classList.remove('overflow-hidden');
        }

        document.getElementById('modal-preview-pdf')?.addEventListener('click', function (e) {
            if (e.target === this) {
                tutupModalPdf();
            }
        });

        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') {
                const modal = document.getElementById('modal-preview-pdf');
                if (modal && !modal.classList.contains('hidden')) {
                    tutupModalPdf();
                }
            }
        });
    </script>
@endsection
