@extends('layouts.admin')

@section('title', 'Detail Verifikasi Ekonomi — Admin Konsulaw')

@section('content')
@php
    $u = $verifikasi->user;
    $namaWarga = $u->nama ?? $u->name ?? 'Masyarakat';
    $bisaPutuskanPending = $isTerbaru && $verifikasi->status === \App\Services\VerifikasiEkonomiService::STATUS_PENDING;
    $bisaKembalikanPending = $isTerbaru && $verifikasi->status === \App\Services\VerifikasiEkonomiService::STATUS_PRO_BONO;
    $cegahSetujui = $adaBerkasRusak || ($formatTidakDidukung ?? false);
    $aksiOld = old('_aksi');
@endphp

<div class="mx-auto max-w-6xl space-y-6 pb-10">
        {{-- Breadcrumb & Header --}}
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <a href="{{ route('admin.verifikasi-probono.index') }}"
                   class="inline-flex min-h-[44px] items-center gap-1.5 text-xs font-semibold text-ink-soft hover:text-accent mb-1">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5 3 12m0 0 7.5-7.5M3 12h18" /></svg>
                    Kembali ke Antrean Pro Bono
                </a>
                <div class="flex flex-wrap items-center gap-2.5">
                    <h1 class="font-display text-2xl font-bold text-ink">{{ $namaWarga }}</h1>
                    <x-badge-status :status="$verifikasi->status" size="sm" />
                    @if($isPeninjauanUlang)
                        <span class="inline-flex items-center rounded-full border border-warning/30 bg-amber-50 px-3 py-1 text-xs font-semibold text-warning">
                            Peninjauan Ulang
                        </span>
                    @endif
                    @if(! $isTerbaru)
                        <span class="inline-flex items-center rounded-full border border-line bg-paper px-3 py-1 text-xs font-semibold text-ink-soft">
                            Riwayat Terdahulu (Baca-Saja)
                        </span>
                    @endif
                </div>
            </div>
        </div>

        {{-- Alerts --}}
        @if(session('success'))
            <div class="rounded-[14px] border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-success" role="status" aria-live="polite">
                {{ session('success') }}
            </div>
        @endif
        @if(session('error'))
            <div class="rounded-[14px] border border-danger/30 bg-red-50 px-4 py-3 text-sm font-medium text-danger" role="alert" aria-live="assertive">
                {{ session('error') }}
            </div>
        @endif
        @if($errors->any())
            <div class="rounded-[14px] border border-danger/30 bg-red-50 px-4 py-3 text-sm text-danger" role="alert" aria-live="assertive">
                <ul class="list-disc list-inside space-y-1">
                    @foreach($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @if(! $isTerbaru && $recordTerbaru)
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 rounded-[14px] border border-line bg-paper px-4 py-3 text-sm text-ink-soft">
                <span>Record ini merupakan riwayat terdahulu dan bersifat baca-saja karena sudah terdapat siklus pemeriksaan yang lebih baru.</span>
                <a href="{{ route('admin.verifikasi-probono.show', $recordTerbaru->id) }}"
                   class="inline-flex items-center gap-1 text-xs font-bold text-accent hover:underline shrink-0">
                    Buka Record Terbaru (#{{ $recordTerbaru->id }}) &rarr;
                </a>
            </div>
        @elseif($isTerbaru && $verifikasi->status === 'reguler')
            <div class="rounded-[14px] border border-line bg-paper px-4 py-3 text-sm text-ink-soft">
                Record berstatus <strong>Reguler</strong> bersifat baca-saja. Warga dapat mengajukan ulang dengan mengunggah dokumen baru.
            </div>
        @endif

        @if($bisaPutuskanPending && $adaBerkasRusak)
            <div class="flex items-start gap-2.5 rounded-[14px] border border-danger/30 bg-red-50 px-4 py-3 text-sm text-danger">
                <svg class="h-5 w-5 shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 3.75h.008v.008H12v-.008Z" /></svg>
                <span>Berkas dokumen ekonomi tidak ditemukan atau tidak dapat dibuka di penyimpanan server. Tombol <strong>Tetapkan Pro Bono</strong> dinonaktifkan; gunakan <strong>Tetapkan Reguler</strong> disertai catatan agar warga mengunggah dokumen baru.</span>
            </div>
        @elseif($bisaPutuskanPending && ($formatTidakDidukung ?? false))
            <div class="flex items-start gap-2.5 rounded-[14px] border border-danger/30 bg-red-50 px-4 py-3 text-sm text-danger">
                <svg class="h-5 w-5 shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 3.75h.008v.008H12v-.008Z" /></svg>
                <span>Format berkas dokumen tidak didukung (hanya PDF, JPG, JPEG, atau PNG). Tombol <strong>Tetapkan Pro Bono</strong> dinonaktifkan; gunakan <strong>Tetapkan Reguler</strong> disertai catatan agar warga mengunggah ulang dokumen yang valid.</span>
            </div>
        @endif

        {{-- Grid Side-by-Side: Data Pemohon & Keputusan vs Preview Dokumen --}}
        <div class="grid grid-cols-1 gap-6 lg:grid-cols-12">
            {{-- Kiri: Identitas, Aksi, dan Riwayat Siklus --}}
            <div class="lg:col-span-5 space-y-6">
                <div class="rounded-[20px] border border-line bg-paper p-6 shadow-card space-y-4">
                    <h2 class="font-display text-lg font-bold text-ink border-b border-line pb-3">Data Pemohon &amp; Pengajuan</h2>

                    <dl class="space-y-3 text-sm">
                        <div>
                            <dt class="text-xs font-semibold text-ink-soft">Nama Lengkap</dt>
                            <dd class="font-semibold text-ink">{{ $namaWarga }}</dd>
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
                                <dt class="text-xs font-semibold text-ink-soft">Wilayah Domisili</dt>
                                <dd class="text-ink">{{ $u->wilayah->nama ?? '—' }}</dd>
                            </div>
                            <div>
                                <dt class="text-xs font-semibold text-ink-soft">Status Akun Saat Ini</dt>
                                <dd class="font-semibold text-ink uppercase text-xs pt-0.5">{{ str_replace('_', ' ', $u->status_ekonomi ?? 'reguler') }}</dd>
                            </div>
                        </div>
                        @if($u->nik)
                            <div>
                                <dt class="text-xs font-semibold text-ink-soft">NIK</dt>
                                <dd class="font-mono text-ink">{{ $u->nik }}</dd>
                            </div>
                        @endif
                        @if($u->alamat)
                            <div>
                                <dt class="text-xs font-semibold text-ink-soft">Alamat</dt>
                                <dd class="text-xs text-ink-soft leading-relaxed">{{ $u->alamat }}</dd>
                            </div>
                        @endif
                        <div>
                            <dt class="text-xs font-semibold text-ink-soft">Waktu Pencatatan Record</dt>
                            <dd class="text-ink">{{ $verifikasi->created_at?->translatedFormat('d M Y, H:i') ?? '—' }}</dd>
                        </div>
                    </dl>

                    @if($verifikasi->diperiksa_oleh || $verifikasi->catatan_admin)
                        <div class="border-t border-line pt-3 text-xs text-ink-soft space-y-1">
                            <p>
                                Dicatat oleh <strong>{{ $verifikasi->pemeriksa->nama ?? 'Administrator' }}</strong>
                                pada {{ $verifikasi->created_at?->translatedFormat('d M Y, H:i') ?? '—' }}.
                            </p>
                            @if($verifikasi->catatan_admin)
                                <p class="text-ink"><strong>Catatan:</strong> {{ $verifikasi->catatan_admin }}</p>
                            @endif
                        </div>
                    @endif
                </div>

                {{-- Panel Keputusan Admin --}}
                @if($bisaPutuskanPending)
                    <div class="rounded-[20px] border border-line bg-paper p-6 shadow-card space-y-3">
                        <h2 class="font-display text-base font-bold text-ink">Keputusan Verifikasi</h2>
                        <p class="text-xs text-ink-soft">
                            Periksa kesesuaian dokumen bukti ekonomi (SKTM/KIS/KKS/penghasilan) sebelum menetapkan status akun warga.
                        </p>
                        <div class="flex flex-col sm:flex-row gap-3 pt-2">
                            <button type="button"
                                    @disabled($cegahSetujui)
                                    onclick="openModalSetujui()"
                                    class="flex-1 min-h-[44px] inline-flex items-center justify-center gap-2 rounded-full bg-success px-5 py-2.5 text-xs font-bold text-white transition {{ $cegahSetujui ? 'opacity-50 cursor-not-allowed' : 'hover:opacity-90 cursor-pointer' }}">
                                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" /></svg>
                                Tetapkan Pro Bono
                            </button>
                            <button type="button"
                                    onclick="openModalTolak()"
                                    class="flex-1 min-h-[44px] inline-flex items-center justify-center gap-2 rounded-full border border-danger bg-paper px-5 py-2.5 text-xs font-bold text-danger transition hover:bg-red-50 cursor-pointer">
                                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" /></svg>
                                Tetapkan Reguler
                            </button>
                        </div>
                    </div>
                @elseif($bisaKembalikanPending)
                    <div class="rounded-[20px] border border-line bg-paper p-6 shadow-card space-y-3">
                        <h2 class="font-display text-base font-bold text-ink">Peninjauan Ulang Status</h2>
                        <p class="text-xs text-ink-soft">
                            Status akun ini aktif sebagai <strong>Pro Bono</strong>. Kembalikan ke antrean <strong>Pending</strong> dengan alasan wajib apabila diperlukan pemeriksaan ulang.
                        </p>
                        <div class="pt-1">
                            <button type="button"
                                    onclick="openModalPending()"
                                    class="w-full min-h-[44px] inline-flex items-center justify-center gap-2 rounded-full border border-warning bg-amber-50 px-5 py-2.5 text-xs font-bold text-warning transition hover:bg-amber-100 cursor-pointer">
                                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" /></svg>
                                Kembalikan ke Pending
                            </button>
                        </div>
                    </div>
                @endif

                {{-- Jejak Siklus Pengajuan Warga (Append-Only) --}}
                <div class="rounded-[20px] border border-line bg-paper p-6 shadow-card space-y-3">
                    <h2 class="font-display text-base font-bold text-ink">Jejak Record Pemohon</h2>
                    <div class="space-y-2.5">
                        @foreach($riwayatWarga as $itemRiwayat)
                            @php
                                $sedangDibuka = (int) $itemRiwayat->id === (int) $verifikasi->id;
                                $isTinjauItem = $itemRiwayat->status === 'pending' && $itemRiwayat->diperiksa_oleh !== null;
                            @endphp
                            <div class="rounded-[14px] border p-3 text-xs {{ $sedangDibuka ? 'border-accent bg-accent-soft/25' : 'border-line bg-ivory/60' }}">
                                <div class="flex items-center justify-between gap-2">
                                    <div class="flex items-center gap-2">
                                        <x-badge-status :status="$itemRiwayat->status" />
                                        @if($isTinjauItem)
                                            <span class="text-[11px] font-semibold text-warning">Peninjauan Ulang</span>
                                        @elseif($itemRiwayat->status === 'pending')
                                            <span class="text-[11px] text-ink-soft">Pengajuan Warga</span>
                                        @endif
                                    </div>
                                    <span class="text-[11px] text-ink-soft">#{{ $itemRiwayat->id }}</span>
                                </div>
                                <p class="mt-1.5 text-[11px] text-ink-soft">
                                    {{ $itemRiwayat->created_at?->translatedFormat('d M Y, H:i') }}
                                    @if($itemRiwayat->pemeriksa)
                                        &bull; {{ $itemRiwayat->pemeriksa->nama }}
                                    @endif
                                </p>
                                @if($itemRiwayat->catatan_admin)
                                    <p class="mt-1 text-ink">{{ $itemRiwayat->catatan_admin }}</p>
                                @endif
                                @if(! $sedangDibuka)
                                    <a href="{{ route('admin.verifikasi-probono.show', $itemRiwayat->id) }}"
                                       class="mt-1.5 inline-block font-semibold text-accent hover:underline">
                                        Buka Detail &rarr;
                                    </a>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>

            {{-- Kanan: Preview Dokumen Ekonomi --}}
            <div class="lg:col-span-7">
                <div class="rounded-[20px] border border-line bg-paper p-5 shadow-card">
                    <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
                        <div>
                            <h2 class="font-display text-base font-bold text-ink">Dokumen Pendukung Ekonomi</h2>
                            <p class="text-xs text-ink-soft">Diunggah / dicatat: {{ $verifikasi->created_at?->translatedFormat('d M Y, H:i') ?? '—' }}</p>
                        </div>
                        @if($berkasMeta['dapat_dibuka'])
                            <a href="{{ route('admin.verifikasi-probono.unduh', $verifikasi->id) }}"
                               class="inline-flex min-h-[44px] items-center gap-1.5 rounded-full border border-line bg-ivory px-4 py-1.5 text-xs font-semibold text-ink transition hover:border-accent hover:text-accent">
                                <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5M16.5 12 12 16.5m0 0L7.5 12m4.5 4.5V3" /></svg>
                                Unduh Dokumen
                            </a>
                        @endif
                    </div>

                    @if($adaBerkasRusak)
                        <div class="rounded-[14px] border border-danger/30 bg-red-50 p-6 text-center text-xs text-danger">
                            <svg class="mx-auto h-8 w-8 mb-1.5" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 3.75h.008v.008H12v-.008Z" /></svg>
                            <p class="font-semibold">Berkas tidak dapat dibuka</p>
                            <p class="mt-0.5">Dokumen belum tersedia atau berkas fisik hilang di penyimpanan server.</p>
                        </div>
                    @elseif($berkasMeta['is_pdf'])
                        <iframe src="{{ route('admin.verifikasi-probono.dokumen', $verifikasi->id) }}"
                                title="Preview Dokumen Ekonomi"
                                class="w-full h-80 sm:h-[32rem] rounded-[14px] border border-line bg-ivory"></iframe>
                    @elseif($berkasMeta['is_image'])
                        <div class="overflow-hidden rounded-[14px] border border-line bg-ivory p-2">
                            <img src="{{ route('admin.verifikasi-probono.dokumen', $verifikasi->id) }}"
                                 alt="Preview Dokumen Ekonomi {{ $namaWarga }}"
                                 class="mx-auto max-h-[32rem] rounded-[10px] object-contain">
                        </div>
                    @else
                        <div class="rounded-[14px] border border-line bg-ivory p-6 text-center text-xs text-ink-soft">
                            Pratinjau langsung tidak didukung untuk format berkas ini. Silakan gunakan tombol <strong>Unduh Dokumen</strong>.
                        </div>
                    @endif
                </div>
            </div>
        </div>
</div>

@if($bisaPutuskanPending)
    {{-- Modal Konfirmasi Tetapkan Pro Bono (Catatan Opsional) --}}
    <div id="modal-setujui" class="fixed inset-0 z-50 {{ $errors->any() && $aksiOld === 'setujui' ? '' : 'hidden' }} bg-black/50 flex items-center justify-center p-4">
        <div class="bg-paper rounded-[20px] border border-line p-6 max-w-md w-full shadow-2xl">
            <div class="flex items-center justify-between mb-2">
                <h3 class="font-display text-lg font-bold text-ink">Tetapkan Status Pro Bono?</h3>
                <button type="button" onclick="closeModalSetujui()" class="text-ink-soft hover:text-ink" aria-label="Tutup">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" /></svg>
                </button>
            </div>
            <p class="text-xs text-ink-soft leading-relaxed mb-4">
                Akun <strong>{{ $namaWarga }}</strong> akan berstatus <strong>Pro Bono</strong> dan dapat mengajukan konsultasi gratis kepada advokat yang memiliki kuota.
            </p>
            <form method="POST" action="{{ route('admin.verifikasi-probono.setujui', $verifikasi->id) }}" class="space-y-4">
                @csrf
                <input type="hidden" name="_aksi" value="setujui">
                <div>
                    <label for="catatan_pro_bono" class="block text-xs font-bold text-ink mb-1.5">
                        Catatan Admin (opsional)
                    </label>
                    <textarea id="catatan_pro_bono" name="catatan_admin" rows="3" maxlength="500"
                              placeholder="Tambahkan catatan persetujuan jika diperlukan (maks. 500 karakter)..."
                              class="block w-full rounded-[14px] border border-line bg-ivory px-3.5 py-2.5 text-xs text-ink placeholder-ink-soft/60 focus:border-accent focus:outline-none focus:ring-2 focus:ring-accent-soft">{{ $aksiOld === 'setujui' ? old('catatan_admin') : '' }}</textarea>
                    @if($aksiOld === 'setujui')
                        @error('catatan_admin') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
                    @endif
                </div>
                <div class="flex justify-end gap-2">
                    <button type="button" onclick="closeModalSetujui()"
                            class="rounded-full border border-line bg-paper px-4 py-2 text-xs font-semibold text-ink-soft hover:bg-ivory cursor-pointer">
                        Batal
                    </button>
                    <button type="submit"
                            class="rounded-full bg-success px-5 py-2 text-xs font-bold text-white hover:opacity-90 cursor-pointer">
                        Ya, Tetapkan Pro Bono
                    </button>
                </div>
            </form>
        </div>
    </div>

    {{-- Modal Konfirmasi Tetapkan Reguler (Catatan Wajib) --}}
    <div id="modal-tolak" class="fixed inset-0 z-50 {{ $errors->any() && $aksiOld === 'tolak' ? '' : 'hidden' }} bg-black/50 flex items-center justify-center p-4">
        <div class="bg-paper rounded-[20px] border border-line p-6 max-w-md w-full shadow-2xl">
            <div class="flex items-center justify-between mb-2">
                <h3 class="font-display text-lg font-bold text-danger">Tetapkan Status Reguler</h3>
                <button type="button" onclick="closeModalTolak()" class="text-ink-soft hover:text-ink" aria-label="Tutup">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" /></svg>
                </button>
            </div>
            <p class="text-xs text-ink-soft leading-relaxed mb-4">
                Status akun akan ditetapkan sebagai <strong>Reguler</strong>. Warga tetap dapat mengajukan ulang dengan mengunggah dokumen baru.
            </p>
            <form method="POST" action="{{ route('admin.verifikasi-probono.tolak', $verifikasi->id) }}" class="space-y-4">
                @csrf
                <input type="hidden" name="_aksi" value="tolak">
                <div>
                    <label for="catatan_reguler" class="block text-xs font-bold text-ink mb-1.5">
                        Catatan Alasan Penetapan Reguler <span class="text-danger">*</span>
                    </label>
                    <textarea id="catatan_reguler" name="catatan_admin" rows="4" required maxlength="500"
                              placeholder="Jelaskan alasan dokumen belum memenuhi kriteria Pro Bono (maks. 500 karakter)..."
                              class="block w-full rounded-[14px] border border-line bg-ivory px-3.5 py-2.5 text-xs text-ink placeholder-ink-soft/60 focus:border-danger focus:outline-none focus:ring-2 focus:ring-danger/20">{{ $aksiOld === 'tolak' ? old('catatan_admin') : '' }}</textarea>
                    @if($aksiOld === 'tolak')
                        @error('catatan_admin') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
                    @endif
                </div>
                <div class="flex items-center justify-end gap-2">
                    <button type="button" onclick="closeModalTolak()"
                            class="rounded-full border border-line bg-paper px-4 py-2 text-xs font-semibold text-ink-soft hover:bg-ivory cursor-pointer">
                        Batal
                    </button>
                    <button type="submit"
                            class="rounded-full border border-danger bg-danger px-4 py-2 text-xs font-bold text-white hover:opacity-90 cursor-pointer">
                        Simpan Status Reguler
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

@if($bisaKembalikanPending)
    {{-- Modal Kembalikan Pro Bono ke Pending (Catatan Wajib) --}}
    <div id="modal-pending" class="fixed inset-0 z-50 {{ $errors->any() && $aksiOld === 'pending' ? '' : 'hidden' }} bg-black/50 flex items-center justify-center p-4">
        <div class="bg-paper rounded-[20px] border border-line p-6 max-w-md w-full shadow-2xl">
            <div class="flex items-center justify-between mb-2">
                <h3 class="font-display text-lg font-bold text-warning">Kembalikan ke Pending</h3>
                <button type="button" onclick="closeModalPending()" class="text-ink-soft hover:text-ink" aria-label="Tutup">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" /></svg>
                </button>
            </div>
            <p class="text-xs text-ink-soft leading-relaxed mb-4">
                Record persetujuan lama tetap tersimpan sebagai riwayat, dan pengajuan peninjauan ulang baru berstatus <strong>Pending</strong> akan dibuat untuk <strong>{{ $namaWarga }}</strong>.
            </p>
            <form method="POST" action="{{ route('admin.verifikasi-probono.pending', $verifikasi->id) }}" class="space-y-4">
                @csrf
                <input type="hidden" name="_aksi" value="pending">
                <div>
                    <label for="catatan_pending" class="block text-xs font-bold text-ink mb-1.5">
                        Alasan Peninjauan Ulang <span class="text-danger">*</span>
                    </label>
                    <textarea id="catatan_pending" name="catatan_admin" rows="4" required maxlength="500"
                              placeholder="Jelaskan alasan pengembalian status untuk ditinjau ulang (maks. 500 karakter)..."
                              class="block w-full rounded-[14px] border border-line bg-ivory px-3.5 py-2.5 text-xs text-ink placeholder-ink-soft/60 focus:border-warning focus:outline-none focus:ring-2 focus:ring-warning/20">{{ $aksiOld === 'pending' ? old('catatan_admin') : '' }}</textarea>
                    @if($aksiOld === 'pending')
                        @error('catatan_admin') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
                    @endif
                </div>
                <div class="flex items-center justify-end gap-2">
                    <button type="button" onclick="closeModalPending()"
                            class="rounded-full border border-line bg-paper px-4 py-2 text-xs font-semibold text-ink-soft hover:bg-ivory cursor-pointer">
                        Batal
                    </button>
                    <button type="submit"
                            class="rounded-full bg-warning px-4 py-2 text-xs font-bold text-white hover:opacity-90 cursor-pointer">
                        Kembalikan ke Pending
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function openModalPending() {
            document.getElementById('modal-pending').classList.remove('hidden');
        }
        function closeModalPending() {
            document.getElementById('modal-pending').classList.add('hidden');
        }
    </script>
@endif
@endsection
