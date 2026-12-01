{{-- Modal Detail Kualifikasi Advokat (Reusable untuk Beranda & Direktori) --}}
<div
    id="modal-detail-advokat"
    role="dialog"
    aria-modal="true"
    aria-labelledby="modal-adv-nama"
    class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/50 backdrop-blur-xs hidden"
>
    <div class="rounded-[20px] border border-line bg-paper max-w-lg w-full p-6 sm:p-8 shadow-2xl space-y-5">
        <div class="flex items-start justify-between gap-3 border-b border-line pb-4">
            <div class="flex items-center gap-3">
                <div id="modal-adv-avatar" class="flex h-12 w-12 shrink-0 items-center justify-center rounded-[16px] bg-accent-soft text-accent font-display font-bold text-lg">
                    AD
                </div>
                <div>
                    <h3 id="modal-adv-nama" class="font-display text-lg font-bold text-ink">
                        Nama Advokat
                    </h3>
                    <p id="modal-adv-wilayah" class="text-xs text-ink-soft">
                        Wilayah Praktik
                    </p>
                </div>
            </div>
            <button
                type="button"
                onclick="tutupDetailAdvokat()"
                aria-label="Tutup detail advokat"
                class="text-ink-soft hover:text-ink text-xl font-bold p-1 cursor-pointer"
            >
                &times;
            </button>
        </div>

        <div id="modal-adv-bidang" class="flex flex-wrap gap-1.5"></div>

        <div class="space-y-3.5 text-xs">
            <div class="grid grid-cols-2 gap-3 rounded-[16px] bg-ivory p-3.5 border border-line">
                <div>
                    <span class="block text-[10px] uppercase font-bold text-ink-soft tracking-wider">Pengalaman Praktik</span>
                    <span id="modal-adv-pengalaman" class="font-bold text-ink text-sm">Berpengalaman</span>
                </div>
                <div>
                    <span class="block text-[10px] uppercase font-bold text-ink-soft tracking-wider">Organisasi / Kantor</span>
                    <span id="modal-adv-organisasi" class="font-bold text-ink text-sm">PERADI</span>
                </div>
                <div>
                    <span class="block text-[10px] uppercase font-bold text-ink-soft tracking-wider">Tarif Reguler</span>
                    <span id="modal-adv-tarif" class="font-bold text-ink text-sm">Rp 150.000 / sesi</span>
                </div>
                <div>
                    <span class="block text-[10px] uppercase font-bold text-ink-soft tracking-wider">Kuota Pro Bono</span>
                    <span id="modal-adv-probono" class="font-bold text-accent-dark text-sm">Sisa 5 Kasus</span>
                </div>
            </div>

            <div>
                <span class="block text-[11px] font-bold text-ink-soft uppercase tracking-wider mb-1">Biografi Profesional</span>
                <p id="modal-adv-bio" class="text-xs text-ink leading-relaxed rounded-[14px] bg-ivory/50 p-3.5 border border-line">
                    Praktisi hukum berpengalaman yang siap memberikan telaah dan pendampingan hukum pra-litigasi.
                </p>
            </div>
        </div>

        <div class="pt-3 border-t border-line flex items-center justify-between gap-3">
            <button
                type="button"
                onclick="tutupDetailAdvokat()"
                class="rounded-full border border-line bg-paper px-4 py-2 text-xs font-semibold text-ink-soft hover:text-ink transition cursor-pointer"
            >
                Tutup
            </button>
            <a
                id="modal-adv-btn-konsultasi"
                href="#"
                class="rounded-full bg-accent hover:bg-accent-dark px-6 py-2.5 text-xs font-bold text-white shadow-btn transition hover:-translate-y-0.5 active:scale-95"
            >
                Ajukan Konsultasi &rarr;
            </a>
        </div>
    </div>
</div>

<script>
    function bukaDetailAdvokat(data) {
        document.getElementById('modal-adv-avatar').textContent = data.inisial || 'AD';
        document.getElementById('modal-adv-nama').textContent = data.nama || 'Advokat Konsulaw';
        document.getElementById('modal-adv-wilayah').textContent = data.wilayah || 'Nasional';
        document.getElementById('modal-adv-pengalaman').textContent = data.pengalaman || 'Berpengalaman';
        document.getElementById('modal-adv-organisasi').textContent = data.organisasi || 'PERADI';
        document.getElementById('modal-adv-tarif').textContent = data.tarif || '-';
        document.getElementById('modal-adv-probono').textContent = Number(data.probono) > 0
            ? 'Sisa ' + data.probono + ' Kasus'
            : 'Penuh Bulan Ini';
        document.getElementById('modal-adv-bio').textContent = data.bio || '-';

        const bidangContainer = document.getElementById('modal-adv-bidang');
        bidangContainer.innerHTML = '';
        if (Array.isArray(data.bidang)) {
            data.bidang.forEach(function (namaBidang) {
                const chip = document.createElement('span');
                chip.className = 'rounded-full bg-ivory border border-line px-2.5 py-0.5 text-[11px] text-ink-soft font-medium';
                chip.textContent = namaBidang;
                bidangContainer.appendChild(chip);
            });
        }

        const btnKonsultasi = document.getElementById('modal-adv-btn-konsultasi');
        if (data.ketersediaan === false) {
            btnKonsultasi.classList.add('hidden');
        } else {
            btnKonsultasi.classList.remove('hidden');
            btnKonsultasi.href = data.konsultasiUrl || '#';
        }

        document.getElementById('modal-detail-advokat').classList.remove('hidden');
    }

    function tutupDetailAdvokat() {
        document.getElementById('modal-detail-advokat').classList.add('hidden');
    }
</script>
