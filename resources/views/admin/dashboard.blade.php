@extends('layouts.admin')

@section('title', 'Dashboard Admin — Konsulaw')

@section('content')
<section class="mx-auto max-w-6xl py-4 sm:py-8">
    <h1 class="font-display text-3xl font-bold text-ink">Dashboard Admin</h1>
    <p class="mt-2 text-sm text-ink-soft">Ringkasan aktivitas dan antrean pengelolaan Konsulaw.</p>

    @php
        $kartu = [
            ['Advokat Terverifikasi', 'advokat_terverifikasi', route('admin.verifikasi.index')],
            ['Advokat Menunggu Verifikasi', 'advokat_pending', route('admin.verifikasi.index')],
            ['Laporan Baru', 'laporan_baru', route('admin.laporan.index', ['tab' => 'laporan', 'status' => 'baru'])],
            ['Laporan Diproses', 'laporan_diproses', route('admin.laporan.index', ['tab' => 'laporan', 'status' => 'diproses'])],
            ['Total Pengguna', 'total_pengguna', route('admin.profil.edit', ['tab' => 'manajemen-pengguna'])],
            ['Pro Bono Menunggu Verifikasi', 'pro_bono_pending', route('admin.verifikasi-probono.index')],
        ];
    @endphp

    <div class="mt-6 grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-3">
        @foreach ($kartu as [$label, $key, $url])
            <a href="{{ $url }}" class="rounded-card border border-line bg-paper p-5 shadow-card transition hover:border-accent">
                <span class="text-sm font-semibold text-ink-soft">{{ $label }}</span>
                <strong class="mt-2 block font-display text-3xl text-ink">{{ number_format($ringkasan[$key], 0, ',', '.') }}</strong>
                <span class="mt-3 block text-xs font-semibold text-accent-dark">Lihat pengelolaan</span>
            </a>
        @endforeach
    </div>
</section>
@endsection
