@props([
    'status' => 'terverifikasi',
    'size' => 'xs',
])

@php
    $padding = $size === 'sm' ? 'px-3 py-1 text-xs' : 'px-2.5 py-0.5 text-[11px]';
@endphp

@switch($status)
    @case('menunggu_pembayaran')
        <span {{ $attributes->merge(['class' => "inline-flex items-center gap-1 rounded-full bg-amber-50 border border-warning/30 {$padding} font-semibold text-warning"]) }}>
            <svg class="h-3.5 w-3.5 shrink-0" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 8.25h19.5M2.25 9h19.5m-16.5 5.25h6m-6 2.25h3m-3.75 3h15a2.25 2.25 0 0 0 2.25-2.25V6.75A2.25 2.25 0 0 0 19.5 4.5h-15a2.25 2.25 0 0 0-2.25 2.25v10.5A2.25 2.25 0 0 0 4.5 19.5Z" />
            </svg>
            <span>Menunggu Pembayaran</span>
        </span>
        @break

    @case('diajukan')
        <span {{ $attributes->merge(['class' => "inline-flex items-center gap-1 rounded-full bg-amber-50 border border-warning/30 {$padding} font-semibold text-warning"]) }}>
            <svg class="h-3.5 w-3.5 shrink-0" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
            </svg>
            <span>Menunggu Tanggapan</span>
        </span>
        @break

    @case('berlangsung')
        <span {{ $attributes->merge(['class' => "inline-flex items-center gap-1 rounded-full bg-blue-50 border border-info/30 {$padding} font-semibold text-info"]) }}>
            <svg class="h-3.5 w-3.5 shrink-0" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M8.625 12a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm0 0H8.25m4.125 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm0 0H12m4.125 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm0 0h-.375M21 12c0 4.556-4.03 8.25-9 8.25a9.764 9.764 0 0 1-2.555-.337A5.972 5.972 0 0 1 5.41 20.97a.75.75 0 0 1-.974-.94 5.942 5.942 0 0 0 .97-2.73A8.77 8.77 0 0 1 3 12c0-4.556 4.03-8.25 9-8.25s9 3.694 9 8.25Z" />
            </svg>
            <span>Diterima / Berlangsung</span>
        </span>
        @break

    @case('selesai')
        <span {{ $attributes->merge(['class' => "inline-flex items-center gap-1 rounded-full bg-emerald-50 border border-success/30 {$padding} font-semibold text-success"]) }}>
            <svg class="h-3.5 w-3.5 shrink-0" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" />
            </svg>
            <span>Selesai</span>
        </span>
        @break

    @case('baru')
        <span {{ $attributes->merge(['class' => "inline-flex items-center gap-1 rounded-full bg-amber-50 border border-warning/30 {$padding} font-semibold text-warning"]) }}>
            <svg class="h-3.5 w-3.5 shrink-0" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 3.75h.008v.008H12v-.008Z" />
            </svg>
            <span>Baru</span>
        </span>
        @break

    @case('diproses')
        <span {{ $attributes->merge(['class' => "inline-flex items-center gap-1 rounded-full bg-blue-50 border border-info/30 {$padding} font-semibold text-info"]) }}>
            <svg class="h-3.5 w-3.5 shrink-0" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
            </svg>
            <span>Diproses</span>
        </span>
        @break

    @case('disetujui')
        <span {{ $attributes->merge(['class' => "inline-flex items-center gap-1 rounded-full bg-emerald-50 border border-success/30 {$padding} font-semibold text-success"]) }}>
            <svg class="h-3.5 w-3.5 shrink-0" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" />
            </svg>
            <span>Disetujui</span>
        </span>
        @break

    @case('lunas')
        <span {{ $attributes->merge(['class' => "inline-flex items-center gap-1 rounded-full bg-emerald-50 border border-success/30 {$padding} font-semibold text-success"]) }}>
            <svg class="h-3.5 w-3.5 shrink-0" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" />
            </svg>
            <span>Lunas</span>
        </span>
        @break

    @case('terverifikasi')
        <span {{ $attributes->merge(['class' => "inline-flex items-center gap-1 rounded-full bg-emerald-50 border border-emerald-200 {$padding} font-semibold text-success"]) }}>
            <svg class="h-3.5 w-3.5 shrink-0" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" />
            </svg>
            <span>Terverifikasi</span>
        </span>
        @break

    @case('pro_bono')
        <span {{ $attributes->merge(['class' => "inline-flex items-center gap-1 rounded-full bg-accent-soft border border-accent/25 {$padding} font-semibold text-accent-dark"]) }}>
            <svg class="h-3.5 w-3.5 shrink-0" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" />
            </svg>
            <span>Pro Bono</span>
        </span>
        @break

    @case('reguler')
        <span {{ $attributes->merge(['class' => "inline-flex items-center gap-1 rounded-full bg-line/60 border border-line {$padding} font-semibold text-ink-soft"]) }}>
            <svg class="h-3.5 w-3.5 shrink-0" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0ZM4.501 20.118a7.5 7.5 0 0 1 14.998 0A17.933 17.933 0 0 1 12 21.75c-2.676 0-5.216-.584-7.499-1.632Z" />
            </svg>
            <span>Reguler</span>
        </span>
        @break

    @case('pending')
        <span {{ $attributes->merge(['class' => "inline-flex items-center gap-1 rounded-full bg-amber-50 border border-amber-200 {$padding} font-semibold text-warning"]) }}>
            <svg class="h-3.5 w-3.5 shrink-0" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
            </svg>
            <span>Menunggu</span>
        </span>
        @break

    @case('ditolak')
        <span {{ $attributes->merge(['class' => "inline-flex items-center gap-1 rounded-full bg-paper border border-danger {$padding} font-semibold text-danger"]) }}>
            <svg class="h-3.5 w-3.5 shrink-0" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
            </svg>
            <span>Ditolak</span>
        </span>
        @break

    @case('gagal')
        <span {{ $attributes->merge(['class' => "inline-flex items-center gap-1 rounded-full bg-paper border border-danger {$padding} font-semibold text-danger"]) }}>
            <svg class="h-3.5 w-3.5 shrink-0" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
            </svg>
            <span>Gagal</span>
        </span>
        @break

    @case('dibatalkan')
        <span {{ $attributes->merge(['class' => "inline-flex items-center gap-1 rounded-full bg-neutral/10 border border-neutral/30 {$padding} font-semibold text-neutral"]) }}>
            <svg class="h-3.5 w-3.5 shrink-0" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M18.364 18.364A9 9 0 0 0 5.636 5.636m12.728 12.728A9 9 0 0 1 5.636 5.636m12.728 12.728L5.636 5.636" />
            </svg>
            <span>Dibatalkan</span>
        </span>
        @break

    @case('kedaluwarsa')
        <span {{ $attributes->merge(['class' => "inline-flex items-center gap-1 rounded-full bg-neutral/10 border border-neutral/30 {$padding} font-semibold text-neutral"]) }}>
            <svg class="h-3.5 w-3.5 shrink-0" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
            </svg>
            <span>Kedaluwarsa</span>
        </span>
        @break

    @default
        <span {{ $attributes->merge(['class' => "inline-flex items-center gap-1 rounded-full bg-line/60 border border-line {$padding} font-semibold text-ink-soft"]) }}>
            <svg class="h-3.5 w-3.5 shrink-0" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 3.75h.008v.008H12v-.008Z" />
            </svg>
            <span>Belum Diajukan</span>
        </span>
@endswitch
