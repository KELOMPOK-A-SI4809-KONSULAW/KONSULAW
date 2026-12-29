@extends('layouts.warga')

@section('title', 'Pembayaran Konsultasi — Konsulaw')

@section('content')
<section class="mx-auto max-w-3xl px-4 py-8 pb-24 sm:px-6 lg:py-10">
    <a href="{{ route('konsultasi.show', $konsultasi->id) }}" class="inline-flex min-h-[44px] items-center text-sm font-semibold text-ink-soft hover:text-ink">&larr; Kembali ke konsultasi</a>
    <div class="mt-3 rounded-card border border-line bg-paper p-5 shadow-card sm:p-8">
        <p class="text-xs font-bold uppercase tracking-wider text-accent">Pembayaran konsultasi reguler</p>
        <h1 class="mt-2 text-2xl sm:text-3xl font-bold text-ink leading-snug">{{ $konsultasi->judul }}</h1>
        <p class="mt-2 text-sm text-ink-soft">Advokat: {{ $konsultasi->advokat->nama ?? $konsultasi->advokat->name }}</p>
        <div class="mt-6 flex flex-wrap items-center justify-between gap-2 border-y border-line py-5">
            <span class="text-sm text-ink-soft">Tarif konsultasi</span>
            <strong class="font-display text-2xl text-ink">Rp {{ number_format($konsultasi->tarif, 0, ',', '.') }}</strong>
        </div>
        <div class="mt-5 rounded-input border border-warning/40 bg-amber-50 p-4 text-sm text-ink">
            <strong class="block text-warning">Perhatikan sebelum membayar</strong>
            <span>Pembayaran tidak dapat dikembalikan. Advokat dapat menerima atau menolak permintaan Anda.</span>
        </div>
        <p id="status-pembayaran" class="mt-4 text-sm text-ink-soft" aria-live="polite">Status pembayaran: {{ $pembayaran ? ['pending' => 'Menunggu', 'lunas' => 'Lunas', 'gagal' => 'Gagal', 'kedaluwarsa' => 'Kedaluwarsa', 'dibatalkan' => 'Dibatalkan'][$pembayaran->status] ?? 'Menunggu' : 'Belum dibuat' }}.</p>
        @if ($konsultasi->status === 'menunggu_pembayaran' && $konsultasi->batas_bayar && $konsultasi->batas_bayar->isFuture())
            <p class="mt-1 text-xs text-ink-soft">Batas pembayaran: {{ $konsultasi->batas_bayar->translatedFormat('d F Y, H:i') }} WIB</p>
        @endif
        @if ($konsultasi->status !== 'menunggu_pembayaran')
            <p class="mt-4 text-sm font-semibold">Status konsultasi: {{ ['menunggu_pembayaran' => 'Menunggu Pembayaran', 'diajukan' => 'Menunggu Tanggapan', 'berlangsung' => 'Diterima / Berlangsung', 'selesai' => 'Selesai', 'ditolak' => 'Ditolak', 'dibatalkan' => 'Dibatalkan'][$konsultasi->status] ?? 'Menunggu' }}</p>
        @elseif (empty(config('midtrans.client_key')))
            <p class="mt-5 rounded-input border border-warning/40 bg-amber-50 p-4 text-sm">Key Midtrans Sandbox belum diatur pada `.env`.</p>
        @else
            <button id="btn-bayar" type="button" class="mt-6 min-h-12 w-full rounded-full bg-accent px-6 py-3 font-bold text-white shadow-btn hover:bg-accent-dark cursor-pointer">Bayar dengan Midtrans Snap</button>
            @if ($pembayaran?->status === 'pending')
                <button id="btn-batal" type="button" class="mt-3 min-h-[44px] w-full rounded-full border border-line px-6 py-3 text-sm font-semibold text-ink-soft hover:border-danger hover:text-danger transition cursor-pointer">Batalkan percobaan pembayaran</button>
            @endif
        @endif
    </div>
</section>

@if ($konsultasi->status === 'menunggu_pembayaran' && ! empty(config('midtrans.client_key')))
<script src="https://app.sandbox.midtrans.com/snap/snap.js" data-client-key="{{ config('midtrans.client_key') }}"></script>
<script>
    const statusEl = document.getElementById('status-pembayaran');
    let paymentId = @json($pembayaran?->id);
    const paymentLabels = {pending: 'Menunggu', lunas: 'Lunas', gagal: 'Gagal', kedaluwarsa: 'Kedaluwarsa', dibatalkan: 'Dibatalkan'};
    const consultationLabels = {menunggu_pembayaran: 'Menunggu Pembayaran', diajukan: 'Menunggu Tanggapan', berlangsung: 'Diterima / Berlangsung', selesai: 'Selesai', ditolak: 'Ditolak', dibatalkan: 'Dibatalkan'};
    const pollStatus = async () => {
        if (paymentId) {
        const response = await fetch('/pembayaran/' + paymentId + '/status', {headers: {'Accept': 'application/json'}});
        if (response.ok) {
            const state = await response.json();
            statusEl.textContent = 'Status pembayaran: ' + (paymentLabels[state.status] || 'Menunggu') + '. Status konsultasi: ' + (consultationLabels[state.consultation_status] || 'Menunggu') + '.';
            if (state.consultation_status === 'diajukan') clearInterval(pollTimer);
        }
        }
    };
    const pollTimer = setInterval(pollStatus, 5000);
    document.getElementById('btn-bayar').addEventListener('click', async (event) => {
        const button = event.currentTarget;
        button.disabled = true;
        try {
            const response = await fetch(@json(route('pembayaran.inisialisasi', $konsultasi->id)), {
                method: 'POST', headers: {'Accept': 'application/json', 'X-CSRF-TOKEN': @json(csrf_token())}
            });
            const data = await response.json();
            if (!response.ok || !data.snap_token) throw new Error(data.message || 'Token pembayaran tidak tersedia.');
            paymentId = data.payment_id;
            snap.pay(data.snap_token, {
                onSuccess: pollStatus,
                onPending: pollStatus,
                onError: () => { statusEl.textContent = 'Transaksi gagal. Anda dapat mencoba lagi.'; },
                onClose: pollStatus
            });
        } catch (error) {
            statusEl.textContent = error.message;
        } finally {
            button.disabled = false;
        }
    });
    const cancelButton = document.getElementById('btn-batal');
    if (cancelButton) cancelButton.addEventListener('click', async () => {
        const response = await fetch(@json(route('pembayaran.batal', $pembayaran?->id ?? 0)), {
            method: 'POST', headers: {'Accept': 'application/json', 'X-CSRF-TOKEN': @json(csrf_token())}
        });
        const result = await response.json();
        statusEl.textContent = result.cancelled ? 'Percobaan pembayaran dibatalkan. Konsultasi tetap menunggu pembayaran dan dapat dicoba lagi.' : 'Pembatalan belum dikonfirmasi Midtrans. Periksa kembali status transaksi.';
        if (result.cancelled) window.location.reload();
    });
</script>
@endif
@endsection
