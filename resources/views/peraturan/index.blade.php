@extends('layouts.warga')

@section('title', 'Daftar Peraturan Perundang-undangan — Konsulaw')

@section('content')
    @php
        $hasFilter = $kataKunci !== '' || $bidangFilter !== '';
    @endphp

    <section class="border-b border-line bg-ivory pt-8 pb-8 sm:pt-12 sm:pb-10">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="flex flex-col gap-5 md:flex-row md:items-end md:justify-between">
                <div class="max-w-2xl">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="inline-flex items-center gap-1.5 rounded-full bg-accent-soft px-3.5 py-1 text-xs font-bold text-accent-dark">
                            <svg class="h-3.5 w-3.5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z" />
                            </svg>
                            Direktori Peraturan Perundang-undangan
                        </span>
                        <a
                            href="{{ route('kamus.index') }}"
                            class="inline-flex min-h-[34px] items-center rounded-full border border-line bg-paper px-3.5 py-1 text-xs font-semibold text-ink hover:border-accent hover:text-accent transition"
                        >
                            Lihat Kamus Istilah Hukum &rarr;
                        </a>
                        @auth
                            @if (auth()->user()->role === 'admin')
                                <a
                                    href="{{ route('admin.peraturan.index') }}"
                                    class="inline-flex min-h-[34px] items-center rounded-full border border-line bg-paper px-3.5 py-1 text-xs font-semibold text-ink hover:border-accent hover:text-accent transition"
                                >
                                    Kelola Peraturan (Admin)
                                </a>
                            @endif
                        @endauth
                    </div>

                    <h1 class="mt-3 font-display text-3xl font-bold tracking-tight text-ink sm:text-4xl lg:text-5xl leading-[1.1]">
                        Daftar <span class="em">Peraturan</span> per Bidang Hukum
                    </h1>
                    <p class="mt-2.5 text-sm sm:text-base text-ink-soft leading-relaxed">
                        Baca ringkasan peraturan perundang-undangan dalam bahasa sehari-hari dan unduh dokumen PDF resminya tanpa perlu login.
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-3 shrink-0">
                    <div class="rounded-[14px] border border-line bg-paper px-4 py-2.5 shadow-card">
                        <span class="block text-[11px] font-semibold uppercase tracking-wider text-ink-soft">Total Peraturan</span>
                        <span class="font-display text-xl font-bold text-accent">{{ $totalPeraturan }}</span>
                    </div>
                    <div class="rounded-[14px] border border-line bg-paper px-4 py-2.5 shadow-card">
                        <span class="block text-[11px] font-semibold uppercase tracking-wider text-ink-soft">Bidang Hukum</span>
                        <span class="font-display text-xl font-bold text-ink">{{ $totalBidang }}</span>
                    </div>
                </div>
            </div>

            {{-- Form Pencarian --}}
            <form action="{{ route('peraturan.index') }}" method="GET" class="mt-6 space-y-4">
                @if ($bidangFilter !== '')
                    <input type="hidden" name="bidang" value="{{ $bidangFilter }}">
                @endif

                <div class="flex flex-col gap-3 sm:flex-row">
                    <div class="relative flex-1">
                        <label for="search-peraturan" class="sr-only">Cari nomor atau judul peraturan</label>
                        <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-4 text-ink-soft">
                            <svg class="h-5 w-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z" />
                            </svg>
                        </span>
                        <input
                            id="search-peraturan"
                            type="search"
                            name="q"
                            value="{{ $kataKunci }}"
                            placeholder="Cari nomor atau judul peraturan (mis. UU No. 16 Tahun 2011, Ketenagakerjaan, Agraria)..."
                            class="w-full min-h-[48px] rounded-[14px] border border-line bg-paper pl-11 pr-4 text-sm text-ink placeholder:text-ink-soft/70 focus:border-accent focus:outline-none focus:ring-3 focus:ring-accent-soft"
                        >
                    </div>
                    <button
                        type="submit"
                        class="min-h-[48px] rounded-full bg-accent px-7 text-sm font-bold text-white shadow-btn transition hover:bg-accent-dark cursor-pointer shrink-0"
                    >
                        Cari Peraturan
                    </button>
                </div>
            </form>

            {{-- Filter Bidang Hukum --}}
            <div class="mt-5 border-t border-line pt-4">
                <div class="flex items-center gap-2 overflow-x-auto pb-1 scrollbar-none" role="navigation" aria-label="Filter bidang peraturan">
                    <a
                        href="{{ route('peraturan.index', array_filter(['q' => $kataKunci ?: null])) }}"
                        class="shrink-0 min-h-[36px] inline-flex items-center rounded-full px-4 py-1.5 text-xs sm:text-sm font-semibold transition {{ $bidangFilter === '' ? 'bg-accent text-white shadow-btn' : 'border border-line bg-paper text-ink hover:border-accent' }}"
                    >
                        Semua Bidang
                    </a>
                    @foreach ($bidangList as $bidang)
                        @php
                            $aktif = mb_strtolower($bidangFilter) === mb_strtolower($bidang->nama)
                                || (string) $bidangFilter === (string) $bidang->id;
                        @endphp
                        <a
                            href="{{ route('peraturan.index', array_filter(['bidang' => $bidang->nama, 'q' => $kataKunci ?: null])) }}"
                            class="shrink-0 min-h-[36px] inline-flex items-center rounded-full px-4 py-1.5 text-xs sm:text-sm font-semibold transition {{ $aktif ? 'bg-accent text-white shadow-btn' : 'border border-line bg-paper text-ink hover:border-accent' }}"
                        >
                            {{ $bidang->nama }}
                        </a>
                    @endforeach
                </div>
            </div>
        </div>
    </section>

    {{-- Konten Direktori Peraturan per Bidang --}}
    <section class="py-10 sm:py-12">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 space-y-8">
            @if ($peraturanPerBidang->isEmpty())
                <div class="rounded-[20px] border border-line bg-paper p-10 text-center max-w-md mx-auto shadow-card">
                    <h2 class="font-display text-lg font-bold text-ink">Belum ada peraturan untuk pencarian ini</h2>
                    <p class="mt-1.5 text-xs text-ink-soft">Coba gunakan kata kunci lain atau tampilkan semua bidang hukum.</p>
                    @if ($hasFilter)
                        <a
                            href="{{ route('peraturan.index') }}"
                            class="mt-4 inline-flex min-h-[44px] items-center rounded-full border border-line bg-ivory px-5 text-xs font-semibold text-ink hover:border-accent"
                        >
                            Reset Pencarian
                        </a>
                    @endif
                </div>
            @else
                @foreach ($peraturanPerBidang as $namaBidang => $daftar)
                    <div class="space-y-4">
                        <div class="flex items-center justify-between border-b border-line pb-2.5">
                            <h2 class="font-display text-xl font-bold text-ink">{{ $namaBidang }}</h2>
                            <span class="rounded-full bg-ivory border border-line px-3 py-0.5 text-xs font-semibold text-ink-soft">
                                {{ $daftar->count() }} peraturan
                            </span>
                        </div>

                        <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                            @foreach ($daftar as $peraturan)
                                <article class="flex flex-col justify-between rounded-[20px] border border-line bg-paper p-5 shadow-card">
                                    <div>
                                        <span class="inline-flex items-center rounded-full bg-accent-soft px-3 py-0.5 text-[11px] font-bold text-accent-dark">
                                            {{ $peraturan->nomor_tahun }}
                                        </span>
                                        <h3 class="mt-2.5 font-display text-lg font-bold text-ink leading-snug">
                                            {{ $peraturan->judul }}
                                        </h3>
                                        <p class="mt-2 text-sm text-ink-soft leading-relaxed">
                                            {{ $peraturan->ringkasan_awam }}
                                        </p>
                                    </div>

                                    <div class="mt-4 flex flex-wrap items-center gap-2 border-t border-line pt-4">
                                        <a
                                            href="{{ route('kamus.peraturan.pdf', $peraturan->id) }}"
                                            target="_blank"
                                            rel="noopener noreferrer"
                                            class="inline-flex min-h-[44px] items-center gap-1.5 rounded-full border border-line bg-ivory px-4 text-xs font-semibold text-ink transition hover:border-accent hover:text-accent"
                                        >
                                            Lihat PDF
                                        </a>
                                        <a
                                            href="{{ route('kamus.peraturan.unduh', $peraturan->id) }}"
                                            class="inline-flex min-h-[44px] items-center gap-1.5 rounded-full bg-accent px-4 text-xs font-bold text-white shadow-btn transition hover:bg-accent-dark"
                                        >
                                            Unduh PDF
                                        </a>
                                    </div>
                                </article>
                            @endforeach
                        </div>
                    </div>
                @endforeach
            @endif

            {{-- Catatan Edukasi --}}
            <div class="rounded-[16px] border border-line bg-paper p-4 text-xs text-ink-soft leading-relaxed">
                <strong class="text-ink">Catatan Edukasi:</strong> Ringkasan peraturan di halaman ini bersifat informasi hukum umum untuk membantu pemahaman awal dan bukan pengganti konsultasi hukum dengan advokat.
            </div>
        </div>
    </section>
@endsection
