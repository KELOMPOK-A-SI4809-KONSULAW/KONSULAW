@extends('layouts.app')

@section('content')
    {{-- Header Halaman Direktori (Polos Ivory sesuai baselineui.md) --}}
    <section class="border-b border-line bg-ivory pt-8 pb-8 sm:pt-12 sm:pb-10">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="flex flex-col gap-5 md:flex-row md:items-end md:justify-between">
                <div class="max-w-2xl">
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-accent-soft px-3.5 py-1 text-xs font-bold text-accent-dark">
                        Direktori Advokat Terverifikasi
                    </span>
                    <h1 class="mt-3 font-display text-3xl font-bold tracking-tight text-ink sm:text-4xl leading-tight">
                        Pencarian &amp; Direktori Lengkap Advokat
                    </h1>
                    <p class="mt-2 text-sm sm:text-base text-ink-soft leading-relaxed">
                        Jelajahi daftar praktisi hukum berlisensi yang telah lolos verifikasi kualifikasi, lengkap dengan tarif reguler, rating ulasan, dan ketersediaan kuota <em>pro bono</em>.
                    </p>
                </div>

                {{-- Ringkasan Dinamis dari Database (Tanpa Angka Palsu) --}}
                <div class="flex flex-wrap items-center gap-3 shrink-0">
                    <div class="rounded-[14px] border border-line bg-paper px-4 py-2.5 shadow-card">
                        <span class="block text-[11px] font-semibold uppercase tracking-wider text-ink-soft">Advokat Terverifikasi</span>
                        <span class="font-display text-xl font-bold text-ink">{{ $totalTerverifikasi }}</span>
                    </div>
                    <div class="rounded-[14px] border border-line bg-paper px-4 py-2.5 shadow-card">
                        <span class="block text-[11px] font-semibold uppercase tracking-wider text-ink-soft">Buka Pro Bono</span>
                        <span class="font-display text-xl font-bold text-accent">{{ $totalProBonoTersedia }}</span>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- Grid Kartu Advokat Terverifikasi (Mockup 4.5.2 & FR-05) --}}
    <section class="py-10 sm:py-14 pb-24 md:pb-16">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            @if ($advokatList->count() > 0)
                <div class="mb-6 flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                    <p class="text-xs sm:text-sm text-ink-soft">
                        Menampilkan <strong class="text-ink">{{ $advokatList->firstItem() }}&ndash;{{ $advokatList->lastItem() }}</strong> dari <strong class="text-ink">{{ $advokatList->total() }}</strong> advokat terverifikasi
                    </p>
                    <a
                        href="{{ route('home') }}"
                        class="inline-flex items-center gap-1.5 text-xs font-semibold text-accent hover:text-accent-dark transition"
                    >
                        <span>Filter cepat di Beranda</span>
                        <svg class="h-3.5 w-3.5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5 21 12m0 0-7.5 7.5M21 12H3" />
                        </svg>
                    </a>
                </div>

                <div class="grid grid-cols-1 gap-6 md:grid-cols-2 lg:grid-cols-3">
                    @foreach ($advokatList as $advokat)
                        <x-advokat-card :advokat="$advokat" />
                    @endforeach
                </div>

                @if ($advokatList->hasPages())
                    <div class="mt-10 border-t border-line pt-6">
                        {{ $advokatList->links() }}
                    </div>
                @endif
            @else
                <div class="mx-auto max-w-md rounded-[20px] border border-line bg-paper p-10 text-center shadow-card">
                    <div class="mx-auto mb-3 flex h-12 w-12 items-center justify-center rounded-full bg-accent-soft text-accent">
                        <svg class="h-6 w-6" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 19.128a9.38 9.38 0 0 0 2.625.372 9.337 9.337 0 0 0 4.121-.952 4.125 4.125 0 0 0-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 0 1 8.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0 1 11.964-3.07M12 6.375a3.375 3.375 0 1 1-6.75 0 3.375 3.375 0 0 1 6.75 0Zm8.25 2.25a2.625 2.625 0 1 1-5.25 0 2.625 2.625 0 0 1 5.25 0Z" />
                        </svg>
                    </div>
                    <h2 class="font-display text-lg font-semibold text-ink">Belum ada advokat terverifikasi</h2>
                    <p class="mt-1.5 text-xs sm:text-sm text-ink-soft leading-relaxed">
                        Saat ini belum ada praktisi hukum yang selesai diverifikasi dan tampil di direktori publik.
                    </p>
                    <div class="mt-5">
                        <a
                            href="{{ route('home') }}"
                            class="inline-flex items-center rounded-full bg-accent px-6 py-2.5 text-xs sm:text-sm font-bold text-white shadow-btn transition hover:bg-accent-dark"
                        >
                            Kembali ke Beranda
                        </a>
                    </div>
                </div>
            @endif
        </div>
    </section>

    <x-modal-detail-advokat />
@endsection
