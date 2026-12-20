@props([
    'advokat',
])

@php
    $namaAdvokat = $advokat->user->nama ?? $advokat->user->name ?? 'Advokat Konsulaw';
    $parts = preg_split('/\s+/', trim($namaAdvokat)) ?: ['A', 'D'];
    $inisial = mb_strtoupper(mb_substr($parts[0] ?? 'A', 0, 1) . mb_substr($parts[1] ?? ($parts[0] ?? 'D'), 0, 1));

    $wilayahListNames = $advokat->wilayahPraktik->pluck('nama')->toArray();
    $wilayahText = ! empty($wilayahListNames)
        ? implode(', ', $wilayahListNames)
        : ($advokat->user->wilayah->nama ?? 'Nasional');

    $bidangNames = $advokat->bidangHukum->pluck('nama')->toArray();

    // Gunakan agregat withCount/withAvg agar tidak memicu N+1 query ke tabel ulasan
    if ($advokat->ulasan_disetujui_count !== null) {
        $totalUlasan = (int) $advokat->ulasan_disetujui_count;
        $ratingAvg = $totalUlasan > 0 && $advokat->ulasan_disetujui_avg_rating !== null
            ? (float) $advokat->ulasan_disetujui_avg_rating
            : null;
    } else {
        $ulasanApproved = $advokat->relationLoaded('ulasanDisetujui')
            ? $advokat->ulasanDisetujui
            : $advokat->ulasan->where('status_moderasi', 'disetujui');
        $totalUlasan = $ulasanApproved->count();
        $ratingAvg = $totalUlasan > 0 ? $ulasanApproved->avg('rating') : null;
    }
@endphp

<article class="group rounded-[20px] border border-line bg-paper p-5 shadow-card transition hover:-translate-y-0.5 hover:border-accent/40 flex flex-col justify-between">
    <div>
        {{-- Header Card: Foto / Fallback Inisial & Nama --}}
        <div class="flex items-start gap-3.5">
            <a href="{{ route('advokat.show', $advokat->id) }}" class="shrink-0 focus:outline-none">
                @if (! empty($advokat->user?->foto_profil))
                    <img
                        src="{{ asset('storage/' . $advokat->user->foto_profil) }}"
                        alt="{{ $namaAdvokat }}"
                        loading="lazy"
                        decoding="async"
                        class="h-14 w-14 rounded-[16px] object-cover border border-line"
                    >
                @else
                    <div class="flex h-14 w-14 items-center justify-center rounded-[16px] bg-accent-soft text-accent font-display font-bold text-xl">
                        {{ $inisial }}
                    </div>
                @endif
            </a>

            <div class="flex-1 min-w-0">
                <a href="{{ route('advokat.show', $advokat->id) }}" class="block focus:outline-none">
                    <h2 class="font-display text-base sm:text-lg font-semibold text-ink leading-snug line-clamp-2 group-hover:text-accent transition">
                        {{ $namaAdvokat }}
                    </h2>
                </a>

                {{-- Badge Terverifikasi, Pro Bono, & Status Ketersediaan --}}
                <div class="mt-1.5 flex items-center gap-1.5 flex-wrap">
                    <x-badge-status status="terverifikasi" />

                    @if ($advokat->sisaKuotaProBono() > 0)
                        <span class="inline-flex items-center gap-1 rounded-full bg-accent-soft px-2 py-0.5 text-[11px] font-bold text-accent-dark">
                            <svg class="h-3 w-3 text-accent shrink-0" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M21 8.25c0-2.485-2.099-4.5-4.688-4.5-1.935 0-3.597 1.126-4.312 2.733-.715-1.607-2.377-2.733-4.313-2.733C5.1 3.75 3 5.765 3 8.25c0 7.22 9 12 9 12s9-4.78 9-12Z" />
                            </svg>
                            <span>Pro Bono: Sisa {{ $advokat->sisaKuotaProBono() }}</span>
                        </span>
                    @endif

                    @if (! $advokat->ketersediaan)
                        <span class="inline-flex items-center gap-1 rounded-full bg-line/60 border border-line px-2 py-0.5 text-[11px] font-semibold text-ink-soft">
                            Sedang Tutup
                        </span>
                    @endif
                </div>
            </div>
        </div>

        {{-- Bidang Keahlian: Maksimal 2 Chip + '+n' --}}
        @if (count($bidangNames) > 0)
            <div class="mt-3.5 flex flex-wrap items-center gap-1.5">
                @foreach (array_slice($bidangNames, 0, 2) as $bidang)
                    <span class="rounded-full bg-ivory border border-line px-2.5 py-0.5 text-xs text-ink-soft font-medium">
                        {{ $bidang }}
                    </span>
                @endforeach
                @if (count($bidangNames) > 2)
                    <span class="rounded-full bg-ivory border border-line px-2 py-0.5 text-[11px] text-ink-soft font-medium">
                        +{{ count($bidangNames) - 2 }}
                    </span>
                @endif
            </div>
        @endif

        {{-- Wilayah Praktik --}}
        <p class="mt-2.5 text-xs text-ink-soft flex items-center gap-1.5">
            <svg class="h-3.5 w-3.5 shrink-0 text-ink-soft/70" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M15 10.5a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1 1 15 0Z" />
            </svg>
            <span class="truncate">{{ $wilayahText }}</span>
        </p>

        {{-- Rating & Ulasan --}}
        <div class="mt-2 text-xs text-ink-soft flex items-center gap-1.5">
            <svg class="h-3.5 w-3.5 text-amber-500 fill-amber-500 shrink-0" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M11.48 3.499a.562.562 0 0 1 1.04 0l2.125 5.111a.563.563 0 0 0 .475.345l5.518.442c.499.04.701.663.321.988l-4.204 3.602a.563.563 0 0 0-.182.557l1.285 5.385a.562.562 0 0 1-.84.61l-4.725-2.885a.562.562 0 0 0-.586 0L6.982 20.54a.562.562 0 0 1-.84-.61l1.285-5.386a.562.562 0 0 0-.182-.557l-4.204-3.602a.562.562 0 0 1 .321-.988l5.518-.442a.563.563 0 0 0 .475-.345L11.48 3.5Z" />
            </svg>
            @if ($totalUlasan > 0 && $ratingAvg !== null)
                <span class="font-semibold text-ink">{{ number_format((float) $ratingAvg, 1) }}</span>
                <span>({{ $totalUlasan }} ulasan)</span>
            @else
                <span>Belum ada ulasan</span>
            @endif
        </div>
    </div>

    {{-- Footer Card: Tarif, Lihat Profil & Tombol Aksi (simetris di 360px/768px/1280px) --}}
    <div class="mt-5 pt-3.5 border-t border-line flex flex-col gap-3">
        <div>
            <span class="block text-[10px] text-ink-soft leading-tight">Tarif</span>
            <span class="whitespace-nowrap text-xs sm:text-sm font-bold text-ink">
                Rp {{ number_format($advokat->tarif_konsultasi, 0, ',', '.') }} / sesi
            </span>
        </div>

        <div class="flex items-center justify-between gap-2">
            <a
                href="{{ route('advokat.show', $advokat->id) }}"
                class="inline-flex whitespace-nowrap items-center min-h-[44px] px-1 text-xs font-semibold text-ink-soft hover:text-accent transition underline underline-offset-2"
            >
                Lihat Profil
            </a>

            @if ($advokat->ketersediaan)
                <a
                    href="{{ route('konsultasi.create', ['advokat' => $advokat->user_id]) }}"
                    class="inline-flex min-h-[44px] items-center whitespace-nowrap rounded-full bg-accent hover:bg-accent-dark px-4 py-2 text-xs font-bold text-white shadow-btn transition hover:-translate-y-0.5 active:scale-95"
                >
                    Ajukan Konsultasi
                </a>
            @else
                <span class="inline-flex min-h-[44px] items-center whitespace-nowrap rounded-full bg-ivory border border-line px-3.5 py-2 text-xs font-medium text-ink-soft cursor-not-allowed">
                    Sedang Tutup
                </span>
            @endif
        </div>
    </div>
</article>
