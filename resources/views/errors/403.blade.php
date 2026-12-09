@extends('layouts.warga')

@section('title', 'Akses Ditolak (403) — Konsulaw')

@section('content')
<div class="mx-auto max-w-xl px-4 py-16 text-center space-y-4">
    <p class="font-display text-5xl font-bold text-accent">403</p>
    <h1 class="font-display text-2xl font-bold text-ink">Anda tidak memiliki izin mengakses halaman ini</h1>
    <p class="text-sm text-ink-soft">Pastikan Anda masuk dengan akun yang berhak atau kembali ke beranda.</p>
    <div class="pt-2">
        <a href="{{ url('/') }}" class="inline-flex min-h-[48px] items-center rounded-full bg-accent px-6 text-sm font-bold text-white shadow-btn">
            Kembali ke Beranda
        </a>
    </div>
</div>
@endsection
