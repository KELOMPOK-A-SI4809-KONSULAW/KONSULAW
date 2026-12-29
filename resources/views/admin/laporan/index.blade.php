@extends('layouts.admin')

@section('title', 'Moderasi Laporan & Ulasan — Admin Konsulaw')

@section('content')
<div class="mx-auto max-w-6xl space-y-8 pb-16">
    {{-- Header Halaman --}}
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <span class="inline-flex items-center gap-1.5 rounded-full bg-accent-soft px-3.5 py-1 text-xs font-bold text-accent-dark">
                Panel Administrator &bull; FR-15 / PBI-08
            </span>
            <h1 class="mt-2 font-display text-2xl sm:text-3xl font-bold text-ink">
                Moderasi <span class="em">Laporan &amp; Ulasan</span>
            </h1>
            <p class="mt-1 text-sm text-ink-soft">
                Tinjau laporan masyarakat terkait profil advokat, layanan konsultasi, dan moderasi ulasan untuk menjaga kualitas platform.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2 self-start">
            <a
                href="{{ route('admin.profil.edit', ['tab' => 'manajemen-pengguna']) }}"
                class="inline-flex min-h-[40px] items-center gap-1.5 rounded-full border border-line bg-paper px-4 py-2 text-xs font-semibold text-ink transition hover:border-accent hover:text-accent"
            >
                Daftar Pengguna
            </a>
            <a
                href="{{ route('admin.profil.edit') }}"
                class="inline-flex min-h-[40px] items-center gap-1.5 rounded-full border border-line bg-paper px-4 py-2 text-xs font-semibold text-ink transition hover:border-accent hover:text-accent"
            >
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5 3 12m0 0 7.5-7.5M3 12h18" />
                </svg>
                Profil Admin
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
            <p class="font-bold">Periksa kembali pilihan tindak lanjut:</p>
            <ul class="mt-1 list-inside list-disc space-y-0.5 text-xs">
                @foreach ($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @if (! $tabelSiap)
        <div class="rounded-[14px] border border-warning/40 bg-amber-50 p-5 text-sm text-warning">
            <p class="font-bold">Tabel laporan atau ulasan belum tersedia pada database aktif.</p>
            <p class="mt-1 text-xs leading-relaxed">
                Jalankan <code class="rounded bg-white/80 px-1.5 py-0.5 font-mono text-ink">php artisan migrate</code> agar modul moderasi dapat digunakan.
            </p>
        </div>
    @endif

    {{-- Kartu Ringkasan Statistik --}}
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <div class="rounded-[20px] border border-line bg-paper p-5 shadow-card">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold uppercase tracking-wide text-ink-soft">Laporan Baru</span>
                <x-badge-status status="baru" />
            </div>
            <p class="mt-2 font-display text-3xl font-bold text-ink">{{ $totalBaru }}</p>
        </div>

        <div class="rounded-[20px] border border-line bg-paper p-5 shadow-card">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold uppercase tracking-wide text-ink-soft">Sedang Diproses</span>
                <x-badge-status status="diproses" />
            </div>
            <p class="mt-2 font-display text-3xl font-bold text-info">{{ $totalDiproses }}</p>
        </div>

        <div class="rounded-[20px] border border-line bg-paper p-5 shadow-card">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold uppercase tracking-wide text-ink-soft">Laporan Selesai</span>
                <x-badge-status status="selesai" />
            </div>
            <p class="mt-2 font-display text-3xl font-bold text-success">{{ $totalSelesai }}</p>
        </div>

        <div class="rounded-[20px] border border-line bg-paper p-5 shadow-card">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold uppercase tracking-wide text-ink-soft">Ulasan Ditolak</span>
                <x-badge-status status="ditolak" />
            </div>
            <p class="mt-2 font-display text-3xl font-bold text-danger">{{ $totalUlasanDitolak }}</p>
        </div>
    </div>

    {{-- Kontainer Tab & Filter --}}
    <section class="rounded-[20px] border border-line bg-paper p-5 sm:p-6 shadow-card space-y-6">
        <div class="flex flex-col gap-4 border-b border-line pb-5 lg:flex-row lg:items-center lg:justify-between">
            {{-- Tab Switcher --}}
            <div class="inline-flex flex-wrap items-center gap-1.5 rounded-[20px] sm:rounded-full border border-line bg-ivory p-1 self-start">
                <a
                    href="{{ route('admin.laporan.index', ['tab' => 'laporan']) }}"
                    class="inline-flex min-h-[40px] items-center rounded-full px-4 py-2 text-xs font-bold transition {{ $tab === 'laporan' ? 'bg-accent text-white shadow-btn' : 'text-ink-soft hover:text-ink' }}"
                >
                    Laporan Pengguna ({{ $totalBaru + $totalDiproses + $totalSelesai }})
                </a>
                <a
                    href="{{ route('admin.laporan.index', ['tab' => 'ulasan']) }}"
                    class="inline-flex min-h-[40px] items-center rounded-full px-4 py-2 text-xs font-bold transition {{ $tab === 'ulasan' ? 'bg-accent text-white shadow-btn' : 'text-ink-soft hover:text-ink' }}"
                >
                    Moderasi Ulasan
                </a>
            </div>

            {{-- Form Pencarian & Filter --}}
            <form method="GET" action="{{ route('admin.laporan.index') }}" class="flex flex-wrap items-center gap-2">
                <input type="hidden" name="tab" value="{{ $tab }}">

                <label for="admin-search-moderasi" class="sr-only">Cari laporan atau ulasan</label>
                <input
                    id="admin-search-moderasi"
                    type="search"
                    name="q"
                    value="{{ $kataKunci }}"
                    placeholder="{{ $tab === 'laporan' ? 'Cari pelapor / alasan...' : 'Cari komentar / nama...' }}"
                    class="w-full sm:w-auto min-h-[44px] rounded-[14px] border border-line bg-ivory px-3.5 text-xs text-ink placeholder:text-ink-soft/70 focus:border-accent focus:outline-none focus:ring-2 focus:ring-accent-soft"
                >

                @if ($tab === 'laporan')
                    <label for="filter-status-laporan" class="sr-only">Filter status laporan</label>
                    <select
                        id="filter-status-laporan"
                        name="status"
                        onchange="this.form.submit()"
                        class="flex-1 sm:flex-initial min-h-[44px] rounded-[14px] border border-line bg-ivory px-3 text-xs font-medium text-ink focus:border-accent focus:outline-none focus:ring-2 focus:ring-accent-soft"
                    >
                        <option value="semua" @selected($filterStatus === 'semua')>Semua Status</option>
                        <option value="baru" @selected($filterStatus === 'baru')>Baru</option>
                        <option value="diproses" @selected($filterStatus === 'diproses')>Diproses</option>
                        <option value="selesai" @selected($filterStatus === 'selesai')>Selesai</option>
                    </select>

                    <label for="filter-tipe-laporan" class="sr-only">Filter tipe target</label>
                    <select
                        id="filter-tipe-laporan"
                        name="target_tipe"
                        onchange="this.form.submit()"
                        class="flex-1 sm:flex-initial min-h-[44px] rounded-[14px] border border-line bg-ivory px-3 text-xs font-medium text-ink focus:border-accent focus:outline-none focus:ring-2 focus:ring-accent-soft"
                    >
                        <option value="semua" @selected($filterTipe === 'semua')>Semua Target</option>
                        <option value="advokat" @selected($filterTipe === 'advokat')>Profil Advokat</option>
                        <option value="layanan" @selected($filterTipe === 'layanan')>Layanan Konsultasi</option>
                        <option value="ulasan" @selected($filterTipe === 'ulasan')>Ulasan Klien</option>
                    </select>
                @else
                    <label for="filter-status-ulasan" class="sr-only">Filter status moderasi ulasan</label>
                    <select
                        id="filter-status-ulasan"
                        name="status_moderasi"
                        onchange="this.form.submit()"
                        class="flex-1 sm:flex-initial min-h-[44px] rounded-[14px] border border-line bg-ivory px-3 text-xs font-medium text-ink focus:border-accent focus:outline-none focus:ring-2 focus:ring-accent-soft"
                    >
                        <option value="semua" @selected($filterModerasi === 'semua')>Semua Status</option>
                        <option value="disetujui" @selected($filterModerasi === 'disetujui')>Disetujui</option>
                        <option value="pending" @selected($filterModerasi === 'pending')>Menunggu</option>
                        <option value="ditolak" @selected($filterModerasi === 'ditolak')>Ditolak</option>
                    </select>
                @endif

                <button
                    type="submit"
                    class="min-h-[44px] rounded-full border border-line bg-paper px-4 text-xs font-semibold text-ink transition hover:border-accent hover:text-accent cursor-pointer"
                >
                    Cari
                </button>

                @if ($kataKunci !== '' || $filterStatus !== 'semua' || $filterTipe !== 'semua' || $filterModerasi !== 'semua')
                    <a
                        href="{{ route('admin.laporan.index', ['tab' => $tab]) }}"
                        class="inline-flex min-h-[44px] items-center rounded-full border border-line bg-ivory px-3.5 text-xs font-semibold text-ink-soft hover:text-accent transition"
                    >
                        Reset
                    </a>
                @endif
            </form>
        </div>

        {{-- ============================================================ --}}
        {{-- TAB 1: DAFTAR LAPORAN PENGGUNA                               --}}
        {{-- ============================================================ --}}
        @if ($tab === 'laporan')
            @if ($laporanList->isEmpty())
                <div class="rounded-[14px] border border-line bg-ivory/60 p-8 text-center">
                    <svg class="mx-auto mb-2 h-10 w-10 text-ink-soft/60" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                    </svg>
                    <p class="font-display text-base font-semibold text-ink">Belum ada laporan yang cocok</p>
                    <p class="mt-1 text-xs text-ink-soft">Laporan masyarakat terkait advokat, layanan konsultasi, atau ulasan akan muncul di sini.</p>
                </div>
            @else
                {{-- Desktop Table --}}
                <div class="hidden md:block overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead>
                            <tr class="border-b border-line text-xs uppercase tracking-wide text-ink-soft">
                                <th class="py-3 pr-4 font-semibold">Pelapor</th>
                                <th class="py-3 px-4 font-semibold">Target &amp; Konteks</th>
                                <th class="py-3 px-4 font-semibold">Alasan Laporan</th>
                                <th class="py-3 px-4 font-semibold">Status &amp; Petugas</th>
                                <th class="py-3 pl-4 text-right font-semibold">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-line">
                            @foreach ($laporanList as $item)
                                @php
                                    $pelaporNama = $item->pelapor?->nama ?? $item->pelapor?->name ?? 'Pengguna';
                                    $target = $item->target_detail;
                                    $ringkasanTarget = 'Target #' . $item->target_id . ' (data tidak ditemukan)';
                                    $tautanTarget = null;

                                    if ($item->target_tipe === \App\Models\Laporan::TARGET_ADVOKAT && $target) {
                                        $namaAdv = $target->user?->nama ?? $target->user?->name ?? 'Advokat';
                                        $ringkasanTarget = $namaAdv . ($target->no_kta ? ' • KTA ' . $target->no_kta : '');
                                        if ($target->isTerverifikasi() && $target->tersedia && $target->user?->status_akun === 'aktif') {
                                            $tautanTarget = route('advokat.show', $target->id);
                                        }
                                    } elseif ($item->target_tipe === \App\Models\Laporan::TARGET_LAYANAN && $target) {
                                        $advNama = $target->advokat?->nama ?? 'Advokat';
                                        $ringkasanTarget = ($target->judul ?? 'Konsultasi #' . $target->id) . ' — ' . $advNama;
                                    } elseif ($item->target_tipe === \App\Models\Laporan::TARGET_ULASAN && $target) {
                                        $advNama = $target->advokat?->nama ?? 'Advokat';
                                        $komentar = \Illuminate\Support\Str::limit((string) ($target->komentar ?: 'Tanpa komentar'), 75);
                                        $ringkasanTarget = "Rating {$target->rating}/5 untuk {$advNama}: \"{$komentar}\" ({$target->labelStatusModerasi()})";
                                    }
                                @endphp
                                <tr class="hover:bg-ivory/50 transition align-top">
                                    <td class="py-3.5 pr-4">
                                        <p class="font-semibold text-ink">{{ $pelaporNama }}</p>
                                        <p class="text-xs text-ink-soft">{{ $item->pelapor?->email ?? '—' }}</p>
                                        <p class="mt-0.5 text-[11px] text-ink-soft">{{ $item->created_at?->translatedFormat('d M Y, H:i') ?? '—' }}</p>
                                    </td>
                                    <td class="py-3.5 px-4 max-w-xs">
                                        <span class="inline-flex rounded-full border border-line bg-ivory px-2.5 py-0.5 text-[11px] font-bold text-ink">
                                            {{ $item->labelTargetTipe() }}
                                        </span>
                                        <p class="mt-1.5 text-xs text-ink leading-relaxed">{{ $ringkasanTarget }}</p>
                                        @if ($tautanTarget)
                                            <a href="{{ $tautanTarget }}" target="_blank" class="mt-1 inline-block text-[11px] font-semibold text-accent hover:underline">
                                                Lihat profil advokat &rarr;
                                            </a>
                                        @endif
                                    </td>
                                    <td class="py-3.5 px-4 max-w-sm">
                                        <p class="text-xs text-ink leading-relaxed whitespace-pre-line">{{ \Illuminate\Support\Str::limit($item->alasan, 160) }}</p>
                                    </td>
                                    <td class="py-3.5 px-4">
                                        <x-badge-status :status="$item->status" />
                                        @if ($item->petugas)
                                            <p class="mt-1.5 text-[11px] text-ink-soft">
                                                Oleh: <strong class="text-ink">{{ $item->petugas->nama ?? $item->petugas->name }}</strong>
                                            </p>
                                        @endif
                                    </td>
                                    <td class="py-3.5 pl-4 text-right">
                                        <button
                                            type="button"
                                            onclick="bukaModalLaporan(this)"
                                            data-id="{{ $item->id }}"
                                            data-pelapor="{{ $pelaporNama }}"
                                            data-tipe="{{ $item->target_tipe }}"
                                            data-tipe-label="{{ $item->labelTargetTipe() }}"
                                            data-target-ringkas="{{ $ringkasanTarget }}"
                                            data-alasan="{{ $item->alasan }}"
                                            data-status="{{ $item->status }}"
                                            class="inline-flex min-h-[40px] items-center gap-1.5 rounded-full bg-accent px-4 py-1.5 text-xs font-bold text-white shadow-btn transition hover:bg-accent-dark cursor-pointer"
                                        >
                                            Tindak Lanjut
                                        </button>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                {{-- Mobile Cards --}}
                <div class="md:hidden space-y-3">
                    @foreach ($laporanList as $item)
                        @php
                            $pelaporNama = $item->pelapor?->nama ?? $item->pelapor?->name ?? 'Pengguna';
                            $target = $item->target_detail;
                            $ringkasanTarget = 'Target #' . $item->target_id . ' (data tidak ditemukan)';

                            if ($item->target_tipe === \App\Models\Laporan::TARGET_ADVOKAT && $target) {
                                $namaAdv = $target->user?->nama ?? $target->user?->name ?? 'Advokat';
                                $ringkasanTarget = $namaAdv . ($target->no_kta ? ' • KTA ' . $target->no_kta : '');
                            } elseif ($item->target_tipe === \App\Models\Laporan::TARGET_LAYANAN && $target) {
                                $advNama = $target->advokat?->nama ?? 'Advokat';
                                $ringkasanTarget = ($target->judul ?? 'Konsultasi #' . $target->id) . ' — ' . $advNama;
                            } elseif ($item->target_tipe === \App\Models\Laporan::TARGET_ULASAN && $target) {
                                $advNama = $target->advokat?->nama ?? 'Advokat';
                                $komentar = \Illuminate\Support\Str::limit((string) ($target->komentar ?: 'Tanpa komentar'), 75);
                                $ringkasanTarget = "Rating {$target->rating}/5 untuk {$advNama}: \"{$komentar}\" ({$target->labelStatusModerasi()})";
                            }
                        @endphp
                        <article class="rounded-[14px] border border-line bg-ivory p-4 space-y-2.5">
                            <div class="flex items-start justify-between gap-2">
                                <div>
                                    <span class="inline-flex rounded-full border border-line bg-paper px-2.5 py-0.5 text-[11px] font-bold text-ink">
                                        {{ $item->labelTargetTipe() }}
                                    </span>
                                    <p class="mt-1 text-sm font-bold text-ink">{{ $pelaporNama }}</p>
                                    <p class="text-[11px] text-ink-soft">{{ $item->created_at?->translatedFormat('d M Y, H:i') ?? '—' }}</p>
                                </div>
                                <x-badge-status :status="$item->status" />
                            </div>

                            <p class="text-xs font-semibold text-ink">{{ $ringkasanTarget }}</p>
                            <p class="rounded-[12px] border border-line bg-paper p-3 text-xs text-ink-soft leading-relaxed">
                                {{ $item->alasan }}
                            </p>

                            <div class="flex items-center justify-between gap-2 pt-1">
                                <span class="text-[11px] text-ink-soft">
                                    {{ $item->petugas ? 'Ditangani: ' . ($item->petugas->nama ?? $item->petugas->name) : 'Belum ditangani' }}
                                </span>
                                <button
                                    type="button"
                                    onclick="bukaModalLaporan(this)"
                                    data-id="{{ $item->id }}"
                                    data-pelapor="{{ $pelaporNama }}"
                                    data-tipe="{{ $item->target_tipe }}"
                                    data-tipe-label="{{ $item->labelTargetTipe() }}"
                                    data-target-ringkas="{{ $ringkasanTarget }}"
                                    data-alasan="{{ $item->alasan }}"
                                    data-status="{{ $item->status }}"
                                    class="inline-flex min-h-[44px] items-center rounded-full bg-accent px-4 py-2 text-xs font-bold text-white shadow-btn hover:bg-accent-dark cursor-pointer"
                                >
                                    Tindak Lanjut
                                </button>
                            </div>
                        </article>
                    @endforeach
                </div>

                <div class="pt-2">
                    {{ $laporanList->links() }}
                </div>
            @endif

        {{-- ============================================================ --}}
        {{-- TAB 2: MODERASI ULASAN                                       --}}
        {{-- ============================================================ --}}
        @else
            @if ($ulasanList->isEmpty())
                <div class="rounded-[14px] border border-line bg-ivory/60 p-8 text-center">
                    <svg class="mx-auto mb-2 h-10 w-10 text-ink-soft/60" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M11.48 3.499a.562.562 0 0 1 1.04 0l2.125 5.111a.563.563 0 0 0 .475.345l5.518.442c.499.04.701.663.321.988l-4.204 3.602a.563.563 0 0 0-.182.557l1.285 5.385a.562.562 0 0 1-.84.61l-4.725-2.885a.562.562 0 0 0-.586 0L6.982 20.54a.562.562 0 0 1-.84-.61l1.285-5.386a.562.562 0 0 0-.182-.557l-4.204-3.602a.562.562 0 0 1 .321-.988l5.518-.442a.563.563 0 0 0 .475-.345L11.48 3.5Z" />
                    </svg>
                    <p class="font-display text-base font-semibold text-ink">Belum ada ulasan yang cocok</p>
                    <p class="mt-1 text-xs text-ink-soft">Ulasan klien setelah konsultasi selesai akan tampil di sini untuk dimoderasi.</p>
                </div>
            @else
                {{-- Desktop Table --}}
                <div class="hidden md:block overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead>
                            <tr class="border-b border-line text-xs uppercase tracking-wide text-ink-soft">
                                <th class="py-3 pr-4 font-semibold">Pengulas &amp; Advokat</th>
                                <th class="py-3 px-4 font-semibold">Penilaian &amp; Komentar</th>
                                <th class="py-3 px-4 font-semibold">Laporan Aktif</th>
                                <th class="py-3 px-4 font-semibold">Status</th>
                                <th class="py-3 pl-4 text-right font-semibold">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-line">
                            @foreach ($ulasanList as $ulasan)
                                @php
                                    $pengulasNama = $ulasan->masyarakat?->nama ?? $ulasan->masyarakat?->name ?? 'Masyarakat';
                                    $advokatNama = $ulasan->advokat?->nama ?? $ulasan->advokat?->name ?? 'Advokat';
                                    $laporanAktifCount = (int) ($ulasan->jumlah_laporan_aktif ?? 0);
                                @endphp
                                <tr class="hover:bg-ivory/50 transition align-top">
                                    <td class="py-3.5 pr-4">
                                        <p class="font-semibold text-ink">{{ $pengulasNama }}</p>
                                        <p class="text-xs text-ink-soft">Untuk: <strong class="text-ink">{{ $advokatNama }}</strong></p>
                                        <p class="mt-0.5 text-[11px] text-ink-soft">{{ $ulasan->created_at?->translatedFormat('d M Y') ?? '—' }}</p>
                                    </td>
                                    <td class="py-3.5 px-4 max-w-md">
                                        <span class="inline-flex items-center gap-1 rounded-full border border-amber-200 bg-amber-50 px-2.5 py-0.5 text-xs font-bold text-amber-800">
                                            {{ $ulasan->rating }}.0 / 5.0
                                        </span>
                                        <p class="mt-1.5 text-xs text-ink leading-relaxed">
                                            {{ $ulasan->komentar ?: 'Tidak ada komentar tertulis.' }}
                                        </p>
                                    </td>
                                    <td class="py-3.5 px-4">
                                        @if ($laporanAktifCount > 0)
                                            <span class="inline-flex rounded-full border border-danger bg-red-50 px-2.5 py-0.5 text-xs font-bold text-danger">
                                                {{ $laporanAktifCount }} laporan aktif
                                            </span>
                                        @else
                                            <span class="text-xs text-ink-soft">Tidak ada</span>
                                        @endif
                                    </td>
                                    <td class="py-3.5 px-4">
                                        <x-badge-status :status="$ulasan->status_moderasi" />
                                    </td>
                                    <td class="py-3.5 pl-4 text-right">
                                        <button
                                            type="button"
                                            onclick="bukaModalUlasan(this)"
                                            data-id="{{ $ulasan->id }}"
                                            data-pengulas="{{ $pengulasNama }}"
                                            data-advokat="{{ $advokatNama }}"
                                            data-rating="{{ $ulasan->rating }}"
                                            data-komentar="{{ $ulasan->komentar ?? '' }}"
                                            data-status="{{ $ulasan->status_moderasi }}"
                                            data-laporan-aktif="{{ $laporanAktifCount }}"
                                            class="inline-flex min-h-[40px] items-center rounded-full border border-line bg-paper px-4 py-1.5 text-xs font-bold text-ink transition hover:border-accent hover:text-accent cursor-pointer"
                                        >
                                            Moderasi
                                        </button>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                {{-- Mobile Cards --}}
                <div class="md:hidden space-y-3">
                    @foreach ($ulasanList as $ulasan)
                        @php
                            $pengulasNama = $ulasan->masyarakat?->nama ?? $ulasan->masyarakat?->name ?? 'Masyarakat';
                            $advokatNama = $ulasan->advokat?->nama ?? $ulasan->advokat?->name ?? 'Advokat';
                            $laporanAktifCount = (int) ($ulasan->jumlah_laporan_aktif ?? 0);
                        @endphp
                        <article class="rounded-[14px] border border-line bg-ivory p-4 space-y-2.5">
                            <div class="flex items-start justify-between gap-2">
                                <div>
                                    <p class="text-sm font-bold text-ink">{{ $pengulasNama }}</p>
                                    <p class="text-xs text-ink-soft">Advokat: <strong class="text-ink">{{ $advokatNama }}</strong></p>
                                </div>
                                <x-badge-status :status="$ulasan->status_moderasi" />
                            </div>

                            <div class="flex flex-wrap items-center gap-2">
                                <span class="inline-flex items-center rounded-full border border-amber-200 bg-amber-50 px-2.5 py-0.5 text-xs font-bold text-amber-800">
                                    {{ $ulasan->rating }}.0 / 5.0
                                </span>
                                @if ($laporanAktifCount > 0)
                                    <span class="inline-flex rounded-full border border-danger bg-red-50 px-2.5 py-0.5 text-xs font-bold text-danger">
                                        {{ $laporanAktifCount }} laporan aktif
                                    </span>
                                @endif
                            </div>

                            <p class="rounded-[12px] border border-line bg-paper p-3 text-xs text-ink-soft leading-relaxed">
                                {{ $ulasan->komentar ?: 'Tidak ada komentar tertulis.' }}
                            </p>

                            <div class="flex justify-end">
                                <button
                                    type="button"
                                    onclick="bukaModalUlasan(this)"
                                    data-id="{{ $ulasan->id }}"
                                    data-pengulas="{{ $pengulasNama }}"
                                    data-advokat="{{ $advokatNama }}"
                                    data-rating="{{ $ulasan->rating }}"
                                    data-komentar="{{ $ulasan->komentar ?? '' }}"
                                    data-status="{{ $ulasan->status_moderasi }}"
                                    data-laporan-aktif="{{ $laporanAktifCount }}"
                                    class="inline-flex min-h-[44px] items-center rounded-full border border-line bg-paper px-4 py-2 text-xs font-bold text-ink hover:border-accent hover:text-accent cursor-pointer"
                                >
                                    Moderasi
                                </button>
                            </div>
                        </article>
                    @endforeach
                </div>

                <div class="pt-2">
                    {{ $ulasanList->links() }}
                </div>
            @endif
        @endif
    </section>
</div>

{{-- ============================================================ --}}
{{-- MODAL TINDAK LANJUT LAPORAN                                  --}}
{{-- ============================================================ --}}
<div id="modal-tindak-lanjut-laporan" role="dialog" aria-modal="true" aria-labelledby="modal-laporan-title" class="fixed inset-0 z-50 hidden items-center justify-center bg-ink/50 p-4">
    <div class="w-full max-w-xl max-h-[90vh] overflow-y-auto rounded-[20px] border border-line bg-paper p-6 shadow-xl space-y-5">
        <div class="flex items-start justify-between gap-4 border-b border-line pb-3">
            <div>
                <span id="laporan-modal-tipe" class="inline-flex rounded-full bg-accent-soft px-3 py-0.5 text-[11px] font-bold text-accent-dark"></span>
                <h2 id="modal-laporan-title" class="mt-2 font-display text-xl font-bold text-ink">Tindak Lanjut Laporan</h2>
            </div>
            <button type="button" onclick="tutupModal('modal-tindak-lanjut-laporan')" class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full text-ink-soft hover:bg-ivory hover:text-ink cursor-pointer" aria-label="Tutup modal">
                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                </svg>
            </button>
        </div>

        <div class="space-y-3 rounded-[14px] border border-line bg-ivory/70 p-4 text-xs">
            <p><span class="font-semibold text-ink-soft">Pelapor:</span> <strong id="laporan-modal-pelapor" class="text-ink"></strong></p>
            <p><span class="font-semibold text-ink-soft">Target Dilaporkan:</span> <span id="laporan-modal-target" class="text-ink"></span></p>
            <div>
                <p class="font-semibold text-ink-soft mb-1">Alasan Lengkap:</p>
                <p id="laporan-modal-alasan" class="text-ink leading-relaxed whitespace-pre-line"></p>
            </div>
        </div>

        <form id="form-tindak-lanjut-laporan" method="POST" action="" class="space-y-4">
            @csrf
            @method('PATCH')

            <div>
                <label for="input-laporan-status" class="block text-xs font-semibold text-ink mb-1.5">
                    Status Penanganan <span class="text-danger">*</span>
                </label>
                <select
                    id="input-laporan-status"
                    name="status"
                    required
                    class="w-full min-h-[46px] rounded-[14px] border border-line bg-ivory px-3.5 text-sm font-medium text-ink focus:border-accent focus:outline-none focus:ring-2 focus:ring-accent-soft"
                >
                    <option value="baru">Baru</option>
                    <option value="diproses">Diproses</option>
                    <option value="selesai">Selesai</option>
                </select>
            </div>

            <div id="wrap-aksi-ulasan" class="hidden rounded-[14px] border border-line bg-ivory p-4 space-y-2">
                <label for="input-aksi-ulasan" class="block text-xs font-semibold text-ink">
                    Tindakan terhadap Ulasan Terlapor
                </label>
                <select
                    id="input-aksi-ulasan"
                    name="aksi_ulasan"
                    class="w-full min-h-[44px] rounded-[14px] border border-line bg-paper px-3.5 text-xs font-medium text-ink focus:border-accent focus:outline-none focus:ring-2 focus:ring-accent-soft"
                >
                    <option value="pertahankan">Pertahankan status ulasan saat ini</option>
                    <option value="sembunyikan">Tolak &amp; sembunyikan ulasan dari publik (sinkronkan rating)</option>
                </select>
                <p class="text-[11px] text-ink-soft">
                    Jika disembunyikan, ulasan tidak lagi dihitung pada rata-rata rating advokat.
                </p>
            </div>

            <div class="flex items-center justify-end gap-2 pt-2 border-t border-line">
                <button type="button" onclick="tutupModal('modal-tindak-lanjut-laporan')" class="min-h-[44px] rounded-full border border-line bg-paper px-5 text-xs font-semibold text-ink cursor-pointer">
                    Batal
                </button>
                <button type="submit" class="min-h-[44px] rounded-full bg-accent px-6 text-xs font-bold text-white shadow-btn hover:bg-accent-dark cursor-pointer">
                    Simpan Tindak Lanjut
                </button>
            </div>
        </form>
    </div>
</div>

{{-- ============================================================ --}}
{{-- MODAL MODERASI ULASAN                                        --}}
{{-- ============================================================ --}}
<div id="modal-moderasi-ulasan" role="dialog" aria-modal="true" aria-labelledby="modal-ulasan-title" class="fixed inset-0 z-50 hidden items-center justify-center bg-ink/50 p-4">
    <div class="w-full max-w-xl max-h-[90vh] overflow-y-auto rounded-[20px] border border-line bg-paper p-6 shadow-xl space-y-5">
        <div class="flex items-start justify-between gap-4 border-b border-line pb-3">
            <div>
                <span class="inline-flex rounded-full bg-accent-soft px-3 py-0.5 text-[11px] font-bold text-accent-dark">Moderasi Ulasan</span>
                <h2 id="modal-ulasan-title" class="mt-2 font-display text-xl font-bold text-ink">Kelola Status Ulasan</h2>
            </div>
            <button type="button" onclick="tutupModal('modal-moderasi-ulasan')" class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full text-ink-soft hover:bg-ivory hover:text-ink cursor-pointer" aria-label="Tutup modal">
                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                </svg>
            </button>
        </div>

        <div class="space-y-2 rounded-[14px] border border-line bg-ivory/70 p-4 text-xs">
            <p><span class="font-semibold text-ink-soft">Pengulas:</span> <strong id="ulasan-modal-pengulas" class="text-ink"></strong></p>
            <p><span class="font-semibold text-ink-soft">Advokat:</span> <strong id="ulasan-modal-advokat" class="text-ink"></strong> &bull; <span id="ulasan-modal-rating" class="font-bold text-amber-700"></span></p>
            <p id="ulasan-modal-komentar" class="pt-1 text-ink leading-relaxed whitespace-pre-line"></p>
        </div>

        <form id="form-moderasi-ulasan" method="POST" action="" class="space-y-4">
            @csrf
            @method('PATCH')

            <div>
                <label for="input-status-moderasi" class="block text-xs font-semibold text-ink mb-1.5">
                    Status Moderasi <span class="text-danger">*</span>
                </label>
                <select
                    id="input-status-moderasi"
                    name="status_moderasi"
                    required
                    class="w-full min-h-[46px] rounded-[14px] border border-line bg-ivory px-3.5 text-sm font-medium text-ink focus:border-accent focus:outline-none focus:ring-2 focus:ring-accent-soft"
                >
                    <option value="disetujui">Disetujui (Tampil di publik &amp; dihitung di rating)</option>
                    <option value="pending">Menunggu</option>
                    <option value="ditolak">Ditolak (Disembunyikan dari publik)</option>
                </select>
            </div>

            <label id="wrap-tutup-laporan-ulasan" class="hidden items-center gap-2 rounded-[14px] border border-line bg-ivory px-4 py-3 text-xs text-ink cursor-pointer">
                <input type="checkbox" id="input-tutup-laporan-ulasan" name="tandai_laporan_selesai" value="1" class="rounded border-line text-accent">
                <span>Sekaligus tandai laporan aktif pada ulasan ini sebagai <strong>Selesai</strong></span>
            </label>

            <div class="flex items-center justify-end gap-2 pt-2 border-t border-line">
                <button type="button" onclick="tutupModal('modal-moderasi-ulasan')" class="min-h-[44px] rounded-full border border-line bg-paper px-5 text-xs font-semibold text-ink cursor-pointer">
                    Batal
                </button>
                <button type="submit" class="min-h-[44px] rounded-full bg-accent px-6 text-xs font-bold text-white shadow-btn hover:bg-accent-dark cursor-pointer">
                    Simpan Status Ulasan
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    const urlLaporanBase = @js(url('/admin/laporan'));
    const urlUlasanBase = @js(url('/admin/ulasan'));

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

    function bukaModalLaporan(btn) {
        const d = btn.dataset;
        document.getElementById('form-tindak-lanjut-laporan').action = urlLaporanBase + '/' + d.id;
        document.getElementById('laporan-modal-tipe').textContent = d.tipeLabel || d.tipe;
        document.getElementById('laporan-modal-pelapor').textContent = d.pelapor || 'Pengguna';
        document.getElementById('laporan-modal-target').textContent = d.targetRingkas || '-';
        document.getElementById('laporan-modal-alasan').textContent = d.alasan || '-';
        document.getElementById('input-laporan-status').value = d.status || 'baru';

        const wrapUlasan = document.getElementById('wrap-aksi-ulasan');
        const selectAksiUlasan = document.getElementById('input-aksi-ulasan');
        selectAksiUlasan.value = 'pertahankan';

        if (d.tipe === 'ulasan') {
            wrapUlasan.classList.remove('hidden');
        } else {
            wrapUlasan.classList.add('hidden');
        }

        bukaModal('modal-tindak-lanjut-laporan');
    }

    function bukaModalUlasan(btn) {
        const d = btn.dataset;
        document.getElementById('form-moderasi-ulasan').action = urlUlasanBase + '/' + d.id + '/moderasi';
        document.getElementById('ulasan-modal-pengulas').textContent = d.pengulas || 'Masyarakat';
        document.getElementById('ulasan-modal-advokat').textContent = d.advokat || 'Advokat';
        document.getElementById('ulasan-modal-rating').textContent = (d.rating || '0') + '.0 / 5.0';
        document.getElementById('ulasan-modal-komentar').textContent = d.komentar || 'Tidak ada komentar tertulis.';
        document.getElementById('input-status-moderasi').value = d.status || 'disetujui';

        const wrapTutup = document.getElementById('wrap-tutup-laporan-ulasan');
        const checkTutup = document.getElementById('input-tutup-laporan-ulasan');
        checkTutup.checked = false;

        if (parseInt(d.laporanAktif || '0', 10) > 0) {
            wrapTutup.classList.remove('hidden');
            wrapTutup.classList.add('flex');
        } else {
            wrapTutup.classList.add('hidden');
            wrapTutup.classList.remove('flex');
        }

        bukaModal('modal-moderasi-ulasan');
    }

    ['modal-tindak-lanjut-laporan', 'modal-moderasi-ulasan'].forEach(function (modalId) {
        document.getElementById(modalId)?.addEventListener('click', function (e) {
            if (e.target === this) {
                tutupModal(modalId);
            }
        });
    });

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            ['modal-tindak-lanjut-laporan', 'modal-moderasi-ulasan'].forEach(tutupModal);
        }
    });
</script>
@endsection
