@php
    $hasLaporanError = $errors->has('alasan') || $errors->has('target_tipe') || $errors->has('target_id');
    $oldTipe = old('target_tipe', '');
    $oldId = old('target_id', '');
    $oldLabel = old('target_label', 'Target');
    $oldAlasan = old('alasan', '');
@endphp

<div
    id="modal-laporan"
    role="dialog"
    aria-modal="true"
    aria-labelledby="modal-laporan-judul"
    class="fixed inset-0 z-50 {{ $hasLaporanError ? 'flex' : 'hidden' }} items-center justify-center bg-black/50 p-4"
>
    <div
        id="modal-laporan-panel"
        class="w-full max-w-md rounded-[20px] border border-line bg-paper p-6 shadow-2xl"
    >
        <div class="flex items-start justify-between gap-3 mb-3">
            <div>
                <h2 id="modal-laporan-judul" class="font-display text-lg font-bold text-ink">
                    Laporkan <span id="modal-laporan-label">{{ $oldLabel }}</span>
                </h2>
                <p class="mt-1 text-xs text-ink-soft leading-relaxed">
                    Laporan Anda akan ditinjau secara manual oleh tim administrator. Pengiriman laporan palsu atau penyalahgunaan fitur dapat ditindak.
                </p>
            </div>
            <button
                type="button"
                id="modal-laporan-tutup"
                aria-label="Tutup dialog laporan"
                class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full text-ink-soft transition hover:bg-ivory hover:text-ink cursor-pointer"
            >
                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                </svg>
            </button>
        </div>

        @if ($hasLaporanError)
            <div class="mb-4 rounded-[12px] border border-danger/30 bg-red-50 px-3.5 py-2.5 text-xs text-danger" role="alert" aria-live="polite">
                <ul class="list-disc list-inside space-y-0.5">
                    @foreach (['target_tipe', 'target_id', 'alasan'] as $field)
                        @error($field)
                            <li>{{ $message }}</li>
                        @enderror
                    @endforeach
                </ul>
            </div>
        @endif

        <form id="form-laporan-warga" method="POST" action="{{ route('laporan.store') }}" class="space-y-4">
            @csrf
            <input type="hidden" name="target_tipe" id="laporan-target-tipe" value="{{ $oldTipe }}">
            <input type="hidden" name="target_id" id="laporan-target-id" value="{{ $oldId }}">
            <input type="hidden" name="target_label" id="laporan-target-label-input" value="{{ $oldLabel }}">

            <div>
                <label for="laporan-alasan" class="block text-xs font-bold text-ink mb-1.5">
                    Alasan Pelaporan <span class="text-danger">*</span>
                </label>
                <textarea
                    id="laporan-alasan"
                    name="alasan"
                    rows="4"
                    required
                    minlength="20"
                    maxlength="1000"
                    placeholder="Jelaskan pelanggaran atau kendala yang Anda temukan secara spesifik (minimal 20 karakter)..."
                    class="block w-full rounded-[14px] border border-line bg-ivory px-3.5 py-2.5 text-sm text-ink placeholder:text-ink-soft/60 focus:border-accent focus:outline-none focus:ring-2 focus:ring-accent-soft"
                >{{ $oldAlasan }}</textarea>
                <div class="mt-1.5 flex items-center justify-between text-[11px] text-ink-soft">
                    <span>Minimal 20 karakter</span>
                    <span id="laporan-char-count">0 / 1000 karakter</span>
                </div>
            </div>

            <div class="flex flex-col-reverse sm:flex-row sm:justify-end gap-2 pt-2">
                <button
                    type="button"
                    id="modal-laporan-batal"
                    class="inline-flex min-h-[44px] items-center justify-center rounded-full border border-line bg-paper px-5 py-2 text-xs font-semibold text-ink transition hover:bg-ivory cursor-pointer"
                >
                    Batal
                </button>
                <button
                    type="submit"
                    id="modal-laporan-submit"
                    class="inline-flex min-h-[44px] items-center justify-center gap-2 rounded-full bg-danger px-5 py-2 text-xs font-bold text-white transition hover:opacity-90 disabled:opacity-60 disabled:cursor-not-allowed cursor-pointer"
                >
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 3v1.5M3 21v-6m0 0 2.77-.693a9 9 0 0 1 6.208.682l.108.054a9 9 0 0 0 6.086.71l3.114-.732a48.524 48.524 0 0 1-.005-10.499l-3.11.732a9 9 0 0 1-6.085-.711l-.108-.054a9 9 0 0 0-6.208-.682L3 4.5M3 15V4.5" />
                    </svg>
                    <span id="modal-laporan-submit-text">Kirim Laporan</span>
                </button>
            </div>
        </form>
    </div>
</div>

<script>
(function () {
    const modal = document.getElementById('modal-laporan');
    if (!modal) return;

    const panel = document.getElementById('modal-laporan-panel');
    const form = document.getElementById('form-laporan-warga');
    const tipeInput = document.getElementById('laporan-target-tipe');
    const idInput = document.getElementById('laporan-target-id');
    const labelHiddenInput = document.getElementById('laporan-target-label-input');
    const labelSpan = document.getElementById('modal-laporan-label');
    const textarea = document.getElementById('laporan-alasan');
    const charCount = document.getElementById('laporan-char-count');
    const submitBtn = document.getElementById('modal-laporan-submit');
    const submitText = document.getElementById('modal-laporan-submit-text');
    const closeBtn = document.getElementById('modal-laporan-tutup');
    const cancelBtn = document.getElementById('modal-laporan-batal');

    let lastTrigger = null;

    function updateCounter() {
        const len = textarea.value.length;
        charCount.textContent = len + ' / 1000 karakter';
    }

    function openModal(trigger) {
        lastTrigger = trigger;
        const tipe = trigger.getAttribute('data-lapor-tipe') || '';
        const id = trigger.getAttribute('data-lapor-id') || '';
        const label = trigger.getAttribute('data-lapor-label') || 'Target';

        tipeInput.value = tipe;
        idInput.value = id;
        labelHiddenInput.value = label;
        labelSpan.textContent = label;

        modal.classList.remove('hidden');
        modal.classList.add('flex');
        updateCounter();
        setTimeout(() => textarea.focus(), 20);
    }

    function closeModal() {
        modal.classList.add('hidden');
        modal.classList.remove('flex');
        if (lastTrigger && typeof lastTrigger.focus === 'function') {
            lastTrigger.focus();
        }
    }

    document.querySelectorAll('[data-lapor-trigger]').forEach((btn) => {
        btn.addEventListener('click', () => openModal(btn));
    });

    closeBtn.addEventListener('click', closeModal);
    cancelBtn.addEventListener('click', closeModal);

    modal.addEventListener('click', (e) => {
        if (!panel.contains(e.target)) {
            closeModal();
        }
    });

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && !modal.classList.contains('hidden')) {
            closeModal();
        }
    });

    textarea.addEventListener('input', updateCounter);

    form.addEventListener('submit', () => {
        submitBtn.disabled = true;
        submitText.textContent = 'Mengirim...';
    });

    updateCounter();
    if (!modal.classList.contains('hidden')) {
        setTimeout(() => textarea.focus(), 20);
    }
})();
</script>
