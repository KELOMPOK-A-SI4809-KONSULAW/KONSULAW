@extends('layouts.admin')

@section('title', 'Verifikasi Advokat — Admin Konsulaw')

@section('content')
<div class="mx-auto max-w-6xl space-y-8 pb-10">
        {{-- Header --}}
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h1 class="font-display text-2xl sm:text-3xl font-bold text-ink">
                    Verifikasi <span class="em">Advokat</span>
                </h1>
                <p class="mt-1 text-sm text-ink-soft">
                    Periksa keabsahan Ijazah S.H., BAS, dan KTA sebelum advokat tampil di direktori publik.
                </p>
            </div>
            <a href="{{ route('admin.profil.edit') }}"
               class="inline-flex min-h-[44px] items-center gap-2 self-start rounded-full border border-line bg-paper px-4 py-2 text-xs font-semibold text-ink transition hover:border-accent hover:text-accent">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5 3 12m0 0 7.5-7.5M3 12h18" /></svg>
                Profil Admin
            </a>
        </div>

        {{-- Alert Session --}}
        @if(session('success'))
            <div class="rounded-[14px] border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-success" role="status">
                {{ session('success') }}
            </div>
        @endif
        @if(session('error'))
            <div class="rounded-[14px] border border-danger/30 bg-red-50 px-4 py-3 text-sm font-medium text-danger" role="alert">
                {{ session('error') }}
            </div>
        @endif

        {{-- Kartu Ringkasan --}}
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
            <div class="rounded-[20px] border border-line bg-paper p-5 shadow-card">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold uppercase tracking-wide text-ink-soft">Menunggu</span>
                    <x-badge-status status="pending" />
                </div>
                <p class="mt-2 font-display text-3xl font-bold text-ink">{{ $totalMenunggu }}</p>
            </div>
            <div class="rounded-[20px] border border-line bg-paper p-5 shadow-card">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold uppercase tracking-wide text-ink-soft">Terverifikasi</span>
                    <x-badge-status status="terverifikasi" />
                </div>
                <p class="mt-2 font-display text-3xl font-bold text-ink">{{ $totalTerverifikasi }}</p>
            </div>
            <div class="rounded-[20px] border border-line bg-paper p-5 shadow-card">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold uppercase tracking-wide text-ink-soft">Ditolak</span>
                    <x-badge-status status="ditolak" />
                </div>
                <p class="mt-2 font-display text-3xl font-bold text-ink">{{ $totalDitolak }}</p>
            </div>
        </div>

        {{-- Antrean Verifikasi (Terlama Dulu) --}}
        <section class="rounded-[20px] border border-line bg-paper p-6 shadow-card">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 mb-5">
                <div>
                    <h2 class="font-display text-lg font-bold text-ink">Antrean Pemeriksaan</h2>
                    <p class="text-xs text-ink-soft">Diurutkan dari pengajuan paling lama terlebih dahulu.</p>
                </div>
            </div>

            @if($antrean->isEmpty())
                <div class="rounded-[14px] border border-line bg-ivory/60 p-8 text-center">
                    <svg class="mx-auto h-10 w-10 text-ink-soft/60 mb-2" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                    </svg>
                    <p class="font-display text-base font-semibold text-ink">Belum ada pengajuan verifikasi</p>
                    <p class="mt-1 text-xs text-ink-soft">Semua pengajuan advokat telah diperiksa.</p>
                </div>
            @else
                {{-- Desktop Table --}}
                <div class="hidden md:block overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead>
                            <tr class="border-b border-line text-xs uppercase tracking-wide text-ink-soft">
                                <th class="py-3 pr-4 font-semibold">Nama Advokat</th>
                                <th class="py-3 px-4 font-semibold">Email</th>
                                <th class="py-3 px-4 font-semibold">Wilayah</th>
                                <th class="py-3 px-4 font-semibold">Tanggal Diajukan</th>
                                <th class="py-3 px-4 font-semibold">Dokumen</th>
                                <th class="py-3 pl-4 text-right font-semibold">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-line">
                            @foreach($antrean as $item)
                                @php
                                    $u = $item->user;
                                    $tgl = $item->diajukan_pada ?? $item->created_at;
                                @endphp
                                <tr class="hover:bg-ivory/50 transition">
                                    <td class="py-3.5 pr-4 font-semibold text-ink">{{ $u->nama ?? $u->name ?? '—' }}</td>
                                    <td class="py-3.5 px-4 text-ink-soft">{{ $u->email ?? '—' }}</td>
                                    <td class="py-3.5 px-4 text-ink-soft">{{ $u->wilayah->nama ?? '—' }}</td>
                                    <td class="py-3.5 px-4 text-ink-soft">{{ $tgl?->translatedFormat('d M Y, H:i') ?? '—' }}</td>
                                    <td class="py-3.5 px-4">
                                        <span class="rounded-full bg-ivory border border-line px-2.5 py-0.5 text-xs font-semibold text-ink">
                                            {{ $item->dokumen_count }}/3 berkas
                                        </span>
                                    </td>
                                    <td class="py-3.5 pl-4 text-right">
                                        <a href="{{ route('admin.verifikasi.show', $item->id) }}"
                                           class="inline-flex items-center gap-1.5 rounded-full bg-accent px-4 py-1.5 text-xs font-bold text-white shadow-btn transition hover:bg-accent-dark">
                                            Periksa
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                {{-- Mobile Cards --}}
                <div class="md:hidden space-y-3">
                    @foreach($antrean as $item)
                        @php
                            $u = $item->user;
                            $tgl = $item->diajukan_pada ?? $item->created_at;
                        @endphp
                        <div class="rounded-[14px] border border-line bg-ivory p-4 space-y-2">
                            <div class="flex items-start justify-between gap-2">
                                <div>
                                    <p class="font-display font-bold text-ink">{{ $u->nama ?? $u->name ?? '—' }}</p>
                                    <p class="text-xs text-ink-soft">{{ $u->email ?? '—' }}</p>
                                </div>
                                <span class="rounded-full bg-paper border border-line px-2.5 py-0.5 text-xs font-semibold text-ink">
                                    {{ $item->dokumen_count }}/3
                                </span>
                            </div>
                            <div class="flex flex-wrap items-center justify-between gap-2 text-xs text-ink-soft pt-1">
                                <span>{{ $u->wilayah->nama ?? 'Wilayah belum diisi' }}</span>
                                <span>{{ $tgl?->translatedFormat('d M Y, H:i') }}</span>
                            </div>
                            <div class="pt-2">
                                <a href="{{ route('admin.verifikasi.show', $item->id) }}"
                                   class="inline-flex min-h-[44px] w-full items-center justify-center rounded-full bg-accent px-4 py-2 text-xs font-bold text-white shadow-btn hover:bg-accent-dark transition">
                                    Periksa Berkas
                                </a>
                            </div>
                        </div>
                    @endforeach
                </div>

                <div class="mt-5">
                    {{ $antrean->links() }}
                </div>
            @endif
        </section>

        {{-- Riwayat Verifikasi --}}
        <section class="rounded-[20px] border border-line bg-paper p-6 shadow-card">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-5">
                <div>
                    <h2 class="font-display text-lg font-bold text-ink">Riwayat Verifikasi</h2>
                    <p class="text-xs text-ink-soft">Daftar pengajuan yang telah diproses oleh admin.</p>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    @foreach(['semua' => 'Semua', 'terverifikasi' => 'Terverifikasi', 'ditolak' => 'Ditolak'] as $key => $label)
                        <a href="{{ route('admin.verifikasi.index', ['status' => $key]) }}"
                           class="inline-flex min-h-[40px] items-center rounded-full px-3.5 py-1.5 text-xs font-semibold transition {{ $filterStatus === $key ? 'bg-accent text-white' : 'border border-line bg-paper text-ink-soft hover:border-accent hover:text-accent' }}">
                            {{ $label }}
                        </a>
                    @endforeach
                </div>
            </div>

            @if($riwayat->isEmpty())
                <p class="text-sm text-ink-soft py-6 text-center">Belum ada riwayat verifikasi untuk filter ini.</p>
            @else
                <div class="hidden md:block overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead>
                            <tr class="border-b border-line text-xs uppercase tracking-wide text-ink-soft">
                                <th class="py-3 pr-4 font-semibold">Advokat</th>
                                <th class="py-3 px-4 font-semibold">Status</th>
                                <th class="py-3 px-4 font-semibold">Pemeriksa</th>
                                <th class="py-3 px-4 font-semibold">Waktu</th>
                                <th class="py-3 pl-4 text-right font-semibold">Detail</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-line">
                            @foreach($riwayat as $rw)
                                <tr class="hover:bg-ivory/50 transition">
                                    <td class="py-3.5 pr-4">
                                        <p class="font-semibold text-ink">{{ $rw->user->nama ?? $rw->user->name ?? '—' }}</p>
                                        @if($rw->catatan_verifikasi)
                                            <p class="text-xs text-danger truncate max-w-xs">{{ $rw->catatan_verifikasi }}</p>
                                        @endif
                                    </td>
                                    <td class="py-3.5 px-4">
                                        <x-badge-status :status="$rw->status_verifikasi" />
                                    </td>
                                    <td class="py-3.5 px-4 text-ink-soft">
                                        {{ $rw->diverifikasiOleh->nama ?? 'Administrator' }}
                                    </td>
                                    <td class="py-3.5 px-4 text-ink-soft">
                                        {{ ($rw->diverifikasi_pada ?? $rw->updated_at)?->translatedFormat('d M Y, H:i') }}
                                    </td>
                                    <td class="py-3.5 pl-4 text-right">
                                        <a href="{{ route('admin.verifikasi.show', $rw->id) }}"
                                           class="text-xs font-semibold text-accent hover:underline">
                                            Lihat Detail
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="md:hidden space-y-3">
                    @foreach($riwayat as $rw)
                        <div class="rounded-[14px] border border-line bg-ivory p-4 space-y-1.5">
                            <div class="flex items-center justify-between gap-2">
                                <p class="font-semibold text-sm text-ink">{{ $rw->user->nama ?? $rw->user->name ?? '—' }}</p>
                                <x-badge-status :status="$rw->status_verifikasi" />
                            </div>
                            <p class="text-xs text-ink-soft">
                                Oleh: {{ $rw->diverifikasiOleh->nama ?? 'Administrator' }} &bull;
                                {{ ($rw->diverifikasi_pada ?? $rw->updated_at)?->translatedFormat('d M Y, H:i') }}
                            </p>
                            @if($rw->catatan_verifikasi)
                                <p class="text-xs text-danger">{{ $rw->catatan_verifikasi }}</p>
                            @endif
                            <a href="{{ route('admin.verifikasi.show', $rw->id) }}" class="inline-flex min-h-[44px] items-center text-xs font-semibold text-accent hover:underline">
                                Lihat Detail &rarr;
                            </a>
                        </div>
                    @endforeach
                </div>

                <div class="mt-5">
                    {{ $riwayat->links() }}
                </div>
            @endif
        </section>
</div>
@endsection
