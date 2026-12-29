@extends('layouts.warga')

@section('content')
    @php
        $namaAdvokat = $advokat->user->nama ?? $advokat->user->name ?? 'Advokat Konsulaw';
        $parts = preg_split('/\s+/', trim($namaAdvokat)) ?: ['A', 'D'];
        $inisial = mb_strtoupper(mb_substr($parts[0] ?? 'A', 0, 1) . mb_substr($parts[1] ?? ($parts[0] ?? 'D'), 0, 1));

        $wilayahPraktikList = $advokat->wilayahPraktik->pluck('nama')->toArray();
        if (empty($wilayahPraktikList) && $advokat->user?->wilayah?->nama) {
            $wilayahPraktikList = [$advokat->user->wilayah->nama];
        }
        $wilayahRingkas = ! empty($wilayahPraktikList) ? implode(', ', $wilayahPraktikList) : 'Nasional';

        $bidangList = $advokat->bidangHukum->pluck('nama')->toArray();

        $tahunMulai = $advokat->tahun_mulai_praktik;
        $lamaPraktik = $tahunMulai
            ? max(1, (int) date('Y') - (int) $tahunMulai) . ' tahun (sejak ' . $tahunMulai . ')'
            : 'Praktisi Berpengalaman';
        $organisasi = $advokat->nama_organisasi ?: 'Organisasi Advokat Terverifikasi';
        $biografi = $advokat->biografi
            ?: ($advokat->pengalaman ?: 'Praktisi hukum terverifikasi yang melayani konsultasi awal dan pendampingan hukum pra-litigasi bagi masyarakat.');
    @endphp

    <div class="bg-ivory min-h-screen pb-32 md:pb-16">
        {{-- Breadcrumb Navigasi --}}
        <div class="border-b border-line bg-paper/70">
            <div class="mx-auto max-w-7xl px-4 py-3.5 sm:px-6 lg:px-8">
                <nav aria-label="Breadcrumb" class="flex items-center gap-2 text-xs text-ink-soft">
                    <a href="{{ route('home') }}" class="hover:text-accent transition">Beranda</a>
                    <span aria-hidden="true">/</span>
                    <a href="{{ route('advokat.index') }}" class="hover:text-accent transition">Direktori Advokat</a>
                    <span aria-hidden="true">/</span>
                    <span class="font-semibold text-ink truncate">{{ $namaAdvokat }}</span>
                </nav>
            </div>
        </div>

        <div class="mx-auto max-w-7xl px-4 pt-8 sm:px-6 lg:px-8">
            <div class="grid grid-cols-1 gap-8 lg:grid-cols-12">
                {{-- KOLOM KIRI: INFORMASI LENGKAP ADVOKAT --}}
                <div class="space-y-6 lg:col-span-8">
                    {{-- 1. Kartu Header Profil --}}
                    <section class="rounded-[20px] border border-line bg-paper p-6 sm:p-8 shadow-card">
                        <div class="flex flex-col gap-5 sm:flex-row sm:items-start">
                            @if (! empty($advokat->user?->foto_profil))
                                <img
                                    src="{{ asset('storage/' . $advokat->user->foto_profil) }}"
                                    alt="{{ $namaAdvokat }}"
                                    loading="lazy"
                                    decoding="async"
                                    class="h-24 w-24 shrink-0 rounded-[16px] object-cover border border-line"
                                >
                            @else
                                <div class="flex h-24 w-24 shrink-0 items-center justify-center rounded-[16px] bg-accent-soft text-accent font-display font-bold text-3xl">
                                    {{ $inisial }}
                                </div>
                            @endif

                            <div class="flex-1 min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <x-badge-status status="terverifikasi" size="sm" />

                                    @if ($advokat->ketersediaan)
                                        <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 border border-emerald-200 px-3 py-1 text-xs font-semibold text-success">
                                            <span class="h-1.5 w-1.5 rounded-full bg-success"></span>
                                            <span>Menerima Konsultasi</span>
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1.5 rounded-full bg-line/60 border border-line px-3 py-1 text-xs font-semibold text-ink-soft">
                                            <span>Sedang Tutup</span>
                                        </span>
                                    @endif

                                    @if ($advokat->sisaKuotaProBono() > 0)
                                        <span class="inline-flex items-center gap-1 rounded-full bg-accent-soft px-3 py-1 text-xs font-bold text-accent-dark">
                                            <svg class="h-3.5 w-3.5 text-accent shrink-0" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M21 8.25c0-2.485-2.099-4.5-4.688-4.5-1.935 0-3.597 1.126-4.312 2.733-.715-1.607-2.377-2.733-4.313-2.733C5.1 3.75 3 5.765 3 8.25c0 7.22 9 12 9 12s9-4.78 9-12Z" />
                                            </svg>
                                            <span>Pro Bono: Sisa {{ $advokat->sisaKuotaProBono() }} Kuota</span>
                                        </span>
                                    @endif
                                </div>

                                <h1 class="mt-3 font-display text-2xl sm:text-3xl font-bold text-ink leading-tight">
                                    {{ $namaAdvokat }}
                                </h1>

                                <div class="mt-3 flex flex-wrap items-center gap-x-5 gap-y-2 text-xs sm:text-sm text-ink-soft">
                                    <span class="inline-flex items-center gap-1.5">
                                        <svg class="h-4 w-4 text-ink-soft/70 shrink-0" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 10.5a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1 1 15 0Z" />
                                        </svg>
                                        <span>{{ $wilayahRingkas }}</span>
                                    </span>

                                    <span class="inline-flex items-center gap-1.5">
                                        <svg class="h-4 w-4 text-amber-500 fill-amber-500 shrink-0" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M11.48 3.499a.562.562 0 0 1 1.04 0l2.125 5.111a.563.563 0 0 0 .475.345l5.518.442c.499.04.701.663.321.988l-4.204 3.602a.563.563 0 0 0-.182.557l1.285 5.385a.562.562 0 0 1-.84.61l-4.725-2.885a.562.562 0 0 0-.586 0L6.982 20.54a.562.562 0 0 1-.84-.61l1.285-5.386a.562.562 0 0 0-.182-.557l-4.204-3.602a.562.562 0 0 1 .321-.988l5.518-.442a.563.563 0 0 0 .475-.345L11.48 3.5Z" />
                                        </svg>
                                        @if ($totalUlasan > 0 && $ratingAvg !== null)
                                            <strong class="text-ink">{{ number_format($ratingAvg, 1) }}</strong>
                                            <span>({{ $totalUlasan }} ulasan klien)</span>
                                        @else
                                            <span>Belum ada ulasan</span>
                                        @endif
                                    </span>
                                </div>
                            </div>
                        </div>

                        {{-- Kredensial Ringkas --}}
                        <div class="mt-6 grid grid-cols-1 gap-3 border-t border-line pt-5 sm:grid-cols-3">
                            <div class="rounded-[14px] border border-line bg-ivory/60 p-3.5">
                                <span class="block text-[11px] font-semibold uppercase tracking-wider text-ink-soft">Pengalaman Praktik</span>
                                <span class="mt-0.5 block text-sm font-bold text-ink">{{ $lamaPraktik }}</span>
                            </div>
                            <div class="rounded-[14px] border border-line bg-ivory/60 p-3.5">
                                <span class="block text-[11px] font-semibold uppercase tracking-wider text-ink-soft">Organisasi / Kantor</span>
                                <span class="mt-0.5 block text-sm font-bold text-ink">{{ $organisasi }}</span>
                            </div>
                            <div class="rounded-[14px] border border-line bg-ivory/60 p-3.5">
                                <span class="block text-[11px] font-semibold uppercase tracking-wider text-ink-soft">Nomor KTA</span>
                                <span class="mt-0.5 block text-sm font-bold text-ink">{{ $advokat->no_kta ?: 'Terverifikasi Internal' }}</span>
                            </div>
                        </div>
                    </section>

                    {{-- 2. Biografi & Pengalaman --}}
                    <section class="rounded-[20px] border border-line bg-paper p-6 sm:p-8 shadow-card space-y-5">
                        <div>
                            <h2 class="font-display text-xl font-semibold text-ink">
                                Tentang &amp; Pengalaman Praktik
                            </h2>
                            <p class="mt-2.5 text-sm leading-relaxed text-ink-soft whitespace-pre-line">{{ $biografi }}</p>
                        </div>

                        @if ($advokat->pengalaman && $advokat->biografi && $advokat->pengalaman !== $advokat->biografi)
                            <div class="border-t border-line pt-4">
                                <h3 class="font-display text-base font-semibold text-ink">Rekam Pengalaman</h3>
                                <p class="mt-1.5 text-sm leading-relaxed text-ink-soft whitespace-pre-line">{{ $advokat->pengalaman }}</p>
                            </div>
                        @endif

                        {{-- Bidang Keahlian & Wilayah Praktik Lengkap --}}
                        <div class="grid grid-cols-1 gap-5 border-t border-line pt-5 sm:grid-cols-2">
                            <div>
                                <h3 class="text-xs font-bold uppercase tracking-wider text-ink-soft">Bidang Keahlian</h3>
                                @if (! empty($bidangList))
                                    <div class="mt-2.5 flex flex-wrap gap-2">
                                        @foreach ($bidangList as $bidang)
                                            <span class="rounded-full border border-line bg-ivory px-3 py-1 text-xs font-semibold text-ink">
                                                {{ $bidang }}
                                            </span>
                                        @endforeach
                                    </div>
                                @else
                                    <p class="mt-2 text-xs text-ink-soft">Konsultasi Hukum Umum</p>
                                @endif
                            </div>

                            <div>
                                <h3 class="text-xs font-bold uppercase tracking-wider text-ink-soft">Wilayah Praktik</h3>
                                <div class="mt-2.5 flex flex-wrap gap-2">
                                    @foreach ($wilayahPraktikList as $wil)
                                        <span class="inline-flex items-center gap-1 rounded-full border border-line bg-ivory px-3 py-1 text-xs font-semibold text-ink">
                                            <svg class="h-3.5 w-3.5 text-accent shrink-0" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 10.5a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1 1 15 0Z" />
                                            </svg>
                                            <span>{{ $wil }}</span>
                                        </span>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    </section>

                    {{-- 3. Ulasan & Penilaian Klien --}}
                    <section class="rounded-[20px] border border-line bg-paper p-6 sm:p-8 shadow-card">
                        <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between border-b border-line pb-4">
                            <div>
                                <h2 class="font-display text-xl font-semibold text-ink">
                                    Ulasan Klien
                                </h2>
                                <p class="mt-0.5 text-xs text-ink-soft">
                                    Penilaian dari masyarakat setelah menyelesaikan sesi konsultasi.
                                </p>
                            </div>
                            @if ($totalUlasan > 0 && $ratingAvg !== null)
                                <div class="inline-flex items-center gap-2 rounded-full bg-ivory border border-line px-4 py-1.5">
                                    <svg class="h-4 w-4 text-amber-500 fill-amber-500" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M11.48 3.499a.562.562 0 0 1 1.04 0l2.125 5.111a.563.563 0 0 0 .475.345l5.518.442c.499.04.701.663.321.988l-4.204 3.602a.563.563 0 0 0-.182.557l1.285 5.385a.562.562 0 0 1-.84.61l-4.725-2.885a.562.562 0 0 0-.586 0L6.982 20.54a.562.562 0 0 1-.84-.61l1.285-5.386a.562.562 0 0 0-.182-.557l-4.204-3.602a.562.562 0 0 1 .321-.988l5.518-.442a.563.563 0 0 0 .475-.345L11.48 3.5Z" />
                                    </svg>
                                    <span class="font-display text-base font-bold text-ink">{{ number_format($ratingAvg, 1) }}</span>
                                    <span class="text-xs text-ink-soft">({{ $totalUlasan }} ulasan)</span>
                                </div>
                            @endif
                        </div>

                        @if ($totalUlasan > 0)
                            {{-- Ringkasan Distribusi Bintang --}}
                            <div class="mt-5 grid grid-cols-1 gap-2 rounded-[14px] border border-line bg-ivory/50 p-4 sm:grid-cols-5 sm:gap-3">
                                @foreach ($distribusiRating as $bintang => $stat)
                                    <div class="flex items-center gap-2 sm:flex-col sm:items-start">
                                        <span class="text-xs font-semibold text-ink whitespace-nowrap">{{ $bintang }} Bintang</span>
                                        <div class="h-1.5 flex-1 w-full rounded-full bg-line overflow-hidden">
                                            <div class="h-full rounded-full bg-amber-500" style="width: {{ $stat['persen'] }}%"></div>
                                        </div>
                                        <span class="text-[11px] text-ink-soft">{{ $stat['jumlah'] }}</span>
                                    </div>
                                @endforeach
                            </div>

                            {{-- Daftar Komentar Ulasan --}}
                            <div class="mt-5 divide-y divide-line">
                                @foreach ($ulasanList as $ulasan)
                                    @php
                                        $namaPengulas = $ulasan->masyarakat?->nama ?? $ulasan->masyarakat?->name ?? 'Masyarakat';
                                        $wilayahPengulas = $ulasan->masyarakat?->wilayah?->nama;
                                    @endphp
                                    <div class="py-4 first:pt-0 last:pb-0">
                                        <div class="flex items-center justify-between gap-2">
                                            <div>
                                                <p class="text-xs sm:text-sm font-bold text-ink">
                                                    {{ $namaPengulas }}
                                                    @if ($wilayahPengulas)
                                                        <span class="font-normal text-ink-soft">&middot; {{ $wilayahPengulas }}</span>
                                                    @endif
                                                </p>
                                                <p class="text-[11px] text-ink-soft">
                                                    {{ $ulasan->created_at?->translatedFormat('d M Y') }}
                                                </p>
                                            </div>
                                            <div class="inline-flex items-center gap-1 rounded-full bg-amber-50 border border-amber-200 px-2.5 py-0.5 text-xs font-bold text-amber-800">
                                                <svg class="h-3.5 w-3.5 text-amber-500 fill-amber-500" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M11.48 3.499a.562.562 0 0 1 1.04 0l2.125 5.111a.563.563 0 0 0 .475.345l5.518.442c.499.04.701.663.321.988l-4.204 3.602a.563.563 0 0 0-.182.557l1.285 5.385a.562.562 0 0 1-.84.61l-4.725-2.885a.562.562 0 0 0-.586 0L6.982 20.54a.562.562 0 0 1-.84-.61l1.285-5.386a.562.562 0 0 0-.182-.557l-4.204-3.602a.562.562 0 0 1 .321-.988l5.518-.442a.563.563 0 0 0 .475-.345L11.48 3.5Z" />
                                                </svg>
                                                <span>{{ $ulasan->rating }}.0</span>
                                            </div>
                                        </div>
                                        @if ($ulasan->komentar)
                                            <p class="mt-2 text-xs sm:text-sm leading-relaxed text-ink-soft">
                                                {{ $ulasan->komentar }}
                                            </p>
                                        @endif

                                        @if (auth()->check() && auth()->user()->role === 'masyarakat' && (int) $ulasan->masyarakat_id !== (int) auth()->id())
                                            @php $ulasanDilaporkan = in_array((int) $ulasan->id, $ulasanSudahDilaporkanIds ?? [], true); @endphp
                                            <div class="mt-2.5 flex justify-end">
                                                @if ($ulasanDilaporkan)
                                                    <span class="inline-flex min-h-[44px] items-center gap-1.5 rounded-full border border-line bg-ivory px-3.5 py-1.5 text-xs font-semibold text-ink-soft">
                                                        <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                                                            <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" />
                                                        </svg>
                                                        Sudah dilaporkan
                                                    </span>
                                                @else
                                                    <button
                                                        type="button"
                                                        data-lapor-trigger
                                                        data-lapor-tipe="{{ \App\Models\Laporan::TARGET_ULASAN }}"
                                                        data-lapor-id="{{ $ulasan->id }}"
                                                        data-lapor-label="Ulasan"
                                                        class="inline-flex min-h-[44px] items-center gap-1.5 rounded-full border border-line bg-paper px-3.5 py-1.5 text-xs font-semibold text-ink-soft transition hover:border-danger hover:text-danger cursor-pointer"
                                                    >
                                                        <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                                                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 3v1.5M3 21v-6m0 0 2.77-.693a9 9 0 0 1 6.208.682l.108.054a9 9 0 0 0 6.086.71l3.114-.732a48.524 48.524 0 0 1-.005-10.499l-3.11.732a9 9 0 0 1-6.085-.711l-.108-.054a9 9 0 0 0-6.208-.682L3 4.5M3 15V4.5" />
                                                        </svg>
                                                        Laporkan
                                                    </button>
                                                @endif
                                            </div>
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                        @else
                            <div class="mt-5 rounded-[14px] border border-line bg-ivory/40 p-6 text-center">
                                <p class="text-sm font-semibold text-ink">Belum ada ulasan dari klien</p>
                                <p class="mt-1 text-xs text-ink-soft">
                                    Ulasan akan muncul setelah masyarakat menyelesaikan sesi konsultasi dengan advokat ini.
                                </p>
                            </div>
                        @endif
                    </section>
                </div>

                {{-- KOLOM KANAN: PANEL AKSI KONSULTASI (DESKTOP STICKY) --}}
                <aside class="lg:col-span-4">
                    <div class="rounded-[20px] border border-line bg-paper p-6 shadow-card lg:sticky lg:top-24 space-y-5">
                        <div>
                            <span class="text-[11px] font-bold uppercase tracking-wider text-ink-soft">Layanan Konsultasi Awal</span>
                            <div class="mt-2 flex items-baseline justify-between border-b border-line pb-4">
                                <span class="text-xs text-ink-soft">Tarif Reguler</span>
                                <span class="font-display text-2xl font-bold text-ink">
                                    Rp {{ number_format($advokat->tarif_konsultasi, 0, ',', '.') }}
                                    <span class="text-xs font-sans font-normal text-ink-soft">/ sesi</span>
                                </span>
                            </div>

                            <div class="mt-3 flex items-center justify-between text-xs">
                                <span class="text-ink-soft">Kuota Pro Bono (Gratis)</span>
                                @if ($advokat->sisaKuotaProBono() > 0)
                                    <span class="font-bold text-accent-dark">Sisa {{ $advokat->sisaKuotaProBono() }} kuota</span>
                                @else
                                    <span class="font-semibold text-ink-soft">Penuh bulan ini</span>
                                @endif
                            </div>
                        </div>

                        @if ($konsultasiAktif)
                            <div class="rounded-[14px] border border-emerald-200 bg-emerald-50 p-3.5 text-xs text-success">
                                Anda sudah memiliki konsultasi aktif dengan advokat ini.
                            </div>
                            <a
                                href="{{ route('konsultasi.show', $konsultasiAktif->id) }}"
                                class="flex w-full min-h-[48px] items-center justify-center rounded-full bg-accent px-6 py-3 text-sm font-bold text-white shadow-btn transition hover:bg-accent-dark"
                            >
                                Buka Konsultasi &rarr;
                            </a>
                        @elseif ($advokat->ketersediaan)
                            <a
                                href="{{ route('konsultasi.create', ['advokat' => $advokat->user_id]) }}"
                                class="flex w-full min-h-[48px] items-center justify-center rounded-full bg-accent px-6 py-3 text-sm font-bold text-white shadow-btn transition hover:bg-accent-dark hover:-translate-y-0.5 active:scale-95"
                            >
                                Ajukan Konsultasi
                            </a>
                        @else
                            <span class="flex w-full min-h-[48px] items-center justify-center rounded-full border border-line bg-ivory px-6 py-3 text-sm font-semibold text-ink-soft cursor-not-allowed">
                                Advokat Sedang Tutup
                            </span>
                        @endif

                        <a
                            href="{{ route('advokat.index') }}"
                            class="flex w-full min-h-[44px] items-center justify-center rounded-full border border-line bg-paper px-5 py-2.5 text-xs font-semibold text-ink hover:border-accent hover:text-accent transition"
                        >
                            &larr; Kembali ke Direktori Advokat
                        </a>

                        @if (auth()->check() && auth()->user()->role === 'masyarakat')
                            @if (! empty($sudahLaporAdvokat))
                                <button
                                    type="button"
                                    disabled
                                    class="flex w-full min-h-[44px] items-center justify-center gap-1.5 rounded-full border border-line bg-ivory px-5 py-2.5 text-xs font-semibold text-ink-soft cursor-not-allowed"
                                >
                                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" />
                                    </svg>
                                    Sudah dilaporkan
                                </button>
                            @else
                                <button
                                    type="button"
                                    data-lapor-trigger
                                    data-lapor-tipe="{{ \App\Models\Laporan::TARGET_ADVOKAT }}"
                                    data-lapor-id="{{ $advokat->id }}"
                                    data-lapor-label="Profil Advokat"
                                    class="flex w-full min-h-[44px] items-center justify-center gap-1.5 rounded-full border border-danger/40 bg-paper px-5 py-2.5 text-xs font-semibold text-danger transition hover:bg-red-50 cursor-pointer"
                                >
                                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 3v1.5M3 21v-6m0 0 2.77-.693a9 9 0 0 1 6.208.682l.108.054a9 9 0 0 0 6.086.71l3.114-.732a48.524 48.524 0 0 1-.005-10.499l-3.11.732a9 9 0 0 1-6.085-.711l-.108-.054a9 9 0 0 0-6.208-.682L3 4.5M3 15V4.5" />
                                    </svg>
                                    Laporkan Profil
                                </button>
                            @endif
                        @endif

                        {{-- Catatan Privasi & Batasan Layanan --}}
                        <div class="rounded-[14px] border border-line bg-ivory/60 p-3.5 text-[11px] leading-relaxed text-ink-soft space-y-1.5">
                            <p>
                                <strong class="text-ink">Transparansi Kredensial:</strong> Dokumen legalitas asli (Ijazah, BAS, KTA) diverifikasi secara internal dan disimpan di server privat sesuai standar perlindungan data pribadi.
                            </p>
                            <p>
                                Layanan berfokus pada konsultasi awal pra-litigasi; status verifikasi bukan pengesahan resmi pemerintah maupun organisasi advokat.
                            </p>
                        </div>
                    </div>
                </aside>
            </div>

            {{-- Advokat Serupa --}}
            @if ($advokatSerupa->isNotEmpty())
                <section class="mt-14 border-t border-line pt-10">
                    <div class="mb-6 flex items-center justify-between">
                        <h2 class="font-display text-2xl font-bold text-ink">
                            Advokat Terverifikasi Lainnya
                        </h2>
                        <a href="{{ route('advokat.index') }}" class="text-xs sm:text-sm font-semibold text-accent hover:text-accent-dark">
                            Lihat semua &rarr;
                        </a>
                    </div>
                    <div class="grid grid-cols-1 gap-6 md:grid-cols-2 lg:grid-cols-3">
                        @foreach ($advokatSerupa as $rekomendasi)
                            <x-advokat-card :advokat="$rekomendasi" />
                        @endforeach
                    </div>
                </section>
            @endif
        </div>
    </div>

    {{-- Sticky CTA Bar di Mobile (di atas bottom-nav, tanpa backdrop-blur sesuai baselineui.md) --}}
    <div class="fixed inset-x-0 bottom-[84px] z-30 px-3 md:hidden pointer-events-none">
        <div class="pointer-events-auto mx-auto flex max-w-md items-center justify-between gap-3 rounded-full border border-line bg-paper px-4 py-2 shadow-xl">
            <div class="min-w-0">
                <span class="block text-[10px] text-ink-soft">Tarif Reguler</span>
                <span class="block truncate text-xs font-bold text-ink">Rp {{ number_format($advokat->tarif_konsultasi, 0, ',', '.') }} / sesi</span>
            </div>
            @if ($konsultasiAktif)
                <a
                    href="{{ route('konsultasi.show', $konsultasiAktif->id) }}"
                    class="inline-flex min-h-[44px] shrink-0 items-center rounded-full bg-accent px-5 py-2 text-xs font-bold text-white shadow-btn hover:bg-accent-dark transition"
                >
                    Buka Konsultasi
                </a>
            @elseif ($advokat->ketersediaan)
                <a
                    href="{{ route('konsultasi.create', ['advokat' => $advokat->user_id]) }}"
                    class="inline-flex min-h-[44px] shrink-0 items-center rounded-full bg-accent px-5 py-2 text-xs font-bold text-white shadow-btn hover:bg-accent-dark transition"
                >
                    Ajukan Konsultasi
                </a>
            @else
                <span class="inline-flex min-h-[44px] shrink-0 items-center rounded-full border border-line bg-ivory px-4 py-2 text-xs font-semibold text-ink-soft">
                    Sedang Tutup
                </span>
            @endif
        </div>
    </div>
    @if (auth()->check() && auth()->user()->role === 'masyarakat')
        <x-modal-laporan />
    @endif
@endsection
