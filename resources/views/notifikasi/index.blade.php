@extends(auth()->user()?->role === 'advokat' ? 'layouts.advokat' : (auth()->user()?->role === 'admin' ? 'layouts.admin' : 'layouts.warga'))

@section('title', 'Notifikasi — Konsulaw')

@section('content')
<div class="min-h-[85vh] bg-ivory py-8 pb-24 sm:py-10">
    <div class="mx-auto max-w-3xl px-4 sm:px-6 lg:px-8 space-y-6">
        {{-- Header --}}
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h1 class="font-display text-2xl sm:text-3xl font-bold text-ink">
                    Notifikasi <span class="em">Anda</span>
                </h1>
                <p class="mt-1 text-sm text-ink-soft">
                    @if($jumlahBelumDibaca > 0)
                        Ada {{ $jumlahBelumDibaca }} notifikasi belum dibaca.
                    @else
                        Semua notifikasi sudah dibaca.
                    @endif
                </p>
            </div>

            @if($jumlahBelumDibaca > 0)
                <form method="POST" action="{{ route('notifikasi.baca-semua') }}">
                    @csrf
                    <button type="submit"
                            class="inline-flex min-h-[44px] items-center gap-1.5 rounded-full border border-line bg-paper px-4 py-2 text-xs font-semibold text-ink transition hover:border-accent hover:text-accent cursor-pointer">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" /></svg>
                        Tandai semua dibaca
                    </button>
                </form>
            @endif
        </div>

        @if(session('success'))
            <div class="rounded-[14px] border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-success" role="status">
                {{ session('success') }}
            </div>
        @endif

        @if($notifikasiList->isEmpty())
            <div class="rounded-[20px] border border-line bg-paper p-10 text-center shadow-card">
                <svg class="mx-auto h-10 w-10 text-ink-soft/60 mb-3" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M14.857 17.082a23.848 23.848 0 0 0 5.454-1.31A8.967 8.967 0 0 1 18 9.75V9A6 6 0 0 0 6 9v.75a8.967 8.967 0 0 1-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 0 1-5.714 0m5.714 0a3 3 0 1 1-5.714 0" />
                </svg>
                <p class="font-display text-base font-bold text-ink">Belum ada notifikasi</p>
                <p class="mt-1 text-xs text-ink-soft">Pemberitahuan mengenai status verifikasi atau konsultasi Anda akan muncul di sini.</p>
            </div>
        @else
            <div class="space-y-3">
                @foreach($notifikasiList as $notif)
                    @php $belumDibaca = ! $notif->sudahDibaca(); @endphp
                    <form method="POST" action="{{ route('notifikasi.baca', $notif->id) }}">
                        @csrf
                        <button type="submit"
                                class="w-full text-left rounded-[16px] border p-4 sm:p-5 transition cursor-pointer {{ $belumDibaca ? 'border-accent/40 bg-accent-soft/35 hover:border-accent' : 'border-line bg-paper hover:bg-ivory/60' }}">
                            <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-2 sm:gap-3">
                                <div class="space-y-1 min-w-0">
                                    <div class="flex flex-wrap items-center gap-2">
                                        @if($belumDibaca)
                                            <span class="inline-block h-2 w-2 rounded-full bg-accent shrink-0" aria-hidden="true"></span>
                                        @endif
                                        <p class="font-display text-sm font-bold text-ink">
                                            {{ $notif->judul ?? 'Pemberitahuan' }}
                                        </p>
                                        @if($belumDibaca)
                                            <span class="rounded-full bg-accent px-2 py-0.5 text-[10px] font-bold text-white">Baru</span>
                                        @endif
                                    </div>
                                    <p class="text-xs sm:text-sm text-ink-soft leading-relaxed">{{ $notif->isi }}</p>
                                </div>
                                <span class="shrink-0 text-[11px] text-ink-soft whitespace-nowrap">
                                    {{ $notif->created_at?->diffForHumans() }}
                                </span>
                            </div>
                        </button>
                    </form>
                @endforeach
            </div>

            <div class="pt-2">
                {{ $notifikasiList->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
