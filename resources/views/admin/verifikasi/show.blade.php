@extends('layouts.admin')

@section('title', 'Detail Verifikasi Advokat — Admin Konsulaw')

@section('content')
@php
    $u = $profil->user;
    $namaAdvokat = $u->nama ?? $u->name ?? 'Advokat';
    $isPending = $profil->status_verifikasi === \App\Models\ProfilAdvokat::STATUS_PENDING;
    $labelsDokumen = [
        'Ijazah' => 'Ijazah Sarjana Hukum (S.H.)',
        'BAS'    => 'Berita Acara Sumpah (BAS)',
        'KTA'    => 'Kartu Tanda Anggota (KTA)',
    ];
@endphp

<div class="mx-auto max-w-6xl space-y-6 pb-10">
        {{-- Breadcrumb & Header --}}
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <a href="{{ route('admin.verifikasi.index') }}"
                   class="inline-flex min-h-[44px] items-center gap-1.5 text-xs font-semibold text-ink-soft hover:text-accent mb-1">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5 3 12m0 0 7.5-7.5M3 12h18" /></svg>
                    Kembali ke Antrean Verifikasi
                </a>
                <div class="flex flex-wrap items-center gap-3">
                    <h1 class="font-display text-2xl font-bold text-ink">{{ $namaAdvokat }}</h1>
                    <x-badge-status :status="$profil->status_verifikasi" size="sm" />
                </div>
            </div>
        </div>

        {{-- Alert --}}
        @if(session('error'))
            <div class="rounded-[14px] border border-danger/30 bg-red-50 px-4 py-3 text-sm font-medium text-danger" role="alert">
                {{ session('error') }}
            </div>
        @endif
        @if($errors->any())
            <div class="rounded-[14px] border border-danger/30 bg-red-50 px-4 py-3 text-sm text-danger" role="alert">
                <ul class="list-disc list-inside space-y-1">
                    @foreach($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @if($isPending && $adaBerkasRusak)
            <div class="flex items-start gap-2.5 rounded-[14px] border border-danger/30 bg-red-50 px-4 py-3 text-sm text-danger">
                <svg class="h-5 w-5 shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 3.75h.008v.008H12v-.008Z" /></svg>
                <span>Sebagian berkas belum diunggah atau tidak dapat dibuka di penyimpanan server. Tombol <strong>Setujui</strong> dinonaktifkan; silakan gunakan <strong>Tolak</strong> dengan catatan agar advokat mengunggah ulang.</span>
            </div>
        @endif

        {{-- Grid Side-by-Side: Data Profesional vs Preview 3 Dokumen --}}
        <div class="grid grid-cols-1 gap-6 lg:grid-cols-12">
            {{-- Kiri: Data Profesional & Aksi --}}
            <div class="lg:col-span-5 space-y-6">
                <div class="rounded-[20px] border border-line bg-paper p-6 shadow-card space-y-4">
                    <h2 class="font-display text-lg font-bold text-ink border-b border-line pb-3">Data Profesional</h2>

                    <dl class="space-y-3 text-sm">
                        <div>
                            <dt class="text-xs font-semibold text-ink-soft">Nama Lengkap</dt>
                            <dd class="font-semibold text-ink">{{ $namaAdvokat }}</dd>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <dt class="text-xs font-semibold text-ink-soft">Email</dt>
                                <dd class="text-ink break-all">{{ $u->email ?? '—' }}</dd>
                            </div>
                            <div>
                                <dt class="text-xs font-semibold text-ink-soft">No. HP</dt>
                                <dd class="text-ink">{{ $u->no_hp ?? '—' }}</dd>
                            </div>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <dt class="text-xs font-semibold text-ink-soft">No. KTA</dt>
                                <dd class="font-semibold text-ink break-words">{{ $profil->no_kta ?? '—' }}</dd>
                            </div>
                            <div>
                                <dt class="text-xs font-semibold text-ink-soft">No. BAS</dt>
                                <dd class="font-semibold text-ink break-words">{{ $profil->no_bas ?? '—' }}</dd>
                            </div>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <dt class="text-xs font-semibold text-ink-soft">Pengalaman</dt>
                                <dd class="text-ink">{{ $profil->pengalaman ?? ($profil->tahun_mulai_praktik ? 'Sejak ' . $profil->tahun_mulai_praktik : '—') }}</dd>
                            </div>
                            <div>
                                <dt class="text-xs font-semibold text-ink-soft">Organisasi / Kantor</dt>
                                <dd class="text-ink">{{ $profil->nama_organisasi ?? '—' }}</dd>
                            </div>
                        </div>
                        <div>
                            <dt class="text-xs font-semibold text-ink-soft mb-1">Bidang Keahlian</dt>
                            <dd class="flex flex-wrap gap-1.5">
                                @forelse($profil->bidangHukum as $b)
                                    <span class="rounded-full border border-line bg-ivory px-2.5 py-0.5 text-xs font-medium text-ink">{{ $b->nama }}</span>
                                @empty
                                    <span class="text-xs text-ink-soft">—</span>
                                @endforelse
                            </dd>
                        </div>
                        <div>
                            <dt class="text-xs font-semibold text-ink-soft mb-1">Wilayah Praktik</dt>
                            <dd class="flex flex-wrap gap-1.5">
                                @forelse($profil->wilayahPraktik as $w)
                                    <span class="rounded-full border border-line bg-ivory px-2.5 py-0.5 text-xs font-medium text-ink">{{ $w->nama }}</span>
                                @empty
                                    <span class="text-xs text-ink-soft">{{ $u->wilayah->nama ?? '—' }}</span>
                                @endforelse
                            </dd>
                        </div>
                        @if($profil->biografi)
                            <div>
                                <dt class="text-xs font-semibold text-ink-soft">Biografi Singkat</dt>
                                <dd class="mt-1 text-xs text-ink-soft leading-relaxed">{{ $profil->biografi }}</dd>
                            </div>
                        @endif
                    </dl>

                    @if($profil->diverifikasi_pada)
                        <div class="border-t border-line pt-3 text-xs text-ink-soft">
                            Diperiksa oleh <strong>{{ $profil->diverifikasiOleh->nama ?? 'Administrator' }}</strong>
                            pada {{ $profil->diverifikasi_pada->translatedFormat('d M Y, H:i') }}.
                            @if($profil->catatan_verifikasi)
                                <p class="mt-1 text-danger">Catatan: {{ $profil->catatan_verifikasi }}</p>
                            @endif
                        </div>
                    @endif
                </div>

                {{-- Panel Keputusan Admin --}}
                @if($isPending)
                    <div class="rounded-[20px] border border-line bg-paper p-6 shadow-card space-y-3">
                        <h2 class="font-display text-base font-bold text-ink">Keputusan Verifikasi</h2>
                        <p class="text-xs text-ink-soft">
                            Pastikan nama, No. KTA, dan No. BAS cocok dengan dokumen. Status verifikasi platform bukan pengesahan resmi pemerintah atau organisasi advokat.
                        </p>
                        <div class="flex flex-col sm:flex-row gap-3 pt-2">
                            <button type="button"
                                    @disabled($adaBerkasRusak)
                                    onclick="openModalSetujui()"
                                    class="flex-1 min-h-[44px] inline-flex items-center justify-center gap-2 rounded-full bg-success px-5 py-2.5 text-xs font-bold text-white transition {{ $adaBerkasRusak ? 'opacity-50 cursor-not-allowed' : 'hover:opacity-90 cursor-pointer' }}">
                                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" /></svg>
                                Setujui Verifikasi
                            </button>
                            <button type="button"
                                    onclick="openModalTolak()"
                                    class="flex-1 min-h-[44px] inline-flex items-center justify-center gap-2 rounded-full border border-danger bg-paper px-5 py-2.5 text-xs font-bold text-danger transition hover:bg-red-50 cursor-pointer">
                                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" /></svg>
                                Tolak Verifikasi
                            </button>
                        </div>
                    </div>
                @endif
            </div>

            {{-- Kanan: Preview 3 Dokumen (D7) --}}
            <div class="lg:col-span-7 space-y-5">
                @foreach($labelsDokumen as $jenis => $label)
                    @php $card = $dokumenCards[$jenis]; $dok = $card['model']; @endphp
                    <div class="rounded-[20px] border border-line bg-paper p-5 shadow-card">
                        <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
                            <div>
                                <h3 class="font-display text-base font-bold text-ink">{{ $label }}</h3>
                                @if($dok)
                                    <p class="text-xs text-ink-soft">Diunggah: {{ $dok->updated_at->translatedFormat('d M Y, H:i') }}</p>
                                @endif
                            </div>
                            @if($dok && $card['dapat_dibuka'])
                                <a href="{{ route('admin.dokumen.unduh', $dok->id) }}"
                                   class="inline-flex min-h-[44px] items-center gap-1.5 rounded-full border border-line bg-ivory px-4 py-1.5 text-xs font-semibold text-ink transition hover:border-accent hover:text-accent">
                                    <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5M16.5 12 12 16.5m0 0L7.5 12m4.5 4.5V3" /></svg>
                                    Unduh
                                </a>
                            @endif
                        </div>

                        @if(! $dok || ! $card['dapat_dibuka'])
                            <div class="rounded-[14px] border border-danger/30 bg-red-50 p-6 text-center text-xs text-danger">
                                <svg class="mx-auto h-8 w-8 mb-1.5" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 3.75h.008v.008H12v-.008Z" /></svg>
                                <p class="font-semibold">Berkas tidak dapat dibuka</p>
                                <p class="mt-0.5">Dokumen belum diunggah atau berkas hilang/rusak di penyimpanan server.</p>
                            </div>
                        @elseif($card['is_pdf'])
                            <iframe src="{{ route('admin.dokumen.preview', $dok->id) }}"
                                    title="Preview {{ $label }}"
                                    class="w-full h-72 sm:h-96 rounded-[14px] border border-line bg-ivory"></iframe>
                        @elseif($card['is_image'])
                            <div class="overflow-hidden rounded-[14px] border border-line bg-ivory p-2">
                                <img src="{{ route('admin.dokumen.preview', $dok->id) }}"
                                     alt="Preview {{ $label }}"
                                     class="mx-auto max-h-96 rounded-[10px] object-contain">
                            </div>
                        @else
                            <div class="rounded-[14px] border border-line bg-ivory p-6 text-center text-xs text-ink-soft">
                                Pratinjau tidak tersedia untuk tipe berkas ini. Silakan gunakan tombol <strong>Unduh</strong>.
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>
        </div>
</div>

@if($isPending)
    {{-- Modal Konfirmasi Setujui --}}
    <div id="modal-setujui" class="fixed inset-0 z-50 hidden bg-black/50 flex items-center justify-center p-4">
        <div class="bg-paper rounded-[20px] border border-line p-6 max-w-md w-full shadow-2xl">
            <h3 class="font-display text-lg font-bold text-ink">Setujui Verifikasi Advokat?</h3>
            <p class="mt-2 text-xs text-ink-soft leading-relaxed">
                Akun <strong>{{ $namaAdvokat }}</strong> akan berstatus <strong>Terverifikasi</strong>, tampil di direktori publik dengan badge Terverifikasi, dan menerima notifikasi otomatis.
            </p>
            <form method="POST" action="{{ route('admin.verifikasi.setujui', $profil->id) }}" class="mt-5 flex flex-col-reverse sm:flex-row sm:justify-end gap-2">
                @csrf
                <button type="button" onclick="closeModalSetujui()"
                        class="min-h-[44px] rounded-full border border-line bg-paper px-4 py-2 text-xs font-semibold text-ink-soft hover:bg-ivory cursor-pointer">
                    Batal
                </button>
                <button type="submit"
                        class="min-h-[44px] rounded-full bg-success px-5 py-2 text-xs font-bold text-white hover:opacity-90 cursor-pointer">
                    Ya, Setujui
                </button>
            </form>
        </div>
    </div>

    {{-- Modal Tolak (Alasan Wajib + Checklist Dokumen D3) --}}
    <div id="modal-tolak" class="fixed inset-0 z-50 hidden bg-black/50 flex items-center justify-center p-4">
        <div class="bg-paper rounded-[20px] border border-line p-6 max-w-md w-full max-h-[90vh] overflow-y-auto shadow-2xl">
            <div class="flex items-center justify-between mb-3">
                <h3 class="font-display text-lg font-bold text-danger">Tolak Verifikasi Advokat</h3>
                <button type="button" onclick="closeModalTolak()" aria-label="Tutup" class="flex h-11 w-11 items-center justify-center rounded-full text-ink-soft hover:bg-ivory hover:text-ink cursor-pointer">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" /></svg>
                </button>
            </div>
            <form method="POST" action="{{ route('admin.verifikasi.tolak', $profil->id) }}" class="space-y-4">
                @csrf
                <div>
                    <label for="alasan_penolakan" class="block text-xs font-bold text-ink mb-1.5">
                        Alasan Penolakan <span class="text-danger">*</span>
                    </label>
                    <textarea id="alasan_penolakan" name="alasan_penolakan" rows="4" required minlength="10" maxlength="1000"
                              placeholder="Jelaskan dokumen yang bermasalah dan langkah perbaikan (minimal 10 karakter)..."
                              class="block w-full rounded-[14px] border border-line bg-ivory px-3.5 py-2.5 text-xs text-ink placeholder-ink-soft/60 focus:border-danger focus:outline-none focus:ring-2 focus:ring-danger/20">{{ old('alasan_penolakan') }}</textarea>
                </div>

                <div>
                    <p class="text-xs font-bold text-ink mb-1.5">Tandai Dokumen Bermasalah (opsional)</p>
                    <p class="text-[11px] text-ink-soft mb-2">Jika tidak ada yang dicentang, seluruh dokumen ditandai tidak valid.</p>
                    <div class="space-y-1.5">
                        @foreach($labelsDokumen as $jenis => $label)
                            <label class="flex min-h-[40px] items-center gap-2 text-xs text-ink cursor-pointer">
                                <input type="checkbox" name="dokumen_bermasalah[]" value="{{ $jenis }}"
                                       class="h-4 w-4 rounded border-line text-danger focus:ring-danger">
                                <span>{{ $label }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>

                <div class="flex flex-col-reverse sm:flex-row sm:items-center sm:justify-end gap-2 pt-2">
                    <button type="button" onclick="closeModalTolak()"
                            class="min-h-[44px] rounded-full border border-line bg-paper px-4 py-2 text-xs font-semibold text-ink-soft hover:bg-ivory cursor-pointer">
                        Batal
                    </button>
                    <button type="submit"
                            class="min-h-[44px] rounded-full border border-danger bg-danger px-4 py-2 text-xs font-bold text-white hover:opacity-90 cursor-pointer">
                        Kirim Penolakan
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function openModalSetujui() {
            document.getElementById('modal-setujui').classList.remove('hidden');
        }
        function closeModalSetujui() {
            document.getElementById('modal-setujui').classList.add('hidden');
        }
        function openModalTolak() {
            document.getElementById('modal-tolak').classList.remove('hidden');
        }
        function closeModalTolak() {
            document.getElementById('modal-tolak').classList.add('hidden');
        }
    </script>
@endif
@endsection
