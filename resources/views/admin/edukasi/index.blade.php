@extends('layouts.admin')

@php
    $modeHalaman = $halamanKhusus ?? null;
    $judulHalaman = match ($modeHalaman) {
        'kamus' => 'Kamus Hukum — Admin Konsulaw',
        'peraturan' => 'Direktori Peraturan — Admin Konsulaw',
        default => 'Kelola Konten Edukasi Hukum — Admin Konsulaw',
    };
    $formFilterAction = match ($modeHalaman) {
        'kamus' => route('admin.kamus.index'),
        'peraturan' => route('admin.peraturan.index'),
        default => route('admin.edukasi.index'),
    };
    $urlPublikTerkait = $tab === 'peraturan' ? route('peraturan.index') : route('kamus.index');
@endphp

@section('title', $judulHalaman)

@section('content')
<div class="mx-auto max-w-6xl space-y-8 pb-10">
        {{-- Header Dashboard Admin Edukasi (Polos Ivory sesuai baselineui.md) --}}
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <span class="inline-flex items-center gap-1.5 rounded-full bg-accent-soft px-3.5 py-1 text-xs font-bold text-accent-dark">
                    Panel Administrator &bull; {{ $modeHalaman === 'kamus' ? 'Kamus Hukum' : ($modeHalaman === 'peraturan' ? 'Direktori Peraturan' : 'PBI-07 / LAW-17') }}
                </span>
                <h1 class="mt-2 font-display text-2xl sm:text-3xl font-bold text-ink">
                    @if ($modeHalaman === 'kamus')
                        Kelola <span class="em">Kamus Hukum</span>
                    @elseif ($modeHalaman === 'peraturan')
                        Kelola <span class="em">Peraturan</span>
                    @else
                        Kelola Konten <span class="em">Edukasi Hukum</span>
                    @endif
                </h1>
                <p class="mt-1 text-sm text-ink-soft">
                    Tambah, lihat, ubah, dan hapus istilah Kamus Hukum Populer serta Direktori Peraturan Perundang-undangan beserta dokumen PDF.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2 self-start">
                <a
                    href="{{ $urlPublikTerkait }}"
                    class="inline-flex min-h-[44px] items-center gap-1.5 rounded-full border border-line bg-paper px-4 py-2 text-xs font-semibold text-ink transition hover:border-accent hover:text-accent"
                >
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z" />
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                    </svg>
                    Lihat Halaman Publik
                </a>
                <a
                    href="{{ route('admin.home') }}"
                    class="inline-flex min-h-[44px] items-center gap-1.5 rounded-full border border-line bg-paper px-4 py-2 text-xs font-semibold text-ink transition hover:border-accent hover:text-accent"
                >
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5 3 12m0 0 7.5-7.5M3 12h18" />
                    </svg>
                    Dashboard Admin
                </a>
            </div>
        </div>

        {{-- Alert Session & Validasi --}}
        @if (session('success'))
            <div class="flex items-start gap-3 rounded-[14px] border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-success" role="status" aria-live="polite">
                <svg class="mt-0.5 h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                </svg>
                <span>{{ session('success') }}</span>
            </div>
        @endif

        @if (session('error'))
            <div class="flex items-start gap-3 rounded-[14px] border border-danger/30 bg-red-50 px-4 py-3 text-sm font-medium text-danger" role="alert" aria-live="assertive">
                <svg class="mt-0.5 h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 3.75h.008v.008H12v-.008Z" />
                </svg>
                <span>{{ session('error') }}</span>
            </div>
        @endif

        @if ($errors->any())
            <div class="rounded-[14px] border border-danger/40 bg-red-50 px-4 py-3 text-sm text-danger" role="alert" aria-live="assertive">
                <p class="font-bold">Periksa kembali isian formulir Anda:</p>
                <ul class="mt-1 list-inside list-disc space-y-0.5 text-xs">
                    @foreach ($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @if (! $tabelSiap)
            <div class="rounded-[14px] border border-warning/40 bg-amber-50 p-5 text-sm text-warning">
                <p class="font-bold">Tabel edukasi belum dimigrasi pada database aktif.</p>
                <p class="mt-1 text-xs leading-relaxed">
                    Jalankan <code class="rounded bg-white/80 px-1.5 py-0.5 font-mono text-ink">php artisan migrate</code> dan opsional <code class="rounded bg-white/80 px-1.5 py-0.5 font-mono text-ink">php artisan db:seed --class=EdukasiHukumSeeder</code> agar fitur CRUD Admin dapat menyimpan data ke tabel <code class="font-mono">kamus_hukum</code> dan <code class="font-mono">peraturan</code>.
                </p>
            </div>
        @endif

        {{-- Kartu Ringkasan Statistik --}}
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
            <div class="rounded-[20px] border border-line bg-paper p-5 shadow-card">
                <span class="text-xs font-semibold uppercase tracking-wide text-ink-soft">Total Istilah Kamus</span>
                <p class="mt-2 font-display text-3xl font-bold text-ink">{{ $totalKamus }}</p>
            </div>
            <div class="rounded-[20px] border border-line bg-paper p-5 shadow-card">
                <span class="text-xs font-semibold uppercase tracking-wide text-ink-soft">Total Peraturan</span>
                <p class="mt-2 font-display text-3xl font-bold text-accent">{{ $totalPeraturan }}</p>
            </div>
            <div class="rounded-[20px] border border-line bg-paper p-5 shadow-card">
                <span class="text-xs font-semibold uppercase tracking-wide text-ink-soft">Peraturan Ber-PDF Unggahan</span>
                <p class="mt-2 font-display text-3xl font-bold text-success">{{ $totalPeraturanPdf }}</p>
            </div>
        </div>

        {{-- Tab Utama & Bar Filter + Tombol Tambah --}}
        <section class="rounded-[20px] border border-line bg-paper p-5 sm:p-6 shadow-card space-y-6">
            <div class="flex flex-col gap-4 border-b border-line pb-5 lg:flex-row lg:items-center lg:justify-between">
                {{-- Tab Switcher --}}
                <div class="inline-flex flex-wrap items-center gap-1.5 rounded-[20px] sm:rounded-full border border-line bg-ivory p-1 self-start">
                    <a
                        href="{{ $modeHalaman !== null ? route('admin.kamus.index') : route('admin.edukasi.index', ['tab' => 'kamus']) }}"
                        class="inline-flex min-h-[40px] items-center rounded-full px-4 py-2 text-xs font-bold transition {{ $tab === 'kamus' ? 'bg-accent text-white shadow-btn' : 'text-ink-soft hover:text-ink' }}"
                    >
                        Kamus Hukum ({{ $totalKamus }})
                    </a>
                    <a
                        href="{{ $modeHalaman !== null ? route('admin.peraturan.index') : route('admin.edukasi.index', ['tab' => 'peraturan']) }}"
                        class="inline-flex min-h-[40px] items-center rounded-full px-4 py-2 text-xs font-bold transition {{ $tab === 'peraturan' ? 'bg-accent text-white shadow-btn' : 'text-ink-soft hover:text-ink' }}"
                    >
                        Direktori Peraturan ({{ $totalPeraturan }})
                    </a>
                </div>

                {{-- Filter + Tombol Tambah --}}
                <div class="flex flex-col gap-2.5 sm:flex-row sm:items-center">
                    <form method="GET" action="{{ $formFilterAction }}" class="flex flex-wrap items-center gap-2">
                        @if ($modeHalaman === null)
                            <input type="hidden" name="tab" value="{{ $tab }}">
                        @endif
                        <label for="admin-search-edukasi" class="sr-only">Cari konten edukasi</label>
                        <input
                            id="admin-search-edukasi"
                            type="search"
                            name="q"
                            value="{{ $kataKunci }}"
                            placeholder="Cari {{ $tab === 'kamus' ? 'istilah...' : 'nomor / judul...' }}"
                            class="w-full sm:w-auto min-h-[44px] rounded-[14px] border border-line bg-ivory px-3.5 text-xs text-ink placeholder:text-ink-soft/70 focus:border-accent focus:outline-none focus:ring-2 focus:ring-accent-soft"
                        >
                        <label for="admin-filter-bidang" class="sr-only">Filter bidang hukum</label>
                        <select
                            id="admin-filter-bidang"
                            name="bidang"
                            onchange="this.form.submit()"
                            class="flex-1 sm:flex-initial min-h-[44px] rounded-[14px] border border-line bg-ivory px-3 text-xs font-medium text-ink focus:border-accent focus:outline-none focus:ring-2 focus:ring-accent-soft"
                        >
                            <option value="">Semua Bidang</option>
                            @foreach ($bidangList as $b)
                                <option value="{{ $b->id }}" @selected((string) $bidangFilter === (string) $b->id)>{{ $b->nama }}</option>
                            @endforeach
                        </select>
                        <button
                            type="submit"
                            class="min-h-[44px] rounded-full border border-line bg-paper px-4 text-xs font-semibold text-ink transition hover:border-accent hover:text-accent cursor-pointer"
                        >
                            Cari
                        </button>
                    </form>

                    @if ($tabelSiap)
                        @if ($tab === 'kamus')
                            <button
                                type="button"
                                onclick="bukaModalTambahKamus()"
                                class="inline-flex w-full sm:w-auto min-h-[44px] items-center justify-center gap-1.5 rounded-full bg-accent px-5 text-xs font-bold text-white shadow-btn transition hover:bg-accent-dark cursor-pointer"
                            >
                                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                                </svg>
                                Tambah Istilah
                            </button>
                        @else
                            <button
                                type="button"
                                onclick="bukaModalTambahPeraturan()"
                                class="inline-flex w-full sm:w-auto min-h-[44px] items-center justify-center gap-1.5 rounded-full bg-accent px-5 text-xs font-bold text-white shadow-btn transition hover:bg-accent-dark cursor-pointer"
                            >
                                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                                </svg>
                                Tambah Peraturan
                            </button>
                        @endif
                    @endif
                </div>
            </div>

            {{-- ============================================================ --}}
            {{-- TAB 1: TABEL & KARTU MOBILE KAMUS HUKUM --}}
            {{-- ============================================================ --}}
            @if ($tab === 'kamus')
                @if ($kamusList->isEmpty())
                    <div class="rounded-[14px] border border-line bg-ivory/60 p-8 text-center">
                        <p class="font-display text-base font-semibold text-ink">Belum ada istilah kamus hukum</p>
                        <p class="mt-1 text-xs text-ink-soft">Klik tombol Tambah Istilah untuk mulai menambahkan materi kamus hukum populer.</p>
                    </div>
                @else
                    {{-- Desktop Table --}}
                    <div class="hidden md:block overflow-x-auto">
                        <table class="w-full text-left text-sm">
                            <thead>
                                <tr class="border-b border-line text-xs uppercase tracking-wide text-ink-soft">
                                    <th class="py-3 pr-4 font-semibold">Istilah</th>
                                    <th class="py-3 px-4 font-semibold">Bidang Hukum</th>
                                    <th class="py-3 px-4 font-semibold">Penjelasan Awam</th>
                                    <th class="py-3 pl-4 text-right font-semibold">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-line">
                                @foreach ($kamusList as $k)
                                    <tr class="hover:bg-ivory/50 transition align-top">
                                        <td class="py-3.5 pr-4 font-semibold text-ink whitespace-nowrap">
                                            {{ $k->istilah }}
                                        </td>
                                        <td class="py-3.5 px-4 whitespace-nowrap">
                                            <span class="rounded-full bg-accent-soft px-2.5 py-0.5 text-[11px] font-bold text-accent-dark">
                                                {{ $k->bidangHukum?->nama ?? 'Umum' }}
                                            </span>
                                        </td>
                                        <td class="py-3.5 px-4 text-xs text-ink-soft max-w-md">
                                            <p class="line-clamp-2 text-ink">{{ $k->arti_awam }}</p>
                                            @if ($k->contoh)
                                                <p class="mt-1 line-clamp-1 text-[11px] text-ink-soft">Contoh: {{ $k->contoh }}</p>
                                            @endif
                                        </td>
                                        <td class="py-3.5 pl-4 text-right whitespace-nowrap">
                                            <div class="inline-flex items-center gap-1.5">
                                                <button
                                                    type="button"
                                                    onclick="bukaModalLihatKamus(@js($k->istilah), @js($k->bidangHukum?->nama ?? 'Umum'), @js($k->arti_awam), @js($k->contoh ?? '—'))"
                                                    class="rounded-full border border-line bg-paper px-3 py-1.5 text-xs font-semibold text-ink transition hover:border-accent hover:text-accent cursor-pointer"
                                                >
                                                    Lihat
                                                </button>
                                                <button
                                                    type="button"
                                                    onclick="bukaModalEditKamus({{ $k->id }}, @js($k->istilah), @js($k->bidang_hukum_id ?? ''), @js($k->arti_awam), @js($k->contoh ?? ''))"
                                                    class="rounded-full border border-line bg-ivory px-3 py-1.5 text-xs font-semibold text-ink transition hover:border-accent hover:text-accent cursor-pointer"
                                                >
                                                    Ubah
                                                </button>
                                                <form method="POST" action="{{ route('admin.edukasi.kamus.destroy', $k->id) }}" onsubmit="return confirm('Hapus istilah \'{{ addslashes($k->istilah) }}\' secara permanen?')" class="inline">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button
                                                        type="submit"
                                                        class="inline-flex items-center gap-1 rounded-full border border-danger px-3 py-1.5 text-xs font-semibold text-danger transition hover:bg-red-50 cursor-pointer"
                                                    >
                                                        <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                                                            <path stroke-linecap="round" stroke-linejoin="round" d="m14.74 9-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 0 1-2.244 2.077H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 0 0-7.5 0" />
                                                        </svg>
                                                        Hapus
                                                    </button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    {{-- Mobile Cards (sesuai baselineui.md: tabel admin mobile jadi kartu) --}}
                    <div class="md:hidden space-y-3">
                        @foreach ($kamusList as $k)
                            <div class="rounded-[14px] border border-line bg-ivory p-4 space-y-2.5">
                                <div class="flex items-start justify-between gap-2">
                                    <p class="font-display font-bold text-ink">{{ $k->istilah }}</p>
                                    <span class="shrink-0 rounded-full bg-accent-soft px-2.5 py-0.5 text-[11px] font-bold text-accent-dark">
                                        {{ $k->bidangHukum?->nama ?? 'Umum' }}
                                    </span>
                                </div>
                                <p class="text-xs text-ink-soft leading-relaxed">{{ $k->arti_awam }}</p>
                                <div class="flex flex-wrap items-center gap-2 pt-1">
                                    <button
                                        type="button"
                                        onclick="bukaModalLihatKamus(@js($k->istilah), @js($k->bidangHukum?->nama ?? 'Umum'), @js($k->arti_awam), @js($k->contoh ?? '—'))"
                                        class="inline-flex min-h-[44px] items-center rounded-full border border-line bg-paper px-4 py-1.5 text-xs font-semibold text-ink cursor-pointer"
                                    >
                                        Lihat
                                    </button>
                                    <button
                                        type="button"
                                        onclick="bukaModalEditKamus({{ $k->id }}, @js($k->istilah), @js($k->bidang_hukum_id ?? ''), @js($k->arti_awam), @js($k->contoh ?? ''))"
                                        class="inline-flex min-h-[44px] items-center rounded-full border border-line bg-paper px-4 py-1.5 text-xs font-semibold text-ink cursor-pointer"
                                    >
                                        Ubah
                                    </button>
                                    <form method="POST" action="{{ route('admin.edukasi.kamus.destroy', $k->id) }}" onsubmit="return confirm('Hapus istilah ini?')" class="inline">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="inline-flex min-h-[44px] items-center rounded-full border border-danger px-4 py-1.5 text-xs font-semibold text-danger cursor-pointer">
                                            Hapus
                                        </button>
                                    </form>
                                </div>
                            </div>
                        @endforeach
                    </div>

                    @if (method_exists($kamusList, 'links'))
                        <div class="pt-2">{{ $kamusList->links() }}</div>
                    @endif
                @endif

            {{-- ============================================================ --}}
            {{-- TAB 2: TABEL & KARTU MOBILE DIREKTORI PERATURAN --}}
            {{-- ============================================================ --}}
            @else
                @if ($peraturanList->isEmpty())
                    <div class="rounded-[14px] border border-line bg-ivory/60 p-8 text-center">
                        <p class="font-display text-base font-semibold text-ink">Belum ada data peraturan</p>
                        <p class="mt-1 text-xs text-ink-soft">Klik tombol Tambah Peraturan untuk menambahkan peraturan perundang-undangan dan dokumen PDF-nya.</p>
                    </div>
                @else
                    {{-- Desktop Table --}}
                    <div class="hidden md:block overflow-x-auto">
                        <table class="w-full text-left text-sm">
                            <thead>
                                <tr class="border-b border-line text-xs uppercase tracking-wide text-ink-soft">
                                    <th class="py-3 pr-4 font-semibold">Nomor &amp; Judul</th>
                                    <th class="py-3 px-4 font-semibold">Bidang Hukum</th>
                                    <th class="py-3 px-4 font-semibold">Dokumen PDF</th>
                                    <th class="py-3 pl-4 text-right font-semibold">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-line">
                                @foreach ($peraturanList as $p)
                                    <tr class="hover:bg-ivory/50 transition align-top">
                                        <td class="py-3.5 pr-4 max-w-md">
                                            <p class="text-xs font-bold text-accent">{{ $p->nomor_tahun }}</p>
                                            <p class="font-semibold text-ink">{{ $p->judul }}</p>
                                            <p class="mt-1 line-clamp-2 text-xs text-ink-soft">{{ $p->ringkasan_awam }}</p>
                                        </td>
                                        <td class="py-3.5 px-4 whitespace-nowrap">
                                            <span class="rounded-full bg-accent-soft px-2.5 py-0.5 text-[11px] font-bold text-accent-dark">
                                                {{ $p->bidangHukum?->nama ?? 'Umum' }}
                                            </span>
                                        </td>
                                        <td class="py-3.5 px-4 whitespace-nowrap">
                                            @if ($p->file_pdf_path)
                                                <a
                                                    href="{{ route('kamus.peraturan.pdf', $p->id) }}"
                                                    target="_blank"
                                                    rel="noopener noreferrer"
                                                    class="inline-flex items-center gap-1 rounded-full border border-emerald-200 bg-emerald-50 px-2.5 py-1 text-xs font-semibold text-success hover:underline"
                                                >
                                                    <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                                                    </svg>
                                                    Lihat PDF
                                                </a>
                                            @else
                                                <a
                                                    href="{{ route('kamus.peraturan.pdf', $p->id) }}"
                                                    target="_blank"
                                                    rel="noopener noreferrer"
                                                    class="inline-flex items-center gap-1 rounded-full border border-line bg-ivory px-2.5 py-1 text-xs font-medium text-ink-soft hover:border-accent hover:text-accent"
                                                >
                                                    Ringkasan PDF
                                                </a>
                                            @endif
                                        </td>
                                        <td class="py-3.5 pl-4 text-right whitespace-nowrap">
                                            <div class="inline-flex items-center gap-1.5">
                                                <button
                                                    type="button"
                                                    onclick="bukaModalEditPeraturan({{ $p->id }}, @js($p->nomor_tahun), @js($p->judul), @js($p->bidang_hukum_id ?? ''), @js($p->ringkasan_awam), {{ $p->file_pdf_path ? 'true' : 'false' }})"
                                                    class="rounded-full border border-line bg-ivory px-3 py-1.5 text-xs font-semibold text-ink transition hover:border-accent hover:text-accent cursor-pointer"
                                                >
                                                    Ubah
                                                </button>
                                                <form method="POST" action="{{ route('admin.edukasi.peraturan.destroy', $p->id) }}" onsubmit="return confirm('Hapus peraturan \'{{ addslashes($p->nomor_tahun) }}\' secara permanen?')" class="inline">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button
                                                        type="submit"
                                                        class="inline-flex items-center gap-1 rounded-full border border-danger px-3 py-1.5 text-xs font-semibold text-danger transition hover:bg-red-50 cursor-pointer"
                                                    >
                                                        <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                                                            <path stroke-linecap="round" stroke-linejoin="round" d="m14.74 9-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 0 1-2.244 2.077H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 0 0-7.5 0" />
                                                        </svg>
                                                        Hapus
                                                    </button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    {{-- Mobile Cards --}}
                    <div class="md:hidden space-y-3">
                        @foreach ($peraturanList as $p)
                            <div class="rounded-[14px] border border-line bg-ivory p-4 space-y-2.5">
                                <div class="flex items-start justify-between gap-2">
                                    <div>
                                        <p class="text-xs font-bold text-accent">{{ $p->nomor_tahun }}</p>
                                        <p class="font-display font-bold text-ink">{{ $p->judul }}</p>
                                    </div>
                                    <span class="shrink-0 rounded-full bg-accent-soft px-2.5 py-0.5 text-[11px] font-bold text-accent-dark">
                                        {{ $p->bidangHukum?->nama ?? 'Umum' }}
                                    </span>
                                </div>
                                <p class="text-xs text-ink-soft leading-relaxed">{{ $p->ringkasan_awam }}</p>
                                <div class="flex flex-wrap items-center gap-2 pt-1">
                                    <a href="{{ route('kamus.peraturan.pdf', $p->id) }}" target="_blank" class="inline-flex min-h-[44px] items-center rounded-full border border-line bg-paper px-4 py-1.5 text-xs font-semibold text-ink">
                                        Lihat PDF
                                    </a>
                                    <button
                                        type="button"
                                        onclick="bukaModalEditPeraturan({{ $p->id }}, @js($p->nomor_tahun), @js($p->judul), @js($p->bidang_hukum_id ?? ''), @js($p->ringkasan_awam), {{ $p->file_pdf_path ? 'true' : 'false' }})"
                                        class="inline-flex min-h-[44px] items-center rounded-full border border-line bg-paper px-4 py-1.5 text-xs font-semibold text-ink cursor-pointer"
                                    >
                                        Ubah
                                    </button>
                                    <form method="POST" action="{{ route('admin.edukasi.peraturan.destroy', $p->id) }}" onsubmit="return confirm('Hapus peraturan ini?')" class="inline">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="inline-flex min-h-[44px] items-center rounded-full border border-danger px-4 py-1.5 text-xs font-semibold text-danger cursor-pointer">
                                            Hapus
                                        </button>
                                    </form>
                                </div>
                            </div>
                        @endforeach
                    </div>

                    @if (method_exists($peraturanList, 'links'))
                        <div class="pt-2">{{ $peraturanList->links() }}</div>
                    @endif
                @endif
            @endif
        </section>
</div>

{{-- ============================================================ --}}
{{-- MODAL LIHAT DETAIL KAMUS --}}
{{-- ============================================================ --}}
<div id="modal-lihat-kamus" role="dialog" aria-modal="true" class="fixed inset-0 z-50 hidden items-center justify-center bg-dark/65 p-4">
    <div class="w-full max-w-lg rounded-[20px] border border-line bg-paper p-6 shadow-2xl space-y-4">
        <div class="flex items-start justify-between gap-3 border-b border-line pb-3">
            <div>
                <span id="lihat-kamus-bidang" class="rounded-full bg-accent-soft px-2.5 py-0.5 text-[11px] font-bold text-accent-dark"></span>
                <h3 id="lihat-kamus-istilah" class="mt-2 font-display text-xl font-bold text-ink"></h3>
            </div>
            <button type="button" onclick="tutupModal('modal-lihat-kamus')" class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full border border-line text-ink-soft hover:border-accent hover:text-accent cursor-pointer" aria-label="Tutup">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" /></svg>
            </button>
        </div>
        <div>
            <p class="text-xs font-bold uppercase tracking-wider text-ink-soft">Penjelasan Bahasa Awam</p>
            <p id="lihat-kamus-arti" class="mt-1 text-sm text-ink leading-relaxed"></p>
        </div>
        <div class="rounded-[14px] border border-line bg-ivory p-4">
            <p class="text-xs font-bold uppercase tracking-wider text-ink-soft">Contoh Kasus</p>
            <p id="lihat-kamus-contoh" class="mt-1 text-xs text-ink-soft leading-relaxed"></p>
        </div>
        <div class="text-right">
            <button type="button" onclick="tutupModal('modal-lihat-kamus')" class="rounded-full bg-ink px-5 py-2 text-xs font-bold text-white cursor-pointer">Tutup</button>
        </div>
    </div>
</div>

{{-- ============================================================ --}}
{{-- MODAL TAMBAH / UBAH ISTILAH KAMUS (LAW-17) --}}
{{-- ============================================================ --}}
<div id="modal-form-kamus" role="dialog" aria-modal="true" class="fixed inset-0 z-50 hidden items-center justify-center bg-dark/65 p-4">
    <div class="w-full max-w-xl max-h-[90vh] overflow-y-auto rounded-[20px] border border-line bg-paper p-6 shadow-2xl">
        <div class="flex items-center justify-between border-b border-line pb-3">
            <h3 id="modal-kamus-title" class="font-display text-xl font-bold text-ink">Tambah Istilah Kamus Hukum</h3>
            <button type="button" onclick="tutupModal('modal-form-kamus')" class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full border border-line text-ink-soft hover:border-accent hover:text-accent cursor-pointer" aria-label="Tutup">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" /></svg>
            </button>
        </div>

        <form id="form-kamus" method="POST" action="{{ route('admin.edukasi.kamus.store') }}" class="mt-4 space-y-4">
            @csrf
            <input type="hidden" id="kamus-method" name="_method" value="POST">

            <div>
                <label for="input-kamus-istilah" class="block text-xs font-semibold text-ink mb-1.5">
                    Istilah Hukum <span class="text-danger">*</span>
                </label>
                <input
                    id="input-kamus-istilah"
                    name="istilah"
                    type="text"
                    required
                    placeholder="Contoh: Wanprestasi, Somasi, Pro Bono"
                    class="w-full min-h-[46px] rounded-[14px] border border-line bg-ivory px-4 text-sm text-ink focus:border-accent focus:outline-none focus:ring-3 focus:ring-accent-soft"
                >
            </div>

            <div>
                <label for="input-kamus-bidang" class="block text-xs font-semibold text-ink mb-1.5">
                    Bidang Hukum
                </label>
                <select
                    id="input-kamus-bidang"
                    name="bidang_hukum_id"
                    class="w-full min-h-[46px] rounded-[14px] border border-line bg-ivory px-4 text-sm text-ink focus:border-accent focus:outline-none focus:ring-3 focus:ring-accent-soft"
                >
                    <option value="">Umum (Semua Bidang)</option>
                    @foreach ($bidangList as $b)
                        <option value="{{ $b->id }}">{{ $b->nama }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="input-kamus-arti" class="block text-xs font-semibold text-ink mb-1.5">
                    Arti Bahasa Awam <span class="text-danger">*</span>
                </label>
                <textarea
                    id="input-kamus-arti"
                    name="arti_awam"
                    rows="4"
                    required
                    placeholder="Jelaskan arti istilah ini dengan bahasa sehari-hari yang mudah dipahami masyarakat..."
                    class="w-full rounded-[14px] border border-line bg-ivory p-3.5 text-sm text-ink focus:border-accent focus:outline-none focus:ring-3 focus:ring-accent-soft"
                ></textarea>
            </div>

            <div>
                <label for="input-kamus-contoh" class="block text-xs font-semibold text-ink mb-1.5">
                    Contoh Kasus Sehari-hari (Opsional)
                </label>
                <textarea
                    id="input-kamus-contoh"
                    name="contoh"
                    rows="3"
                    placeholder="Contoh situasi nyata di masyarakat kota atau desa..."
                    class="w-full rounded-[14px] border border-line bg-ivory p-3.5 text-sm text-ink focus:border-accent focus:outline-none focus:ring-3 focus:ring-accent-soft"
                ></textarea>
            </div>

            <div class="flex items-center justify-end gap-2 pt-2 border-t border-line">
                <button type="button" onclick="tutupModal('modal-form-kamus')" class="min-h-[44px] rounded-full border border-line bg-paper px-5 text-xs font-semibold text-ink cursor-pointer">
                    Batal
                </button>
                <button type="submit" id="btn-submit-kamus" class="min-h-[44px] rounded-full bg-accent px-6 text-xs font-bold text-white shadow-btn hover:bg-accent-dark cursor-pointer">
                    Simpan Istilah
                </button>
            </div>
        </form>
    </div>
</div>

{{-- ============================================================ --}}
{{-- MODAL TAMBAH / UBAH PERATURAN + UPLOAD PDF (LAW-17) --}}
{{-- ============================================================ --}}
<div id="modal-form-peraturan" role="dialog" aria-modal="true" class="fixed inset-0 z-50 hidden items-center justify-center bg-dark/65 p-4">
    <div class="w-full max-w-xl max-h-[90vh] overflow-y-auto rounded-[20px] border border-line bg-paper p-6 shadow-2xl">
        <div class="flex items-center justify-between border-b border-line pb-3">
            <h3 id="modal-peraturan-title" class="font-display text-xl font-bold text-ink">Tambah Peraturan Perundang-undangan</h3>
            <button type="button" onclick="tutupModal('modal-form-peraturan')" class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full border border-line text-ink-soft hover:border-accent hover:text-accent cursor-pointer" aria-label="Tutup">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" /></svg>
            </button>
        </div>

        <form id="form-peraturan" method="POST" action="{{ route('admin.edukasi.peraturan.store') }}" enctype="multipart/form-data" class="mt-4 space-y-4">
            @csrf
            <input type="hidden" id="peraturan-method" name="_method" value="POST">

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label for="input-peraturan-nomor" class="block text-xs font-semibold text-ink mb-1.5">
                        Nomor &amp; Tahun <span class="text-danger">*</span>
                    </label>
                    <input
                        id="input-peraturan-nomor"
                        name="nomor_tahun"
                        type="text"
                        required
                        placeholder="Contoh: UU No. 16 Tahun 2011"
                        class="w-full min-h-[46px] rounded-[14px] border border-line bg-ivory px-4 text-sm text-ink focus:border-accent focus:outline-none focus:ring-3 focus:ring-accent-soft"
                    >
                </div>

                <div>
                    <label for="input-peraturan-bidang" class="block text-xs font-semibold text-ink mb-1.5">
                        Bidang Hukum <span class="text-danger">*</span>
                    </label>
                    <select
                        id="input-peraturan-bidang"
                        name="bidang_hukum_id"
                        required
                        class="w-full min-h-[46px] rounded-[14px] border border-line bg-ivory px-4 text-sm text-ink focus:border-accent focus:outline-none focus:ring-3 focus:ring-accent-soft"
                    >
                        <option value="">— Pilih Bidang Hukum —</option>
                        @foreach ($bidangList as $b)
                            <option value="{{ $b->id }}">{{ $b->nama }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div>
                <label for="input-peraturan-judul" class="block text-xs font-semibold text-ink mb-1.5">
                    Judul / Tentang Peraturan <span class="text-danger">*</span>
                </label>
                <input
                    id="input-peraturan-judul"
                    name="judul"
                    type="text"
                    required
                    placeholder="Contoh: Bantuan Hukum"
                    class="w-full min-h-[46px] rounded-[14px] border border-line bg-ivory px-4 text-sm text-ink focus:border-accent focus:outline-none focus:ring-3 focus:ring-accent-soft"
                >
            </div>

            <div>
                <label for="input-peraturan-ringkasan" class="block text-xs font-semibold text-ink mb-1.5">
                    Ringkasan Bahasa Awam <span class="text-danger">*</span>
                </label>
                <textarea
                    id="input-peraturan-ringkasan"
                    name="ringkasan_awam"
                    rows="4"
                    required
                    placeholder="Ringkas pokok isi peraturan ini agar mudah dimengerti oleh masyarakat awam..."
                    class="w-full rounded-[14px] border border-line bg-ivory p-3.5 text-sm text-ink focus:border-accent focus:outline-none focus:ring-3 focus:ring-accent-soft"
                ></textarea>
            </div>

            <div>
                <label for="input-peraturan-pdf" class="block text-xs font-semibold text-ink mb-1.5">
                    Berkas PDF Peraturan (Opsional, format .pdf maks. 10 MB)
                </label>
                <input
                    id="input-peraturan-pdf"
                    name="file_pdf"
                    type="file"
                    accept="application/pdf,.pdf"
                    class="block w-full rounded-[14px] border border-line bg-ivory px-3.5 py-2.5 text-xs text-ink file:mr-3 file:rounded-full file:border-0 file:bg-accent-soft file:px-3.5 file:py-1.5 file:text-xs file:font-bold file:text-accent-dark"
                >
                <p class="mt-1 text-[11px] text-ink-soft">
                    Jika belum mengunggah file PDF resmi, sistem tetap menyediakan dokumen PDF ringkasan otomatis untuk diunduh masyarakat.
                </p>

                <label id="wrap-hapus-pdf" class="mt-2 hidden items-center gap-2 text-xs text-danger cursor-pointer">
                    <input type="checkbox" id="input-hapus-pdf" name="hapus_pdf" value="1" class="rounded border-line text-danger">
                    <span>Hapus berkas PDF unggahan saat ini</span>
                </label>
            </div>

            <div class="flex items-center justify-end gap-2 pt-2 border-t border-line">
                <button type="button" onclick="tutupModal('modal-form-peraturan')" class="min-h-[44px] rounded-full border border-line bg-paper px-5 text-xs font-semibold text-ink cursor-pointer">
                    Batal
                </button>
                <button type="submit" id="btn-submit-peraturan" class="min-h-[44px] rounded-full bg-accent px-6 text-xs font-bold text-white shadow-btn hover:bg-accent-dark cursor-pointer">
                    Simpan Peraturan
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    const urlStoreKamus = @js($modeHalaman === 'kamus' ? route('admin.kamus.store') : route('admin.edukasi.kamus.store'));
    const urlUpdateKamusBase = @js($modeHalaman === 'kamus' ? url('/admin/kamus') : url('/admin/edukasi/kamus'));
    const urlStorePeraturan = @js($modeHalaman === 'peraturan' ? route('admin.peraturan.store') : route('admin.edukasi.peraturan.store'));
    const urlUpdatePeraturanBase = @js($modeHalaman === 'peraturan' ? url('/admin/peraturan') : url('/admin/edukasi/peraturan'));

    function bukaModal(id) {
        const el = document.getElementById(id);
        el.classList.remove('hidden');
        el.classList.add('flex');
        document.body.classList.add('overflow-hidden');
    }

    function tutupModal(id) {
        const el = document.getElementById(id);
        el.classList.add('hidden');
        el.classList.remove('flex');
        document.body.classList.remove('overflow-hidden');
    }

    function bukaModalLihatKamus(istilah, bidang, arti, contoh) {
        document.getElementById('lihat-kamus-istilah').textContent = istilah;
        document.getElementById('lihat-kamus-bidang').textContent = bidang;
        document.getElementById('lihat-kamus-arti').textContent = arti;
        document.getElementById('lihat-kamus-contoh').textContent = contoh;
        bukaModal('modal-lihat-kamus');
    }

    function bukaModalTambahKamus() {
        document.getElementById('modal-kamus-title').textContent = 'Tambah Istilah Kamus Hukum';
        document.getElementById('btn-submit-kamus').textContent = 'Simpan Istilah';
        document.getElementById('form-kamus').action = urlStoreKamus;
        document.getElementById('kamus-method').value = 'POST';
        document.getElementById('input-kamus-istilah').value = '';
        document.getElementById('input-kamus-bidang').value = '';
        document.getElementById('input-kamus-arti').value = '';
        document.getElementById('input-kamus-contoh').value = '';
        bukaModal('modal-form-kamus');
    }

    function bukaModalEditKamus(id, istilah, bidangId, arti, contoh) {
        document.getElementById('modal-kamus-title').textContent = 'Ubah Istilah Kamus Hukum';
        document.getElementById('btn-submit-kamus').textContent = 'Simpan Perubahan';
        document.getElementById('form-kamus').action = urlUpdateKamusBase + '/' + id;
        document.getElementById('kamus-method').value = 'PUT';
        document.getElementById('input-kamus-istilah').value = istilah;
        document.getElementById('input-kamus-bidang').value = bidangId;
        document.getElementById('input-kamus-arti').value = arti;
        document.getElementById('input-kamus-contoh').value = contoh;
        bukaModal('modal-form-kamus');
    }

    function bukaModalTambahPeraturan() {
        document.getElementById('modal-peraturan-title').textContent = 'Tambah Peraturan Perundang-undangan';
        document.getElementById('btn-submit-peraturan').textContent = 'Simpan Peraturan';
        document.getElementById('form-peraturan').action = urlStorePeraturan;
        document.getElementById('peraturan-method').value = 'POST';
        document.getElementById('input-peraturan-nomor').value = '';
        document.getElementById('input-peraturan-bidang').value = '';
        document.getElementById('input-peraturan-judul').value = '';
        document.getElementById('input-peraturan-ringkasan').value = '';
        document.getElementById('input-peraturan-pdf').value = '';
        document.getElementById('input-hapus-pdf').checked = false;
        document.getElementById('wrap-hapus-pdf').classList.add('hidden');
        document.getElementById('wrap-hapus-pdf').classList.remove('flex');
        bukaModal('modal-form-peraturan');
    }

    function bukaModalEditPeraturan(id, nomorTahun, judul, bidangId, ringkasan, punyaPdf) {
        document.getElementById('modal-peraturan-title').textContent = 'Ubah Peraturan Perundang-undangan';
        document.getElementById('btn-submit-peraturan').textContent = 'Simpan Perubahan';
        document.getElementById('form-peraturan').action = urlUpdatePeraturanBase + '/' + id;
        document.getElementById('peraturan-method').value = 'PUT';
        document.getElementById('input-peraturan-nomor').value = nomorTahun;
        document.getElementById('input-peraturan-bidang').value = bidangId;
        document.getElementById('input-peraturan-judul').value = judul;
        document.getElementById('input-peraturan-ringkasan').value = ringkasan;
        document.getElementById('input-peraturan-pdf').value = '';
        document.getElementById('input-hapus-pdf').checked = false;
        const wrapHapus = document.getElementById('wrap-hapus-pdf');
        if (punyaPdf) {
            wrapHapus.classList.remove('hidden');
            wrapHapus.classList.add('flex');
        } else {
            wrapHapus.classList.add('hidden');
            wrapHapus.classList.remove('flex');
        }
        bukaModal('modal-form-peraturan');
    }

    ['modal-lihat-kamus', 'modal-form-kamus', 'modal-form-peraturan'].forEach(function (modalId) {
        document.getElementById(modalId)?.addEventListener('click', function (e) {
            if (e.target === this) {
                tutupModal(modalId);
            }
        });
    });

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            ['modal-lihat-kamus', 'modal-form-kamus', 'modal-form-peraturan'].forEach(tutupModal);
        }
    });
</script>
@endsection
