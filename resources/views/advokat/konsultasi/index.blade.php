@extends('layouts.advokat')

@section('title', 'Konsultasi Advokat — Konsulaw')

@section('content')
<div class="mx-auto max-w-6xl px-4 sm:px-6 lg:px-8 py-6 sm:py-8 space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 border-b border-line pb-5">
        <div>
            <h1 class="font-display text-2xl sm:text-3xl font-bold text-ink">Konsultasi</h1>
            <p class="text-xs sm:text-sm text-ink-soft mt-1">
                Tanggapi permintaan konsultasi reguler yang sudah lunas dan pro bono yang lolos validasi.
            </p>
        </div>
    </div>

    @if (session('success'))
        <div class="rounded-[16px] bg-emerald-50 border border-emerald-200 p-4 text-xs sm:text-sm text-success font-semibold">
            {{ session('success') }}
        </div>
    @endif
    @if (session('error'))
        <div class="rounded-[16px] bg-red-50 border border-red-200 p-4 text-xs sm:text-sm text-danger font-semibold">
            {{ session('error') }}
        </div>
    @endif

    {{-- Tab Filter Status --}}
    @php
        $tabs = [
            'masuk'       => ['label' => 'Permintaan Masuk', 'count' => $counts['masuk'] ?? 0],
            'berlangsung' => ['label' => 'Berlangsung', 'count' => $counts['berlangsung'] ?? 0],
            'selesai'     => ['label' => 'Selesai', 'count' => $counts['selesai'] ?? 0],
            'ditolak'     => ['label' => 'Ditolak', 'count' => $counts['ditolak'] ?? 0],
        ];
    @endphp
    <div class="flex items-center gap-2 overflow-x-auto pb-2 border-b border-line scrollbar-none">
        @foreach ($tabs as $key => $info)
            <a href="{{ route('advokat.konsultasi.index', ['tab' => $key]) }}"
               class="inline-flex min-h-[44px] items-center rounded-full px-4 py-2 text-xs sm:text-sm font-semibold whitespace-nowrap transition {{ $tab === $key ? 'bg-navy text-white' : 'bg-paper border border-line text-ink-soft hover:text-ink' }}">
                {{ $info['label'] }} ({{ $info['count'] }})
            </a>
        @endforeach
    </div>

    {{-- Daftar Konsultasi --}}
    <div class="space-y-4">
        @forelse ($daftarKonsultasi as $item)
            @php
                $namaWarga = $item->masyarakat->nama ?? 'Warga';
            @endphp
            <article class="rounded-[20px] border border-line bg-paper p-5 sm:p-6 shadow-card space-y-4">
                <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-4">
                    <div class="space-y-1.5 min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <x-badge-status :status="$item->status" />
                            <span class="rounded-full bg-ivory border border-line px-2.5 py-0.5 text-xs font-semibold text-ink-soft">
                                {{ $item->bidangHukum->nama ?? 'Hukum' }}
                            </span>
                            @if ($item->jenis_layanan === 'pro_bono')
                                <span class="rounded-full bg-accent-soft px-2.5 py-0.5 text-xs font-bold text-accent-dark">
                                    Pro Bono
                                </span>
                            @else
                                <span class="rounded-full bg-emerald-50 border border-emerald-200 px-2.5 py-0.5 text-xs font-bold text-success">
                                    Reguler Lunas (Rp {{ number_format($item->tarif ?? 0, 0, ',', '.') }})
                                </span>
                            @endif
                        </div>

                        <h2 class="font-display text-lg font-bold text-ink">
                            <a href="{{ route('advokat.konsultasi.show', $item->id) }}" class="hover:text-accent transition">
                                {{ $item->judul }}
                            </a>
                        </h2>
                        <p class="text-xs text-ink-soft">
                            Pemohon: <strong class="text-ink">{{ $namaWarga }}</strong>
                            @if ($item->masyarakat?->wilayah?->nama)
                                &bull; {{ $item->masyarakat->wilayah->nama }}
                            @endif
                            &bull; {{ $item->created_at?->diffForHumans() }}
                        </p>
                    </div>

                    <div class="flex flex-col sm:flex-row sm:flex-wrap sm:items-center gap-2 shrink-0 w-full sm:w-auto">
                        @if ($item->status === 'diajukan')
                            <form action="{{ route('advokat.konsultasi.terima', $item->id) }}" method="POST" class="w-full sm:w-auto">
                                @csrf
                                <button type="submit" class="w-full sm:w-auto min-h-[44px] rounded-full bg-accent hover:bg-accent-dark px-5 py-2 text-xs font-bold text-white shadow-btn transition cursor-pointer">
                                    Terima
                                </button>
                            </form>
                            <form action="{{ route('advokat.konsultasi.tolak', $item->id) }}" method="POST" class="flex items-center gap-2 w-full sm:w-auto min-w-0">
                                @csrf
                                <input type="text" name="alasan_penolakan" maxlength="200" placeholder="Alasan (opsional)" class="min-w-0 flex-1 sm:w-44 min-h-[44px] rounded-[14px] border border-line bg-ivory px-3 py-1.5 text-xs text-ink">
                                <button type="submit" class="min-h-[44px] shrink-0 rounded-full border border-danger bg-paper hover:bg-red-50 px-4 py-2 text-xs font-bold text-danger transition cursor-pointer">
                                    Tolak
                                </button>
                            </form>
                        @else
                            <a href="{{ route('advokat.konsultasi.show', $item->id) }}" class="w-full sm:w-auto min-h-[44px] inline-flex items-center justify-center rounded-full border border-line bg-paper px-4 py-2 text-xs font-semibold text-ink hover:border-navy">
                                Lihat Detail
                            </a>
                        @endif
                    </div>
                </div>

                <div class="rounded-[14px] border border-line bg-ivory/60 p-4 text-xs sm:text-sm text-ink leading-relaxed whitespace-pre-line">
                    {{ $item->kronologi }}
                </div>
            </article>
        @empty
            <div class="rounded-[20px] border border-line bg-paper p-10 text-center shadow-card">
                <p class="text-sm text-ink-soft">Belum ada konsultasi pada tab ini.</p>
            </div>
        @endforelse
    </div>

    <div>
        {{ $daftarKonsultasi->links() }}
    </div>
</div>
@endsection
