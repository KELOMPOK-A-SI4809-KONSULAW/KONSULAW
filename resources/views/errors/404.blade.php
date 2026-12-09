@extends('layouts.warga')

@section('title', 'Halaman Tidak Ditemukan (404) — Konsulaw')

@section('content')
<div class="mx-auto max-w-xl px-4 py-16 text-center space-y-4">
    <p class="font-display text-5xl font-bold text-accent">404</p>
    <h1 class="font-display text-2xl font-bold text-ink">Halaman yang Anda cari tidak ditemukan</h1>
    <p class="text-sm text-ink-soft">Periksa kembali alamat URL atau kembali ke direktori advokat.</p>
    <div class="pt-2">
        <a href="{{ url('/') }}" class="inline-flex min-h-[48px] items-center rounded-full bg-accent px-6 text-sm font-bold text-white shadow-btn">
            Kembali ke Beranda
        </a>
    </div>
</div>
@endsection
