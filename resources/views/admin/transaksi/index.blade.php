@extends('layouts.admin')

@section('title', 'Monitor Transaksi Pembayaran — Admin Konsulaw')

@section('content')
<div class="mx-auto max-w-6xl space-y-8 pb-16">
    {{-- Header Halaman --}}
    <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
        <div class="min-w-0">
            <span class="inline-flex items-center gap-1.5 rounded-full bg-accent-soft px-3.5 py-1 text-xs font-bold text-accent-dark">
                Panel Administrator &bull; Read-Only
            </span>
            <h1 class="mt-2 font-display text-2xl sm:text-3xl font-bold text-ink">
                Monitor <span class="em">Transaksi</span> Pembayaran
            </h1>
            <p class="mt-1 text-sm text-ink-soft">
                Pemantauan riwayat transaksi pembayaran Midtrans secara <em>read-only</em> untuk menjaga integritas data keuangan platform.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2 self-start shrink-0">
            <span class="inline-flex min-h-[44px] items-center gap-1.5 max-w-full whitespace-normal sm:whitespace-nowrap rounded-full border border-line bg-paper px-4 py-2 text-xs font-semibold text-ink-soft">
                <svg class="h-4 w-4 text-success shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 1 0-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 0 0 2.25-2.25v-6.75a2.25 2.25 0 0 0-2.25-2.25H6.75a2.25 2.25 0 0 0-2.25 2.25v6.75a2.25 2.25 0 0 0 2.25 2.25Z" />
                </svg>
                <span>Mode Baca Saja (Integritas Keuangan)</span>
            </span>
        </div>
    </div>

    @if (! $tabelSiap)
        <div class="rounded-[14px] border border-warning/40 bg-amber-50 p-5 text-sm text-warning">
            <p class="font-bold">Tabel pembayaran belum tersedia pada database aktif.</p>
            <p class="mt-1 text-xs leading-relaxed">
                Jalankan <code class="rounded bg-white/80 px-1.5 py-0.5 font-mono text-ink">php artisan migrate</code> untuk menampilkan riwayat transaksi.
            </p>
        </div>
    @endif

    {{-- Kartu Ringkasan Statistik --}}
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <div class="rounded-[20px] border border-line bg-paper p-5 shadow-card">
            <span class="text-xs font-semibold uppercase tracking-wide text-ink-soft">Total Transaksi</span>
            <p class="mt-2 font-display text-3xl font-bold text-ink">{{ $totalTransaksi }}</p>
        </div>

        <div class="rounded-[20px] border border-line bg-paper p-5 shadow-card">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold uppercase tracking-wide text-ink-soft">Pembayaran Lunas</span>
                <x-badge-status status="lunas" />
            </div>
            <p class="mt-2 font-display text-3xl font-bold text-success">{{ $totalLunas }}</p>
        </div>

        <div class="rounded-[20px] border border-line bg-paper p-5 shadow-card">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold uppercase tracking-wide text-ink-soft">Menunggu Bayar</span>
                <x-badge-status status="pending" />
            </div>
            <p class="mt-2 font-display text-3xl font-bold text-warning">{{ $totalMenunggu }}</p>
        </div>

        <div class="rounded-[20px] border border-line bg-paper p-5 shadow-card">
            <span class="text-xs font-semibold uppercase tracking-wide text-ink-soft">Total Nominal Lunas</span>
            <p class="mt-2 font-display text-2xl sm:text-3xl font-bold text-ink">
                Rp {{ number_format($totalNominalLunas, 0, ',', '.') }}
            </p>
        </div>
    </div>

    {{-- Filter Pencarian & Status (GET Read-Only) --}}
    <section class="rounded-[20px] border border-line bg-paper p-5 shadow-card">
        <form action="{{ route('admin.transaksi.index') }}" method="GET" class="flex flex-col gap-3 lg:flex-row lg:items-end">
            <div class="flex-1 min-w-0">
                <label for="transaksi-cari" class="block text-xs font-semibold text-ink mb-1.5">
                    Cari Order ID, Transaction ID, Metode, atau Nama Pengguna
                </label>
                <input
                    id="transaksi-cari"
                    type="search"
                    name="q"
                    value="{{ $kataKunci }}"
                    placeholder="Contoh: KSL-, gopay, atau nama warga/advokat..."
                    class="w-full min-h-[44px] rounded-[14px] border border-line bg-ivory/60 px-3.5 text-sm text-ink placeholder:text-ink-soft/70 focus:border-accent focus:outline-none focus:ring-3 focus:ring-accent-soft"
                >
            </div>

            <div class="w-full lg:w-52">
                <label for="transaksi-status" class="block text-xs font-semibold text-ink mb-1.5">
                    Status Pembayaran
                </label>
                <select
                    id="transaksi-status"
                    name="status"
                    class="w-full min-h-[44px] rounded-[14px] border border-line bg-ivory/60 px-3.5 text-sm font-medium text-ink focus:border-accent focus:outline-none focus:ring-3 focus:ring-accent-soft"
                >
                    <option value="semua" {{ $statusAktif === 'semua' ? 'selected' : '' }}>Semua Status</option>
                    @foreach ($daftarStatus as $st)
                        <option value="{{ $st }}" {{ $statusAktif === $st ? 'selected' : '' }}>
                            {{ ucfirst($st) }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="flex items-center gap-2">
                <button
                    type="submit"
                    class="flex-1 sm:flex-initial min-h-[44px] rounded-full bg-accent px-5 py-2 text-xs font-bold text-white shadow-btn transition hover:bg-accent-dark cursor-pointer"
                >
                    Saring
                </button>
                @if ($statusAktif !== 'semua' || $kataKunci !== '')
                    <a
                        href="{{ route('admin.transaksi.index') }}"
                        class="inline-flex min-h-[44px] items-center justify-center rounded-full border border-line bg-paper px-4 py-2 text-xs font-semibold text-ink-soft hover:text-ink transition"
                    >
                        Reset
                    </a>
                @endif
            </div>
        </form>
    </section>

    {{-- Tabel Riwayat Pembayaran Midtrans (Desktop) & Kartu (Mobile) --}}
    <section class="rounded-[20px] border border-line bg-paper shadow-card overflow-hidden">
        @if ($transaksiList->count() > 0)
            {{-- Tampilan Tabel Desktop --}}
            <div class="hidden md:block overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="border-b border-line bg-ivory/70 text-[11px] uppercase tracking-wider text-ink-soft">
                        <tr>
                            <th class="px-5 py-3.5 font-bold">Order ID &amp; Midtrans</th>
                            <th class="px-5 py-3.5 font-bold">Konsultasi &amp; Pihak</th>
                            <th class="px-5 py-3.5 font-bold">Metode</th>
                            <th class="px-5 py-3.5 font-bold">Nominal</th>
                            <th class="px-5 py-3.5 font-bold">Status</th>
                            <th class="px-5 py-3.5 font-bold">Waktu</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @foreach ($transaksiList as $trx)
                            @php
                                $nominal = ($trx->gross_amount ?? 0) > 0 ? $trx->gross_amount : (int) $trx->jumlah;
                                $metodeTampil = $trx->payment_type ?: ($trx->metode ?: 'Midtrans Snap');
                                $waktuBayar = $trx->paid_at ?? $trx->dibayar_pada ?? $trx->created_at;
                            @endphp
                            <tr class="hover:bg-ivory/40 transition">
                                <td class="px-5 py-4 align-top">
                                    <p class="font-mono text-xs font-bold text-ink">{{ $trx->order_id }}</p>
                                    @if ($trx->transaction_id)
                                        <p class="mt-0.5 font-mono text-[11px] text-ink-soft">TX: {{ $trx->transaction_id }}</p>
                                    @endif
                                </td>
                                <td class="px-5 py-4 align-top">
                                    <p class="font-semibold text-ink">
                                        {{ $trx->konsultasi?->judul ?? 'Konsultasi #' . $trx->konsultasi_id }}
                                    </p>
                                    <p class="mt-0.5 text-[11px] text-ink-soft">
                                        Klien: {{ $trx->konsultasi?->masyarakat?->nama ?? '-' }}
                                        &middot;
                                        Advokat: {{ $trx->konsultasi?->advokat?->nama ?? '-' }}
                                    </p>
                                </td>
                                <td class="px-5 py-4 align-top text-ink-soft font-medium">
                                    {{ strtoupper(str_replace('_', ' ', $metodeTampil)) }}
                                </td>
                                <td class="px-5 py-4 align-top font-bold text-ink whitespace-nowrap">
                                    Rp {{ number_format($nominal, 0, ',', '.') }}
                                </td>
                                <td class="px-5 py-4 align-top whitespace-nowrap">
                                    <x-badge-status :status="$trx->status" />
                                </td>
                                <td class="px-5 py-4 align-top text-[11px] text-ink-soft whitespace-nowrap">
                                    {{ $waktuBayar?->translatedFormat('d M Y, H:i') ?? '-' }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            {{-- Tampilan Kartu Mobile --}}
            <div class="divide-y divide-line md:hidden">
                @foreach ($transaksiList as $trx)
                    @php
                        $nominal = ($trx->gross_amount ?? 0) > 0 ? $trx->gross_amount : (int) $trx->jumlah;
                        $metodeTampil = $trx->payment_type ?: ($trx->metode ?: 'Midtrans Snap');
                        $waktuBayar = $trx->paid_at ?? $trx->dibayar_pada ?? $trx->created_at;
                    @endphp
                    <div class="p-4 space-y-2.5 text-xs">
                        <div class="flex items-start justify-between gap-2">
                            <p class="font-mono font-bold text-ink break-all">{{ $trx->order_id }}</p>
                            <x-badge-status :status="$trx->status" />
                        </div>
                        <p class="font-semibold text-ink">
                            {{ $trx->konsultasi?->judul ?? 'Konsultasi #' . $trx->konsultasi_id }}
                        </p>
                        <p class="text-[11px] text-ink-soft">
                            Klien: {{ $trx->konsultasi?->masyarakat?->nama ?? '-' }} &middot; Advokat: {{ $trx->konsultasi?->advokat?->nama ?? '-' }}
                        </p>
                        <div class="flex items-center justify-between border-t border-line pt-2 text-[11px] text-ink-soft">
                            <span>{{ strtoupper(str_replace('_', ' ', $metodeTampil)) }}</span>
                            <span class="text-sm font-bold text-ink">Rp {{ number_format($nominal, 0, ',', '.') }}</span>
                        </div>
                        <p class="text-[11px] text-ink-soft">{{ $waktuBayar?->translatedFormat('d M Y, H:i') ?? '-' }}</p>
                    </div>
                @endforeach
            </div>

            @if ($transaksiList->hasPages())
                <div class="border-t border-line px-5 py-4">
                    {{ $transaksiList->links() }}
                </div>
            @endif
        @else
            <div class="p-10 text-center">
                <div class="mx-auto mb-3 flex h-12 w-12 items-center justify-center rounded-full bg-accent-soft text-accent">
                    <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 8.25h19.5M2.25 9h19.5m-16.5 5.25h6m-6 2.25h3m-3.75 3h15a2.25 2.25 0 0 0 2.25-2.25V6.75A2.25 2.25 0 0 0 19.5 4.5h-15a2.25 2.25 0 0 0-2.25 2.25v10.5A2.25 2.25 0 0 0 4.5 19.5Z" />
                    </svg>
                </div>
                <h2 class="font-display text-lg font-semibold text-ink">Belum ada riwayat transaksi</h2>
                <p class="mt-1 text-xs sm:text-sm text-ink-soft">
                    Data pembayaran konsultasi reguler melalui Midtrans akan tercatat di sini secara otomatis.
                </p>
            </div>
        @endif
    </section>
</div>
@endsection
