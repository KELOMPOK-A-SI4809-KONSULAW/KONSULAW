@props([
    'status' => 'terverifikasi',
    'size' => 'xs',
])

@php
    $padding = $size === 'sm' ? 'px-3 py-1 text-xs' : 'px-2.5 py-0.5 text-[11px]';
@endphp

@if($status === 'terverifikasi')
    <span {{ $attributes->merge(['class' => "inline-flex items-center gap-1 rounded-full bg-emerald-50 border border-emerald-200 {$padding} font-semibold text-success"]) }}>
        <svg class="h-3.5 w-3.5 shrink-0" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" />
        </svg>
        <span>Terverifikasi</span>
    </span>
@elseif($status === 'pro_bono')
    <span {{ $attributes->merge(['class' => "inline-flex items-center gap-1 rounded-full bg-accent-soft border border-accent/25 {$padding} font-semibold text-accent-dark"]) }}>
        <svg class="h-3.5 w-3.5 shrink-0" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" />
        </svg>
        <span>Pro Bono</span>
    </span>
@elseif($status === 'reguler')
    <span {{ $attributes->merge(['class' => "inline-flex items-center gap-1 rounded-full bg-line/60 border border-line {$padding} font-semibold text-ink-soft"]) }}>
        <svg class="h-3.5 w-3.5 shrink-0" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0ZM4.501 20.118a7.5 7.5 0 0 1 14.998 0A17.933 17.933 0 0 1 12 21.75c-2.676 0-5.216-.584-7.499-1.632Z" />
        </svg>
        <span>Reguler</span>
    </span>
@elseif($status === 'pending')
    <span {{ $attributes->merge(['class' => "inline-flex items-center gap-1 rounded-full bg-amber-50 border border-amber-200 {$padding} font-semibold text-warning"]) }}>
        <svg class="h-3.5 w-3.5 shrink-0" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
        </svg>
        <span>Menunggu</span>
    </span>
@elseif($status === 'ditolak')
    <span {{ $attributes->merge(['class' => "inline-flex items-center gap-1 rounded-full bg-red-50 border border-red-200 {$padding} font-semibold text-danger"]) }}>
        <svg class="h-3.5 w-3.5 shrink-0" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
        </svg>
        <span>Ditolak</span>
    </span>
@else
    <span {{ $attributes->merge(['class' => "inline-flex items-center gap-1 rounded-full bg-line/60 border border-line {$padding} font-semibold text-ink-soft"]) }}>
        <svg class="h-3.5 w-3.5 shrink-0" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 3.75h.008v.008H12v-.008Z" />
        </svg>
        <span>Belum Diajukan</span>
    </span>
@endif
