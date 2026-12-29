@extends('layouts.admin')

@section('title', 'Dashboard Admin — Konsulaw')

@section('content')
<div class="mx-auto max-w-6xl space-y-6 pb-8">
    {{-- Header Dashboard Admin --}}
    <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <span class="inline-flex items-center rounded-full bg-dark px-3 py-1 text-[11px] font-bold text-white">
                Panel Administrator
            </span>
            <h1 class="mt-2 font-display text-2xl sm:text-3xl font-bold text-ink">
                Dashboard <span class="em">Konsulaw</span>
            </h1>
            <p class="mt-1 text-sm text-ink-soft">
                Ringkasan antrean verifikasi, laporan pengguna, dan transaksi pembayaran hari ini ({{ now('Asia/Jakarta')->translatedFormat('d F Y') }}).
            </p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <a
                href="{{ route('admin.pengguna.index') }}"
                class="inline-flex min-h-[44px] items-center gap-1.5 rounded-full border border-line bg-paper px-4 py-2 text-xs font-semibold text-ink transition hover:border-accent hover:text-accent"
            >
                Kelola Pengguna
            </a>
            <a
                href="{{ route('admin.profil.edit') }}"
                class="inline-flex min-h-[44px] items-center gap-1.5 rounded-full border border-line bg-paper px-4 py-2 text-xs font-semibold text-ink transition hover:border-accent hover:text-accent"
            >
                Profil Admin
            </a>
        </div>
    </div>

    {{-- Alert Flash --}}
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

    @if ($konsultasiBerlangsungAkunNonaktif > 0)
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 rounded-[16px] border border-warning/40 bg-amber-50 px-4 py-3.5 text-xs text-warning" role="alert">
            <div class="flex items-start gap-2.5">
                <svg class="mt-0.5 h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126ZM12 15.75h.007v.008H12v-.008Z" />
                </svg>
                <span>
                    Terdapat <strong>{{ $konsultasiBerlangsungAkunNonaktif }} konsultasi berlangsung</strong> yang melibatkan akun nonaktif dan memerlukan penanganan manual.
                </span>
            </div>
            <a href="{{ route('admin.pengguna.index', ['status' => 'nonaktif']) }}" class="shrink-0 font-bold underline hover:text-ink">
                Periksa Akun Nonaktif
            </a>
        </div>
    @endif

    {{-- 4 Kartu KPI Utama Tertaut (S14 & baselineui.md §4 & §7) --}}
    <section aria-label="Ringkasan Antrean Utama" class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
        {{-- KPI 1: Advokat Menunggu Verifikasi (3 Dokumen) --}}
        <article class="flex flex-col justify-between rounded-[20px] border border-line bg-paper p-5 shadow-card">
            <div>
                <div class="flex items-center justify-between gap-2">
                    <p class="text-xs font-semibold text-ink-soft">Advokat Menunggu Verifikasi</p>
                    <span class="inline-flex h-8 w-8 items-center justify-center rounded-full bg-amber-50 text-warning">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75m-3-7.036A11.959 11.959 0 0 1 3.598 6 11.99 11.99 0 0 0 3 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285Z" />
                        </svg>
                    </span>
                </div>
                <p class="mt-3 font-display text-4xl font-bold text-ink">{{ $advokatPendingLengkap }}</p>
                <p class="mt-1 text-[11px] text-ink-soft">
                    Lengkap 3 dokumen (Ijazah, BAS, KTA)
                    @if ($advokatPendingTotal > $advokatPendingLengkap)
                        &bull; {{ $advokatPendingTotal }} total pending
                    @endif
                </p>
            </div>
            <a
                href="{{ route('admin.verifikasi.index') }}"
                class="mt-4 inline-flex min-h-[40px] items-center gap-1.5 text-xs font-bold text-accent hover:text-accent-dark transition"
            >
                <span>Buka Verifikasi Advokat</span>
                <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5 21 12m0 0-7.5 7.5M21 12H3" />
                </svg>
            </a>
        </article>

        {{-- KPI 2: Warga Pro Bono Menunggu --}}
        <article class="flex flex-col justify-between rounded-[20px] border border-line bg-paper p-5 shadow-card">
            <div>
                <div class="flex items-center justify-between gap-2">
                    <p class="text-xs font-semibold text-ink-soft">Warga Pro Bono Menunggu</p>
                    <span class="inline-flex h-8 w-8 items-center justify-center rounded-full bg-accent-soft text-accent">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 19.128a9.38 9.38 0 0 0 2.625.372 9.337 9.337 0 0 0 4.121-.952 4.125 4.125 0 0 0-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 0 1 8.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0 1 11.964-3.07M12 6.375a3.375 3.375 0 1 1-6.75 0 3.375 3.375 0 0 1 6.75 0Zm8.25 2.25a2.625 2.625 0 1 1-5.25 0 2.625 2.625 0 0 1 5.25 0Z" />
                        </svg>
                    </span>
                </div>
                <p class="mt-3 font-display text-4xl font-bold text-ink">{{ $proBonoPending }}</p>
                <p class="mt-1 text-[11px] text-ink-soft">Antrean pemeriksaan dokumen ekonomi</p>
            </div>
            <a
                href="{{ route('admin.verifikasi-probono.index') }}"
                class="mt-4 inline-flex min-h-[40px] items-center gap-1.5 text-xs font-bold text-accent hover:text-accent-dark transition"
            >
                <span>Buka Verifikasi Warga Pro Bono</span>
                <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5 21 12m0 0-7.5 7.5M21 12H3" />
                </svg>
            </a>
        </article>

        {{-- KPI 3: Laporan Baru --}}
        <article class="flex flex-col justify-between rounded-[20px] border border-line bg-paper p-5 shadow-card">
            <div>
                <div class="flex items-center justify-between gap-2">
                    <p class="text-xs font-semibold text-ink-soft">Laporan Baru</p>
                    <span class="inline-flex h-8 w-8 items-center justify-center rounded-full bg-red-50 text-danger">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 3v1.5M3 21v-6m0 0 2.77-.693a9 9 0 0 1 6.208.682l.108.054a9 9 0 0 0 6.086.71l3.114-.732a48.524 48.524 0 0 1-.005-10.499l-3.11.732a9 9 0 0 1-6.085-.711l-.108-.054a9 9 0 0 0-6.208-.682L3 4.5M3 15V4.5" />
                        </svg>
                    </span>
                </div>
                <p class="mt-3 font-display text-4xl font-bold text-ink">{{ $laporanBaru }}</p>
                <p class="mt-1 text-[11px] text-ink-soft">Menunggu peninjauan &amp; moderasi</p>
            </div>
            <a
                href="{{ route('admin.laporan.index', ['status' => 'baru']) }}"
                class="mt-4 inline-flex min-h-[40px] items-center gap-1.5 text-xs font-bold text-accent hover:text-accent-dark transition"
            >
                <span>Buka Laporan &amp; Moderasi</span>
                <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5 21 12m0 0-7.5 7.5M21 12H3" />
                </svg>
            </a>
        </article>

        {{-- KPI 4: Pembayaran Lunas Hari Ini --}}
        <article class="flex flex-col justify-between rounded-[20px] border border-line bg-paper p-5 shadow-card">
            <div>
                <div class="flex items-center justify-between gap-2">
                    <p class="text-xs font-semibold text-ink-soft">Pembayaran Lunas Hari Ini</p>
                    <span class="inline-flex h-8 w-8 items-center justify-center rounded-full bg-emerald-50 text-success">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 8.25h19.5M2.25 9h19.5m-16.5 5.25h6m-6 2.25h3m-3.75 3h15a2.25 2.25 0 0 0 2.25-2.25V6.75A2.25 2.25 0 0 0 19.5 4.5h-15a2.25 2.25 0 0 0-2.25 2.25v10.5A2.25 2.25 0 0 0 4.5 19.5Z" />
                        </svg>
                    </span>
                </div>
                <p class="mt-3 font-display text-4xl font-bold text-success">{{ $pembayaranLunasHariIni }}</p>
                <p class="mt-1 text-[11px] text-ink-soft">
                    Nominal hari ini: Rp {{ number_format($nominalLunasHariIni, 0, ',', '.') }}
                </p>
            </div>
            <a
                href="{{ route('admin.transaksi.index', ['status' => 'lunas']) }}"
                class="mt-4 inline-flex min-h-[40px] items-center gap-1.5 text-xs font-bold text-accent hover:text-accent-dark transition"
            >
                <span>Pantau Transaksi</span>
                <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5 21 12m0 0-7.5 7.5M21 12H3" />
                </svg>
            </a>
        </article>
    </section>

    {{-- Ringkasan Akun Pengguna --}}
    <section class="rounded-[20px] border border-line bg-paper p-5 sm:p-6 shadow-card">
        <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between border-b border-line pb-4">
            <div>
                <h2 class="font-display text-lg font-bold text-ink">Ringkasan Akun Platform</h2>
                <p class="text-xs text-ink-soft">Pantau sebaran peran dan kelola status aktif atau nonaktif akun.</p>
            </div>
            <a
                href="{{ route('admin.pengguna.index') }}"
                class="inline-flex min-h-[44px] items-center gap-1.5 self-start rounded-full border border-line bg-ivory px-4 py-2 text-xs font-bold text-ink transition hover:border-accent hover:text-accent"
            >
                Buka Manajemen Pengguna
            </a>
        </div>

        <div class="mt-4 grid grid-cols-2 gap-3 sm:grid-cols-4">
            <div class="rounded-[14px] border border-line bg-ivory/70 p-4">
                <p class="text-[11px] font-semibold text-ink-soft">Total Akun</p>
                <p class="mt-1 font-display text-2xl font-bold text-ink">{{ $totalUser }}</p>
            </div>
            <div class="rounded-[14px] border border-line bg-ivory/70 p-4">
                <p class="text-[11px] font-semibold text-ink-soft">Masyarakat</p>
                <p class="mt-1 font-display text-2xl font-bold text-ink">{{ $totalMasyarakat }}</p>
            </div>
            <div class="rounded-[14px] border border-line bg-ivory/70 p-4">
                <p class="text-[11px] font-semibold text-ink-soft">Advokat</p>
                <p class="mt-1 font-display text-2xl font-bold text-navy">{{ $totalAdvokat }}</p>
            </div>
            <div class="rounded-[14px] border border-line bg-ivory/70 p-4">
                <p class="text-[11px] font-semibold text-ink-soft">Akun Nonaktif</p>
                <p class="mt-1 font-display text-2xl font-bold {{ $totalUserNonaktif > 0 ? 'text-danger' : 'text-ink-soft' }}">{{ $totalUserNonaktif }}</p>
            </div>
        </div>
    </section>

    {{-- Antrean Terkini (Verifikasi Advokat & Laporan Baru) --}}
    <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
        {{-- Antrean Verifikasi Advokat --}}
        <section class="rounded-[20px] border border-line bg-paper p-5 sm:p-6 shadow-card">
            <div class="flex items-center justify-between gap-2 border-b border-line pb-3">
                <h2 class="font-display text-base font-bold text-ink">Antrean Verifikasi Advokat</h2>
                <a href="{{ route('admin.verifikasi.index') }}" class="text-xs font-semibold text-accent hover:underline">Lihat semua</a>
            </div>

            @if ($antreanAdvokatTerbaru->isEmpty())
                <p class="py-6 text-center text-xs text-ink-soft">Belum ada pengajuan verifikasi advokat yang menunggu.</p>
            @else
                <ul class="mt-3 divide-y divide-line">
                    @foreach ($antreanAdvokatTerbaru as $profil)
                        <li class="flex items-center justify-between gap-3 py-3">
                            <div class="min-w-0">
                                <p class="truncate text-sm font-bold text-ink">{{ $profil->user->nama ?? 'Advokat' }}</p>
                                <p class="text-xs text-ink-soft">
                                    {{ $profil->dokumen->count() }}/3 dokumen &bull; {{ $profil->user->wilayah->nama ?? 'Wilayah belum diisi' }}
                                </p>
                            </div>
                            <a
                                href="{{ route('admin.verifikasi.show', $profil->id) }}"
                                class="inline-flex min-h-[40px] shrink-0 items-center rounded-full border border-line bg-ivory px-3.5 text-xs font-semibold text-ink hover:border-accent hover:text-accent transition"
                            >
                                Periksa
                            </a>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>

        {{-- Laporan Baru Masuk --}}
        <section class="rounded-[20px] border border-line bg-paper p-5 sm:p-6 shadow-card">
            <div class="flex items-center justify-between gap-2 border-b border-line pb-3">
                <h2 class="font-display text-base font-bold text-ink">Laporan Baru Masuk</h2>
                <a href="{{ route('admin.laporan.index', ['status' => 'baru']) }}" class="text-xs font-semibold text-accent hover:underline">Lihat semua</a>
            </div>

            @if ($laporanTerbaru->isEmpty())
                <p class="py-6 text-center text-xs text-ink-soft">Belum ada laporan baru yang memerlukan tindak lanjut.</p>
            @else
                <ul class="mt-3 divide-y divide-line">
                    @foreach ($laporanTerbaru as $laporan)
                        <li class="flex items-start justify-between gap-3 py-3">
                            <div class="min-w-0">
                                <p class="text-xs font-bold text-ink">
                                    {{ $laporan->labelTargetTipe() }}
                                    <span class="font-normal text-ink-soft">oleh {{ $laporan->pelapor->nama ?? 'Warga' }}</span>
                                </p>
                                <p class="mt-0.5 line-clamp-1 text-xs text-ink-soft">{{ $laporan->alasan }}</p>
                            </div>
                            <a
                                href="{{ route('admin.laporan.index', ['status' => 'baru']) }}"
                                class="inline-flex min-h-[40px] shrink-0 items-center rounded-full border border-line bg-ivory px-3.5 text-xs font-semibold text-ink hover:border-accent hover:text-accent transition"
                            >
                                Tinjau
                            </a>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
    </div>
</div>
@endsection
