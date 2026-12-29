@extends(auth()->user()?->role === 'advokat' ? 'layouts.advokat' : 'layouts.warga')

@section('title', 'Ruang Chat Konsultasi: ' . $konsultasi->judul . ' — Konsulaw')

@php
    $isMasyarakat = (auth()->id() === $konsultasi->masyarakat_id);
    $isAdvokat    = (auth()->id() === $konsultasi->advokat_id);

    $lawanBicara = $isMasyarakat ? $konsultasi->advokat : $konsultasi->masyarakat;
    $namaLawan   = $lawanBicara->nama ?? $lawanBicara->name ?? ($isMasyarakat ? 'Advokat' : 'Masyarakat');
    $parts       = preg_split('/\s+/', trim($namaLawan)) ?: ['L', 'B'];
    $inisialLawan= mb_strtoupper(mb_substr($parts[0] ?? 'L', 0, 1) . mb_substr($parts[1] ?? 'B', 0, 1));
    $pesanList   = $konsultasi->pesan ?? collect();
@endphp

@section('content')
<div class="min-h-[80vh] py-4 pb-24 sm:py-8 bg-ivory">
    <div class="mx-auto max-w-4xl px-3 sm:px-6 lg:px-8">
        {{-- Chat Room Card Wrapper --}}
        <div class="rounded-[20px] sm:rounded-[24px] border border-line bg-paper shadow-card overflow-hidden flex flex-col h-[calc(100dvh-13.5rem)] sm:h-[75vh] min-h-[420px] sm:min-h-[550px]">
            {{-- 1. Top Bar / Header Chat --}}
            <div class="border-b border-line bg-ivory/80 px-3 sm:px-5 py-3 flex flex-wrap sm:flex-nowrap items-center justify-between gap-2 sm:gap-3 shrink-0">
                <div class="flex items-center gap-2 sm:gap-3 min-w-0 flex-1">
                    <a href="{{ route('konsultasi.show', $konsultasi->id) }}" class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full text-ink-soft hover:text-accent hover:bg-paper transition" title="Kembali ke Rincian Kasus" aria-label="Kembali ke Rincian Kasus">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5 3 12m0 0 7.5-7.5M3 12h18" />
                        </svg>
                    </a>

                    {{-- Avatar Lawan Bicara --}}
                    @if ($lawanBicara->foto_profil)
                        <img src="{{ asset('storage/' . $lawanBicara->foto_profil) }}" alt="{{ $namaLawan }}" class="h-10 w-10 rounded-full object-cover shrink-0 ring-2 ring-accent-soft">
                    @else
                        <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-accent text-white font-display font-bold text-sm ring-2 ring-accent-soft">
                            {{ $inisialLawan }}
                        </div>
                    @endif

                    <div class="min-w-0">
                        <div class="flex items-center gap-2">
                            <h2 class="font-display text-sm sm:text-base font-bold text-ink truncate leading-tight">
                                {{ $namaLawan }}
                            </h2>
                            <span class="rounded-full px-2 py-0.5 text-[10px] font-bold uppercase tracking-wider {{ $isMasyarakat ? 'bg-amber-50 text-amber-800 border border-amber-200' : 'bg-emerald-50 text-emerald-800 border border-emerald-200' }}">
                                {{ $isMasyarakat ? 'Advokat' : 'Klien' }}
                            </span>
                        </div>
                        <p class="text-[11px] text-ink-soft truncate mt-0.5">
                            {{ $konsultasi->judul }}
                        </p>
                    </div>
                </div>

                {{-- Action Header: Status / Laporkan / Aksi Advokat --}}
                <div id="chat-header-actions" class="flex items-center gap-2 shrink-0">
                    @if (! $isReadOnly)
                        <span
                            id="chat-sync-indicator"
                            class="hidden sm:inline-flex items-center gap-1.5 rounded-full border border-emerald-200 bg-emerald-50 px-2.5 py-1 text-[11px] font-semibold text-emerald-800"
                            title="Pesan diperbarui otomatis setiap 4 detik"
                        >
                            <span class="h-1.5 w-1.5 rounded-full bg-emerald-500 animate-pulse"></span>
                            Aktif
                        </span>
                    @endif
                    @if (! $isAdvokat && $user->role === 'masyarakat')
                        @if (! empty($sudahLaporLayanan))
                            <button
                                type="button"
                                disabled
                                class="inline-flex min-h-[44px] items-center gap-1.5 rounded-full border border-line bg-ivory px-3.5 py-1.5 text-xs font-semibold text-ink-soft cursor-not-allowed"
                            >
                                <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" />
                                </svg>
                                Sudah dilaporkan
                            </button>
                        @else
                            <button
                                type="button"
                                data-lapor-trigger
                                data-lapor-tipe="{{ \App\Models\Laporan::TARGET_LAYANAN }}"
                                data-lapor-id="{{ $konsultasi->id }}"
                                data-lapor-label="Layanan Konsultasi"
                                class="inline-flex min-h-[44px] items-center gap-1.5 rounded-full border border-danger/40 bg-paper px-3.5 py-1.5 text-xs font-semibold text-danger transition hover:bg-red-50 cursor-pointer"
                            >
                                <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 3v1.5M3 21v-6m0 0 2.77-.693a9 9 0 0 1 6.208.682l.108.054a9 9 0 0 0 6.086.71l3.114-.732a48.524 48.524 0 0 1-.005-10.499l-3.11.732a9 9 0 0 1-6.085-.711l-.108-.054a9 9 0 0 0-6.208-.682L3 4.5M3 15V4.5" />
                                </svg>
                                Laporkan Layanan
                            </button>
                        @endif
                    @endif
                    @if (! $isReadOnly && $isAdvokat)
                        @can('selesai', $konsultasi)
                            <form id="form-selesaikan-konsultasi" action="{{ route('konsultasi.selesaikan', $konsultasi->id) }}" method="POST" onsubmit="return confirm('Apakah Anda yakin ingin menyelesaikan sesi konsultasi hukum ini? Setelah selesai, ruang percakapan akan ditutup dalam mode arsip read-only.')">
                                @csrf
                                <button
                                    type="submit"
                                    class="min-h-[44px] rounded-full border border-line bg-paper hover:bg-red-50 hover:border-danger hover:text-danger px-3.5 py-1.5 text-xs font-bold text-ink-soft transition shadow-2xs cursor-pointer"
                                    title="Tandai konsultasi telah tuntas diselesaikan"
                                >
                                    Selesaikan Konsultasi &check;
                                </button>
                            </form>
                        @endcan
                    @elseif ($isReadOnly)
                        <span class="inline-flex items-center gap-1 rounded-full bg-neutral-100 border border-neutral-300 px-3 py-1 text-xs font-semibold text-neutral-700">
                            Arsip (Read-Only)
                        </span>
                    @endif
                </div>
            </div>

            {{-- 2. Message History Box (Scrollable) --}}
            <div
                id="chat-box"
                data-poll-url="{{ route('konsultasi.chat.pesan', $konsultasi->id) }}"
                class="flex-1 p-4 sm:p-6 overflow-y-auto space-y-4 bg-ivory/30"
            >
                {{-- System Greeting Bubble --}}
                <div class="mx-auto max-w-lg rounded-[16px] bg-paper border border-line p-4 text-center shadow-2xs">
                    <span class="inline-flex items-center gap-1 text-[11px] font-bold text-accent">
                        <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                        </svg>
                        Sesi Konsultasi Pra-Litigasi Resmi Dimulai
                    </span>
                    <p class="mt-1 text-xs text-ink-soft leading-relaxed">
                        Percakapan ini bersifat rahasia antara pemohon dan advokat. Sampaikan klarifikasi berkas atau pertanyaan hukum Anda di ruang ini.
                    </p>
                    <a href="{{ route('konsultasi.show', $konsultasi->id) }}" class="mt-2 inline-block text-[11px] font-bold text-accent hover:underline">
                        Lihat Pokok Kronologi & Berkas Awal &rarr;
                    </a>
                </div>

                {{-- Skeleton Loading Chat (tampil saat sinkronisasi pesan — baselineui.md §7) --}}
                <div id="chat-skeleton-loading" class="hidden">
                    <x-skeleton variant="chat" :count="3" />
                </div>

                {{-- Pesan-Pesan Percakapan --}}
                @foreach ($pesanList as $pesan)
                    @php
                        $isMe = ($pesan->pengirim_id === auth()->id());
                    @endphp
                    <div class="flex {{ $isMe ? 'justify-end' : 'justify-start' }}" data-pesan-id="{{ $pesan->id }}">
                        <div class="max-w-[88%] sm:max-w-[70%] space-y-1">
                            {{-- Bubble Pesan --}}
                            <div class="rounded-[18px] p-3 sm:p-4 text-xs sm:text-sm leading-relaxed {{ $isMe ? 'bg-accent text-white rounded-br-xs shadow-btn' : 'bg-paper text-ink border border-line rounded-bl-xs shadow-2xs' }}">
                                @if ($pesan->isi)
                                    <p class="whitespace-pre-line break-words">{{ $pesan->isi }}</p>
                                @endif

                                {{-- Lampiran Berkas dalam Chat (Rute Privat Berotorisasi KonsultasiPolicy) --}}
                                @if ($pesan->lampiran)
                                    <div class="mt-2.5 pt-2 border-t {{ $isMe ? 'border-white/20' : 'border-line' }} flex items-center justify-between gap-2">
                                        <div class="flex items-center gap-2 min-w-0">
                                            <svg class="h-4 w-4 shrink-0 {{ $isMe ? 'text-white' : 'text-accent' }}" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="m18.375 12.739-7.693 7.693a4.5 4.5 0 0 1-6.364-6.364l10.94-10.94A3 3 0 1 1 19.5 7.372L8.552 18.32m.009-.01-.01.01m5.699-9.941-7.81 7.81a1.5 1.5 0 0 0 2.112 2.13" />
                                            </svg>
                                            <span class="text-xs truncate font-medium {{ $isMe ? 'text-white' : 'text-ink' }}">
                                                Lampiran Berkas
                                            </span>
                                        </div>
                                        <a
                                            href="{{ route('konsultasi.chat.lampiran', [$konsultasi->id, $pesan->id]) }}"
                                            target="_blank"
                                            rel="noopener noreferrer"
                                            class="rounded-full px-2.5 py-1 text-[10px] font-bold uppercase transition {{ $isMe ? 'bg-white/20 text-white hover:bg-white/30' : 'bg-ivory border border-line text-ink hover:text-accent' }}"
                                        >
                                            Buka Berkas
                                        </a>
                                    </div>
                                @endif
                            </div>

                            {{-- Waktu Pesan --}}
                            <p class="text-[10px] text-ink-soft/70 px-1 {{ $isMe ? 'text-right' : 'text-left' }}">
                                {{ $pesan->created_at->translatedFormat('H:i') }}
                            </p>
                        </div>
                    </div>
                @endforeach
            </div>

            {{-- 3. Input Bar Pesan --}}
            @if (! $isReadOnly)
                <div id="chat-input-area" class="border-t border-line bg-paper p-3 sm:p-4 shrink-0">
                    @if (session('error') || $errors->any())
                        <div class="mb-2.5 rounded-[12px] border border-danger/30 bg-red-50 px-3 py-2 text-xs text-danger">
                            {{ session('error') ?? $errors->first() }}
                        </div>
                    @endif
                    <div id="chat-error-banner" role="alert" class="hidden mb-2.5 rounded-[12px] border border-danger/30 bg-red-50 px-3 py-2 text-xs text-danger"></div>

                    <form id="chat-send-form" action="{{ route('konsultasi.chat.kirim', $konsultasi->id) }}" method="POST" enctype="multipart/form-data" class="space-y-2">
                        @csrf
                        <div class="flex items-end gap-2">
                            {{-- Lampirkan Dokumen Button --}}
                            <div class="relative shrink-0">
                                <label for="chat-file-input" class="flex h-11 w-11 items-center justify-center rounded-full bg-ivory border border-line text-ink-soft hover:text-accent hover:border-accent cursor-pointer transition" title="Lampirkan Dokumen (PDF/JPG/PNG, maks 5 MB)">
                                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="m18.375 12.739-7.693 7.693a4.5 4.5 0 0 1-6.364-6.364l10.94-10.94A3 3 0 1 1 19.5 7.372L8.552 18.32m.009-.01-.01.01m5.699-9.941-7.81 7.81a1.5 1.5 0 0 0 2.112 2.13" />
                                    </svg>
                                </label>
                                <input
                                    type="file"
                                    id="chat-file-input"
                                    name="lampiran"
                                    accept=".pdf,.jpg,.jpeg,.png"
                                    class="hidden"
                                    onchange="tampilkanPreviewFile(this)"
                                >
                            </div>

                            {{-- Textarea Pesan --}}
                            <div class="flex-1 min-w-0">
                                <textarea
                                    id="chat-isi-input"
                                    name="isi"
                                    rows="1"
                                    maxlength="3000"
                                    placeholder="Tulis pesan konsultasi hukum Anda..."
                                    class="w-full min-h-[44px] resize-none rounded-[16px] border border-line bg-ivory px-4 py-2.5 text-xs sm:text-sm text-ink placeholder:text-ink-soft/60 focus:border-accent focus:bg-paper focus:outline-none"
                                ></textarea>
                            </div>

                            {{-- Tombol Kirim Pesan --}}
                            <button
                                id="chat-submit-btn"
                                type="submit"
                                class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-accent hover:bg-accent-dark text-white shadow-btn transition hover:-translate-y-0.5 active:scale-95 disabled:opacity-50 disabled:cursor-not-allowed cursor-pointer"
                                title="Kirim Pesan"
                                aria-label="Kirim Pesan"
                            >
                                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 12 3.269 3.125A59.769 59.769 0 0 1 21.485 12 59.768 59.768 0 0 1 3.27 20.875L5.999 12Zm0 0h7.5" />
                                </svg>
                            </button>
                        </div>

                        {{-- Preview Nama File Terpilih --}}
                        <div id="file-preview-strip" class="hidden text-xs text-ink-soft flex items-center justify-between bg-ivory px-3 py-1.5 rounded-[12px] border border-line">
                            <span id="file-preview-name" class="truncate font-medium text-ink"></span>
                            <button type="button" onclick="hapusFileTerpilih()" class="text-danger font-bold ml-2 hover:underline cursor-pointer">
                                Hapus Berkas &times;
                            </button>
                        </div>
                    </form>
                </div>
            @else
                {{-- Banner Read-Only saat Konsultasi Selesai (B2.5) --}}
                <div class="border-t border-line bg-neutral-50 p-4 text-center text-xs text-ink-soft shrink-0">
                    <p class="font-medium text-ink">
                        Sesi konsultasi ini telah resmi diselesaikan.
                    </p>
                    <p class="mt-0.5 text-[11px]">
                        Ruang pesan dikunci dalam mode baca (read-only). Seluruh riwayat telaah hukum dan berkas lampiran tetap dapat diakses untuk keperluan arsip Anda.
                    </p>
                </div>
            @endif
        </div>
    </div>
</div>

<script>
    function scrollKeBawah(paksa = true) {
        const box = document.getElementById('chat-box');
        if (!box) return;
        const dekatBawah = (box.scrollHeight - box.scrollTop - box.clientHeight) < 120;
        if (paksa || dekatBawah) {
            box.scrollTop = box.scrollHeight;
        }
    }

    function tampilkanPreviewFile(input) {
        const strip = document.getElementById('file-preview-strip');
        const nameEl = document.getElementById('file-preview-name');
        if (!strip || !nameEl) return;
        if (input.files && input.files[0]) {
            nameEl.textContent = 'Berkas terlampir: ' + input.files[0].name + ' (' + Math.round(input.files[0].size / 1024) + ' KB)';
            strip.classList.remove('hidden');
        } else {
            strip.classList.add('hidden');
        }
    }

    function hapusFileTerpilih() {
        const input = document.getElementById('chat-file-input');
        const strip = document.getElementById('file-preview-strip');
        if (input) input.value = '';
        if (strip) strip.classList.add('hidden');
    }

    document.addEventListener('DOMContentLoaded', function () {
        scrollKeBawah(true);

        @if (! $isReadOnly)
        const chatBox = document.getElementById('chat-box');
        const sendForm = document.getElementById('chat-send-form');
        const isiInput = document.getElementById('chat-isi-input');
        const fileInput = document.getElementById('chat-file-input');
        const submitBtn = document.getElementById('chat-submit-btn');
        const errorBanner = document.getElementById('chat-error-banner');
        const pollUrl = chatBox ? chatBox.dataset.pollUrl : @json(route('konsultasi.chat.pesan', $konsultasi->id));
        const pollIntervalMs = 4000;

        let lastMessageId = @json((int) ($pesanList->last()?->id ?? 0));
        let isPolling = false;
        let isSending = false;
        let pollTimer = null;

        function tampilkanError(pesan) {
            if (!errorBanner) return;
            if (pesan) {
                errorBanner.textContent = pesan;
                errorBanner.classList.remove('hidden');
            } else {
                errorBanner.textContent = '';
                errorBanner.classList.add('hidden');
            }
        }

        function buatIkonKlip(isMe) {
            const svgNS = 'http://www.w3.org/2000/svg';
            const svg = document.createElementNS(svgNS, 'svg');
            svg.setAttribute('class', 'h-4 w-4 shrink-0 ' + (isMe ? 'text-white' : 'text-accent'));
            svg.setAttribute('fill', 'none');
            svg.setAttribute('viewBox', '0 0 24 24');
            svg.setAttribute('stroke-width', '2');
            svg.setAttribute('stroke', 'currentColor');
            svg.setAttribute('aria-hidden', 'true');

            const path = document.createElementNS(svgNS, 'path');
            path.setAttribute('stroke-linecap', 'round');
            path.setAttribute('stroke-linejoin', 'round');
            path.setAttribute('d', 'm18.375 12.739-7.693 7.693a4.5 4.5 0 0 1-6.364-6.364l10.94-10.94A3 3 0 1 1 19.5 7.372L8.552 18.32m.009-.01-.01.01m5.699-9.941-7.81 7.81a1.5 1.5 0 0 0 2.112 2.13');
            svg.appendChild(path);

            return svg;
        }

        function tambahBubblePesan(item, paksaScroll = false) {
            if (!chatBox || !item || !item.id) return;
            if (chatBox.querySelector('[data-pesan-id="' + item.id + '"]')) return;

            const isMe = Boolean(item.is_me);
            const row = document.createElement('div');
            row.className = 'flex ' + (isMe ? 'justify-end' : 'justify-start');
            row.setAttribute('data-pesan-id', String(item.id));

            const col = document.createElement('div');
            col.className = 'max-w-[80%] sm:max-w-[70%] space-y-1';

            const bubble = document.createElement('div');
            bubble.className = 'rounded-[18px] p-4 text-xs sm:text-sm leading-relaxed ' + (
                isMe
                    ? 'bg-accent text-white rounded-br-xs shadow-btn'
                    : 'bg-paper text-ink border border-line rounded-bl-xs shadow-2xs'
            );

            if (item.isi && item.isi.length > 0) {
                const p = document.createElement('p');
                p.className = 'whitespace-pre-line break-words';
                p.textContent = item.isi;
                bubble.appendChild(p);
            }

            if (item.lampiran_url) {
                const attWrap = document.createElement('div');
                attWrap.className = 'mt-2.5 pt-2 border-t ' + (isMe ? 'border-white/20' : 'border-line') + ' flex items-center justify-between gap-2';

                const left = document.createElement('div');
                left.className = 'flex items-center gap-2 min-w-0';
                left.appendChild(buatIkonKlip(isMe));

                const label = document.createElement('span');
                label.className = 'text-xs truncate font-medium ' + (isMe ? 'text-white' : 'text-ink');
                label.textContent = 'Lampiran Berkas';
                left.appendChild(label);

                const link = document.createElement('a');
                link.href = item.lampiran_url;
                link.target = '_blank';
                link.rel = 'noopener noreferrer';
                link.className = 'rounded-full px-2.5 py-1 text-[10px] font-bold uppercase transition ' + (
                    isMe
                        ? 'bg-white/20 text-white hover:bg-white/30'
                        : 'bg-ivory border border-line text-ink hover:text-accent'
                );
                link.textContent = 'Buka Berkas';

                attWrap.appendChild(left);
                attWrap.appendChild(link);
                bubble.appendChild(attWrap);
            }

            const timeEl = document.createElement('p');
            timeEl.className = 'text-[10px] text-ink-soft/70 px-1 ' + (isMe ? 'text-right' : 'text-left');
            timeEl.textContent = item.waktu || '';

            col.appendChild(bubble);
            col.appendChild(timeEl);
            row.appendChild(col);
            chatBox.appendChild(row);

            if (Number(item.id) > lastMessageId) {
                lastMessageId = Number(item.id);
            }

            scrollKeBawah(paksaScroll);
        }

        function kunciModeBacaSaja() {
            if (pollTimer) {
                clearInterval(pollTimer);
                pollTimer = null;
            }

            const syncBadge = document.getElementById('chat-sync-indicator');
            if (syncBadge) syncBadge.remove();

            const finishForm = document.getElementById('form-selesaikan-konsultasi');
            if (finishForm) finishForm.remove();

            const headerActions = document.getElementById('chat-header-actions');
            if (headerActions && !document.getElementById('chat-archived-badge')) {
                const badge = document.createElement('span');
                badge.id = 'chat-archived-badge';
                badge.className = 'inline-flex items-center gap-1 rounded-full bg-neutral-100 border border-neutral-300 px-3 py-1 text-xs font-semibold text-neutral-700';
                badge.textContent = 'Arsip (Baca Saja)';
                headerActions.appendChild(badge);
            }

            const inputArea = document.getElementById('chat-input-area');
            if (inputArea) {
                inputArea.className = 'border-t border-line bg-neutral-50 p-4 text-center text-xs text-ink-soft shrink-0';
                inputArea.textContent = '';

                const pTitle = document.createElement('p');
                pTitle.className = 'font-medium text-ink';
                pTitle.textContent = 'Sesi konsultasi ini telah resmi diselesaikan.';

                const pDesc = document.createElement('p');
                pDesc.className = 'mt-0.5 text-[11px]';
                pDesc.textContent = 'Ruang pesan dikunci dalam mode baca. Seluruh riwayat percakapan dan berkas lampiran tetap dapat diakses.';

                inputArea.appendChild(pTitle);
                inputArea.appendChild(pDesc);
            }
        }

        async function pollPesanBaru() {
            if (isPolling || document.hidden) return;
            isPolling = true;

            try {
                const response = await fetch(pollUrl + '?after=' + encodeURIComponent(String(lastMessageId)), {
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    credentials: 'same-origin',
                });

                if (response.status === 401 || response.status === 403) {
                    if (pollTimer) {
                        clearInterval(pollTimer);
                        pollTimer = null;
                    }
                    return;
                }

                if (!response.ok) return;

                const data = await response.json();
                if (Array.isArray(data.pesan) && data.pesan.length > 0) {
                    data.pesan.forEach(function (item) {
                        tambahBubblePesan(item, false);
                    });
                }

                if (data.last_id && Number(data.last_id) > lastMessageId) {
                    lastMessageId = Number(data.last_id);
                }

                if (data.is_read_only) {
                    kunciModeBacaSaja();
                }
            } catch (_) {
                // Abaikan gangguan jaringan sementara; polling berikutnya akan mencoba lagi
            } finally {
                isPolling = false;
            }
        }

        if (sendForm && isiInput) {
            isiInput.addEventListener('keydown', function (event) {
                if (event.key === 'Enter' && !event.shiftKey) {
                    event.preventDefault();
                    sendForm.requestSubmit();
                }
            });

            sendForm.addEventListener('submit', async function (event) {
                event.preventDefault();
                if (isSending) return;

                const teks = isiInput.value.trim();
                const adaFile = Boolean(fileInput && fileInput.files && fileInput.files.length > 0);
                if (teks === '' && !adaFile) {
                    tampilkanError('Pesan teks atau berkas lampiran wajib diisi.');
                    return;
                }

                isSending = true;
                tampilkanError('');
                if (submitBtn) submitBtn.disabled = true;

                try {
                    const formData = new FormData(sendForm);
                    const csrfInput = sendForm.querySelector('input[name="_token"]');
                    const headers = {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    };
                    if (csrfInput && csrfInput.value) {
                        headers['X-CSRF-TOKEN'] = csrfInput.value;
                    }

                    const response = await fetch(sendForm.action, {
                        method: 'POST',
                        headers: headers,
                        body: formData,
                        credentials: 'same-origin',
                    });

                    const payload = await response.json().catch(function () { return {}; });

                    if (!response.ok) {
                        const firstValidationError = payload.errors
                            ? Object.values(payload.errors).flat()[0]
                            : null;
                        tampilkanError(firstValidationError || payload.message || 'Gagal mengirim pesan. Silakan coba kembali.');
                        if (payload.is_read_only) {
                            kunciModeBacaSaja();
                        }
                        return;
                    }

                    if (payload.pesan) {
                        tambahBubblePesan(payload.pesan, true);
                    }

                    isiInput.value = '';
                    hapusFileTerpilih();
                    isiInput.focus();
                } catch (_) {
                    tampilkanError('Koneksi terputus saat mengirim pesan. Silakan coba lagi.');
                } finally {
                    isSending = false;
                    if (submitBtn) submitBtn.disabled = false;
                }
            });
        }

        pollTimer = setInterval(pollPesanBaru, pollIntervalMs);

        document.addEventListener('visibilitychange', function () {
            if (!document.hidden && pollTimer) {
                pollPesanBaru();
            }
        });

        window.addEventListener('beforeunload', function () {
            if (pollTimer) clearInterval(pollTimer);
        });
        @endif
    });
</script>
@if (! $isAdvokat && $user->role === 'masyarakat')
    <x-modal-laporan />
@endif
@endsection
