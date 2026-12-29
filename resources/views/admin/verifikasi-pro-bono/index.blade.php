@extends('layouts.admin')

@section('title', 'Verifikasi Warga Pro Bono — Admin Konsulaw')

@section('content')
<div class="mx-auto max-w-6xl space-y-8 pb-10">
        {{-- Header --}}
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h1 class="font-display text-2xl sm:text-3xl font-bold text-ink">
                    Verifikasi Warga <span class="em">Pro Bono</span>
                </h1>
                <p class="mt-1 text-sm text-ink-soft">
                    Periksa dokumen keterangan ekonomi masyarakat untuk menetapkan status Pending, Pro Bono, atau Reguler.
                </p>
            </div>
            <a href="{{ route('admin.profil.edit') }}"
               class="inline-flex min-h-[44px] items-center gap-2 self-start rounded-full border border-line bg-paper px-4 py-2 text-xs font-semibold text-ink transition hover:border-accent hover:text-accent">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5 3 12m0 0 7.5-7.5M3 12h18" /></svg>
                Profil Admin
            </a>
        </div>

        {{-- Alert Session --}}
        @if(session('success'))
            <div class="rounded-[14px] border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-success" role="status" aria-live="polite">
                {{ session('success') }}
            </div>
        @endif
        @if(session('error'))
            <div class="rounded-[14px] border border-danger/30 bg-red-50 px-4 py-3 text-sm font-medium text-danger" role="alert" aria-live="assertive">
                {{ session('error') }}
            </div>
        @endif

        {{-- Kartu Ringkasan (Status Efektif Terbaru per Warga) --}}
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
            <div class="rounded-[20px] border border-line bg-paper p-5 shadow-card">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold uppercase tracking-wide text-ink-soft">Menunggu</span>
                    <x-badge-status status="pending" />
                </div>
                <p class="mt-2 font-display text-3xl font-bold text-ink">{{ $totalPending }}</p>
            </div>
            <div class="rounded-[20px] border border-line bg-paper p-5 shadow-card">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold uppercase tracking-wide text-ink-soft">Pro Bono Aktif</span>
                    <x-badge-status status="pro_bono" />
                </div>
                <p class="mt-2 font-display text-3xl font-bold text-ink">{{ $totalProBono }}</p>
            </div>
            <div class="rounded-[20px] border border-line bg-paper p-5 shadow-card">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold uppercase tracking-wide text-ink-soft">Reguler</span>
                    <x-badge-status status="reguler" />
                </div>
                <p class="mt-2 font-display text-3xl font-bold text-ink">{{ $totalReguler }}</p>
            </div>
        </div>

        {{-- Antrean Pemeriksaan (Terlama Dulu, Record Terbaru per User) --}}
        <section class="rounded-[20px] border border-line bg-paper p-6 shadow-card">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 mb-5">
                <div>
                    <h2 class="font-display text-lg font-bold text-ink">Antrean Pemeriksaan</h2>
                    <p class="text-xs text-ink-soft">Hanya menampilkan pengajuan berstatus menunggu terbaru per warga, diurutkan dari yang paling lama.</p>
                </div>
            </div>

            @if($antrean->isEmpty())
                <div class="rounded-[14px] border border-line bg-ivory/60 p-8 text-center">
                    <svg class="mx-auto h-10 w-10 text-ink-soft/60 mb-2" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                    </svg>
                    <p class="font-display text-base font-semibold text-ink">Belum ada antrean verifikasi ekonomi</p>
                    <p class="mt-1 text-xs text-ink-soft">Seluruh pengajuan dokumen ekonomi masyarakat telah selesai diperiksa.</p>
                </div>
            @else
                {{-- Desktop Table --}}
                <div class="hidden md:block overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead>
                            <tr class="border-b border-line text-xs uppercase tracking-wide text-ink-soft">
                                <th class="py-3 pr-4 font-semibold">Nama Pemohon</th>
                                <th class="py-3 px-4 font-semibold">Kontak</th>
                                <th class="py-3 px-4 font-semibold">Wilayah</th>
                                <th class="py-3 px-4 font-semibold">Tanggal Masuk</th>
                                <th class="py-3 px-4 font-semibold">Keterangan</th>
                                <th class="py-3 pl-4 text-right font-semibold">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-line">
                            @foreach($antrean as $item)
                                @php
                                    $u = $item->user;
                                    $isPeninjauanUlang = $item->diperiksa_oleh !== null;
                                @endphp
                                <tr class="hover:bg-ivory/50 transition">
                                    <td class="py-3.5 pr-4">
                                        <p class="font-semibold text-ink">{{ $u->nama ?? $u->name ?? '—' }}</p>
                                        <p class="text-xs text-ink-soft">{{ $u->email ?? '—' }}</p>
                                    </td>
                                    <td class="py-3.5 px-4 text-ink-soft">{{ $u->no_hp ?? '—' }}</td>
                                    <td class="py-3.5 px-4 text-ink-soft">{{ $u->wilayah->nama ?? '—' }}</td>
                                    <td class="py-3.5 px-4 text-ink-soft">{{ $item->created_at?->translatedFormat('d M Y, H:i') ?? '—' }}</td>
                                    <td class="py-3.5 px-4">
                                        @if($isPeninjauanUlang)
                                            <span class="inline-flex items-center rounded-full border border-warning/30 bg-amber-50 px-2.5 py-0.5 text-[11px] font-semibold text-warning">
                                                Peninjauan Ulang
                                            </span>
                                            @if($item->catatan_admin)
                                                <p class="mt-1 text-xs text-ink-soft truncate max-w-xs">{{ $item->catatan_admin }}</p>
                                            @endif
                                        @else
                                            <span class="inline-flex items-center rounded-full border border-line bg-ivory px-2.5 py-0.5 text-[11px] font-semibold text-ink-soft">
                                                Pengajuan Baru
                                            </span>
                                        @endif
                                    </td>
                                    <td class="py-3.5 pl-4 text-right">
                                        <a href="{{ route('admin.verifikasi-probono.show', $item->id) }}"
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
                            $isPeninjauanUlang = $item->diperiksa_oleh !== null;
                        @endphp
                        <div class="rounded-[14px] border border-line bg-ivory p-4 space-y-2">
                            <div class="flex items-start justify-between gap-2">
                                <div>
                                    <p class="font-display font-bold text-ink">{{ $u->nama ?? $u->name ?? '—' }}</p>
                                    <p class="text-xs text-ink-soft">{{ $u->email ?? '—' }}</p>
                                </div>
                                @if($isPeninjauanUlang)
                                    <span class="rounded-full border border-warning/30 bg-amber-50 px-2.5 py-0.5 text-[11px] font-semibold text-warning">
                                        Peninjauan Ulang
                                    </span>
                                @else
                                    <span class="rounded-full border border-line bg-paper px-2.5 py-0.5 text-[11px] font-semibold text-ink-soft">
                                        Baru
                                    </span>
                                @endif
                            </div>
                            <div class="flex flex-wrap items-center justify-between gap-2 text-xs text-ink-soft pt-1">
                                <span>{{ $u->wilayah->nama ?? 'Wilayah belum diisi' }}</span>
                                <span>{{ $item->created_at?->translatedFormat('d M Y, H:i') }}</span>
                            </div>
                            @if($isPeninjauanUlang && $item->catatan_admin)
                                <p class="text-xs text-ink-soft">Alasan: {{ $item->catatan_admin }}</p>
                            @endif
                            <div class="pt-2">
                                <a href="{{ route('admin.verifikasi-probono.show', $item->id) }}"
                                   class="inline-flex min-h-[44px] w-full items-center justify-center rounded-full bg-accent px-4 py-2 text-xs font-bold text-white shadow-btn hover:bg-accent-dark transition">
                                    Periksa Dokumen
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

        {{-- Riwayat Keputusan Admin (Append-Only) --}}
        <section class="rounded-[20px] border border-line bg-paper p-6 shadow-card">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-5">
                <div>
                    <h2 class="font-display text-lg font-bold text-ink">Riwayat Keputusan Verifikasi</h2>
                    <p class="text-xs text-ink-soft">Jejak seluruh keputusan admin pada pengajuan ekonomi masyarakat.</p>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    @foreach(['semua' => 'Semua', 'pro_bono' => 'Pro Bono', 'reguler' => 'Reguler', 'pending' => 'Peninjauan Ulang'] as $key => $label)
                        <a href="{{ route('admin.verifikasi-probono.index', array_filter(['status' => $key, 'antrean_page' => request('antrean_page')])) }}"
                           class="inline-flex min-h-[40px] items-center rounded-full px-3.5 py-1.5 text-xs font-semibold transition {{ $filterStatus === $key ? 'bg-accent text-white' : 'border border-line bg-paper text-ink-soft hover:border-accent hover:text-accent' }}">
                            {{ $label }}
                        </a>
                    @endforeach
                </div>
            </div>

            @if($riwayat->isEmpty())
                <div class="rounded-[14px] border border-line bg-ivory/60 p-8 text-center">
                    <p class="font-display text-base font-semibold text-ink">Belum ada riwayat keputusan</p>
                    <p class="mt-1 text-xs text-ink-soft">Keputusan pemeriksaan ekonomi untuk filter ini belum tersedia.</p>
                </div>
            @else
                <div class="hidden md:block overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead>
                            <tr class="border-b border-line text-xs uppercase tracking-wide text-ink-soft">
                                <th class="py-3 pr-4 font-semibold">Warga</th>
                                <th class="py-3 px-4 font-semibold">Keputusan</th>
                                <th class="py-3 px-4 font-semibold">Catatan Admin</th>
                                <th class="py-3 px-4 font-semibold">Pemeriksa</th>
                                <th class="py-3 px-4 font-semibold">Waktu</th>
                                <th class="py-3 pl-4 text-right font-semibold">Detail</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-line">
                            @foreach($riwayat as $rw)
                                @php
                                    $adalahTerkini = (int) ($latestIdPerUser[$rw->user_id] ?? 0) === (int) $rw->id;
                                @endphp
                                <tr class="hover:bg-ivory/50 transition">
                                    <td class="py-3.5 pr-4">
                                        <p class="font-semibold text-ink">{{ $rw->user->nama ?? $rw->user->name ?? '—' }}</p>
                                        <p class="text-[11px] text-ink-soft">
                                            {{ $adalahTerkini ? 'Status terkini' : 'Riwayat terdahulu' }}
                                        </p>
                                    </td>
                                    <td class="py-3.5 px-4">
                                        <x-badge-status :status="$rw->status" />
                                    </td>
                                    <td class="py-3.5 px-4 text-xs text-ink-soft max-w-xs">
                                        <span class="line-clamp-2">{{ $rw->catatan_admin ?? '—' }}</span>
                                    </td>
                                    <td class="py-3.5 px-4 text-ink-soft">
                                        {{ $rw->pemeriksa->nama ?? 'Administrator' }}
                                    </td>
                                    <td class="py-3.5 px-4 text-ink-soft whitespace-nowrap">
                                        {{ $rw->created_at?->translatedFormat('d M Y, H:i') ?? '—' }}
                                    </td>
                                    <td class="py-3.5 pl-4 text-right">
                                        <a href="{{ route('admin.verifikasi-probono.show', $rw->id) }}"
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
                        @php
                            $adalahTerkini = (int) ($latestIdPerUser[$rw->user_id] ?? 0) === (int) $rw->id;
                        @endphp
                        <div class="rounded-[14px] border border-line bg-ivory p-4 space-y-1.5">
                            <div class="flex items-center justify-between gap-2">
                                <div>
                                    <p class="font-semibold text-sm text-ink">{{ $rw->user->nama ?? $rw->user->name ?? '—' }}</p>
                                    <p class="text-[11px] text-ink-soft">{{ $adalahTerkini ? 'Status terkini' : 'Riwayat terdahulu' }}</p>
                                </div>
                                <x-badge-status :status="$rw->status" />
                            </div>
                            <p class="text-xs text-ink-soft">
                                Oleh: {{ $rw->pemeriksa->nama ?? 'Administrator' }} &bull;
                                {{ $rw->created_at?->translatedFormat('d M Y, H:i') ?? '—' }}
                            </p>
                            @if($rw->catatan_admin)
                                <p class="text-xs text-ink-soft">Catatan: {{ $rw->catatan_admin }}</p>
                            @endif
                            <a href="{{ route('admin.verifikasi-probono.show', $rw->id) }}" class="inline-flex min-h-[44px] items-center text-xs font-semibold text-accent hover:underline">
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
