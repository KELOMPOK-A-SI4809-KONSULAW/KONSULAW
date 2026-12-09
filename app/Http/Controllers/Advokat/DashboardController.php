<?php

namespace App\Http\Controllers\Advokat;

use App\Http\Controllers\Controller;
use App\Models\Konsultasi;
use App\Models\ProfilAdvokat;
use App\Models\User;
use App\Services\NotifikasiService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(private readonly NotifikasiService $notifikasiService) {}
    /**
     * Menampilkan dasbor advokat, antrean permintaan masuk, dan pengaturan ketersediaan (B2.3, B2.4).
     */
    public function index(Request $request): View
    {
        $user = $request->user();

        $profil = $user->profilAdvokat ?? ProfilAdvokat::firstOrCreate(
            ['user_id' => $user->id],
            [
                'status_verifikasi' => ProfilAdvokat::STATUS_BELUM_DIAJUKAN,
                'tersedia'          => true,
                'ketersediaan'      => true,
                'kuota_probono'     => 5,
                'kuota_terpakai'    => 0,
                'tarif_konsultasi'  => 0,
            ]
        );

        $totalKonsultasi   = 0;
        $konsultasiAktif   = 0;
        $konsultasiProBono = 0;
        $konsultasiSelesai = 0;

        $antreanMasuk            = collect();
        $konsultasiBerlangsung   = collect();
        $riwayatKonsultasi       = collect();
        $wargaSedangDitangani = 0;

        if (Schema::hasTable('konsultasi')) {
            // Query advokat tidak pernah menghitung atau menampilkan status menunggu_pembayaran
            $totalKonsultasi   = Konsultasi::where('advokat_id', $user->id)
                ->where('status', '!=', Konsultasi::STATUS_MENUNGGU_PEMBAYARAN)
                ->count();
            $konsultasiAktif   = Konsultasi::where('advokat_id', $user->id)
                ->whereIn('status', [Konsultasi::STATUS_DIAJUKAN, Konsultasi::STATUS_BERLANGSUNG])
                ->count();
            $konsultasiProBono = Konsultasi::where('advokat_id', $user->id)
                ->where('jenis_layanan', 'pro_bono')
                ->where('status', '!=', Konsultasi::STATUS_MENUNGGU_PEMBAYARAN)
                ->count();
            $konsultasiSelesai = Konsultasi::where('advokat_id', $user->id)->where('status', Konsultasi::STATUS_SELESAI)->count();

            // Antrean Permintaan Konsultasi Masuk (Hanya status 'diajukan')
            $antreanMasuk = Konsultasi::with(['masyarakat.wilayah', 'bidangHukum'])
                ->where('advokat_id', $user->id)
                ->where('status', Konsultasi::STATUS_DIAJUKAN)
                ->latest('created_at')
                ->get();

            // Sesi Konsultasi Berlangsung (Chat Aktif)
            $konsultasiBerlangsung = Konsultasi::with(['masyarakat', 'bidangHukum', 'pesan'])
                ->where('advokat_id', $user->id)
                ->where('status', Konsultasi::STATUS_BERLANGSUNG)
                ->latest('updated_at')
                ->get();
            $wargaSedangDitangani = Konsultasi::where('advokat_id', $user->id)
                ->where('status', Konsultasi::STATUS_BERLANGSUNG)
                ->distinct('masyarakat_id')
                ->count('masyarakat_id');

            // Riwayat Selesai & Ditolak
            $riwayatKonsultasi = Konsultasi::with(['masyarakat', 'bidangHukum', 'ulasan'])
                ->where('advokat_id', $user->id)
                ->whereIn('status', [Konsultasi::STATUS_SELESAI, Konsultasi::STATUS_DITOLAK])
                ->latest('updated_at')
                ->take(15)
                ->get();
        }

        return view('advokat.dashboard', compact(
            'user',
            'profil',
            'totalKonsultasi',
            'konsultasiAktif',
            'konsultasiProBono',
            'konsultasiSelesai',
            'antreanMasuk',
            'konsultasiBerlangsung',
            'wargaSedangDitangani',
            'riwayatKonsultasi'
        ));
    }

    /**
     * Halaman menu Konsultasi Advokat (S17 & baselineui.md):
     * tab=masuk (hanya diajukan, tanpa menunggu_pembayaran) | berlangsung | selesai | ditolak.
     */
    public function konsultasi(Request $request): View
    {
        $user = $request->user();
        $tab = $request->query('tab', 'masuk');
        if (! in_array($tab, ['masuk', 'berlangsung', 'selesai', 'ditolak'], true)) {
            $tab = 'masuk';
        }

        $statusMap = [
            'masuk'       => Konsultasi::STATUS_DIAJUKAN,
            'berlangsung' => Konsultasi::STATUS_BERLANGSUNG,
            'selesai'     => Konsultasi::STATUS_SELESAI,
            'ditolak'     => Konsultasi::STATUS_DITOLAK,
        ];

        $counts = [
            'masuk'       => Konsultasi::where('advokat_id', $user->id)->where('status', Konsultasi::STATUS_DIAJUKAN)->count(),
            'berlangsung' => Konsultasi::where('advokat_id', $user->id)->where('status', Konsultasi::STATUS_BERLANGSUNG)->count(),
            'selesai'     => Konsultasi::where('advokat_id', $user->id)->where('status', Konsultasi::STATUS_SELESAI)->count(),
            'ditolak'     => Konsultasi::where('advokat_id', $user->id)->where('status', Konsultasi::STATUS_DITOLAK)->count(),
        ];

        $daftarKonsultasi = Konsultasi::with(['masyarakat.wilayah', 'bidangHukum'])
            ->where('advokat_id', $user->id)
            ->where('status', $statusMap[$tab])
            ->latest('updated_at')
            ->paginate(12)
            ->withQueryString();

        return view('advokat.konsultasi.index', compact('user', 'tab', 'counts', 'daftarKonsultasi'));
    }

    /**
     * Detail permintaan konsultasi di area advokat (menolak menunggu_pembayaran sebelum lunas).
     */
    public function showKonsultasi(Request $request, int $id): View
    {
        $konsultasi = Konsultasi::with(['masyarakat.wilayah', 'advokat.profilAdvokat', 'bidangHukum', 'pembayaran', 'ulasan'])
            ->findOrFail($id);

        Gate::authorize('view', $konsultasi);

        if ($konsultasi->status === Konsultasi::STATUS_MENUNGGU_PEMBAYARAN) {
            abort(404);
        }

        return view('konsultasi.show', [
            'konsultasi' => $konsultasi,
            'user'       => $request->user(),
        ]);
    }

    /**
     * Menerima Permintaan Konsultasi dari Masyarakat (B2.3, B2.4).
     */
    public function terima(Request $request, int $id): RedirectResponse
    {
        $konsultasi = Konsultasi::with('masyarakat')->findOrFail($id);

        Gate::authorize('terima', $konsultasi);

        if ($konsultasi->status !== 'diajukan') {
            return back()->with('error', 'Permintaan ini telah diproses sebelumnya.');
        }

        if ($konsultasi->jenis_layanan === 'reguler' && ! $konsultasi->pembayarans()->where('status', 'lunas')->exists()) {
            return back()->with('error', 'Pembayaran reguler belum terkonfirmasi.');
        }

        try {
            DB::transaction(function () use ($konsultasi) {
                $locked = Konsultasi::whereKey($konsultasi->id)->lockForUpdate()->firstOrFail();
                if ($locked->status !== 'diajukan') {
                    throw new \DomainException('Permintaan ini telah diproses sebelumnya.');
                }

                if ($locked->jenis_layanan === 'pro_bono') {
                    $warga = User::whereKey($locked->masyarakat_id)->lockForUpdate()->firstOrFail();
                    if ($warga->statusEkonomiEfektif() !== 'pro_bono') {
                        throw new \DomainException('Status Pro Bono masyarakat sudah tidak berlaku.');
                    }
                    $profil = ProfilAdvokat::where('user_id', $locked->advokat_id)->lockForUpdate()->firstOrFail();
                    if ($profil->sisaKuotaProBono() < 1) {
                        throw new \DomainException('Sisa kuota Pro Bono Anda telah habis.');
                    }
                    $profil->increment('kuota_terpakai');
                }

                $locked->update(['status' => 'berlangsung', 'diterima_at' => now()]);
            });
        } catch (\DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        $this->notifikasiService->kirim($konsultasi->masyarakat, 'konsultasi_diterima', 'Permintaan Diterima', 'Advokat menerima permintaan konsultasi Anda. Ruang chat kini tersedia.', route('konsultasi.chat', $konsultasi->id));

        return redirect()->route('konsultasi.chat', $konsultasi->id)
            ->with('success', 'Permintaan diterima. Ruang chat konsultasi telah dibuka.');
    }

    /**
     * Menolak Permintaan Konsultasi (B2.3, B2.4, Proposal Use Case B).
     */
    public function tolak(Request $request, int $id): RedirectResponse
    {
        $konsultasi = Konsultasi::findOrFail($id);

        Gate::authorize('tolak', $konsultasi);

        if ($konsultasi->status !== 'diajukan') {
            return back()->with('error', 'Hanya permintaan yang menunggu tanggapan yang dapat ditolak.');
        }

        $validated = $request->validate([
            'alasan_penolakan' => ['nullable', 'string', 'max:200'],
        ], [
        ]);

        $konsultasi->update([
            'status'           => 'ditolak',
            'alasan_penolakan' => $validated['alasan_penolakan'] ?? null,
        ]);

        $isiNotifikasi = 'Advokat belum dapat menerima permintaan ini.';
        if (! empty($validated['alasan_penolakan'])) $isiNotifikasi .= ' Catatan: ' . $validated['alasan_penolakan'];
        $this->notifikasiService->kirim($konsultasi->masyarakat, 'konsultasi_ditolak', 'Permintaan Belum Dapat Diterima', $isiNotifikasi, route('home'));

        // Untuk pro bono, kuota TIDAK berkurang jika ditolak (B2.3)
        return redirect()->route('advokat.dashboard')
            ->with('success', 'Permintaan konsultasi telah ditolak.');
    }

    /**
     * Memperbarui ketersediaan layanan dan kuota maksimal pro bono bulanan.
     */
    public function updateLayanan(Request $request): RedirectResponse
    {
        $user = $request->user();

        $request->merge([
            'ketersediaan' => $request->boolean('ketersediaan'),
        ]);

        $validated = $request->validate([
            'ketersediaan'  => ['required', 'boolean'],
            'kuota_probono' => ['nullable', 'integer', 'min:0', 'max:100'],
        ], [
            'ketersediaan.required'  => 'Status ketersediaan layanan wajib dipilih.',
            'kuota_probono.integer'  => 'Kuota pro bono harus berupa angka bulat.',
            'kuota_probono.min'      => 'Kuota pro bono minimal adalah 0.',
            'kuota_probono.max'      => 'Kuota pro bono maksimal adalah 100 per bulan.',
        ]);

        $profil = $user->profilAdvokat;
        if (isset($validated['kuota_probono']) && $validated['kuota_probono'] < (int) ($profil?->kuota_terpakai ?? 0)) {
            return back()->withInput()->withErrors([
                'kuota_probono' => 'Total kuota tidak boleh lebih kecil daripada kuota yang sudah terpakai bulan ini.',
            ]);
        }

        $updates = [
            'tersedia'     => (bool) $validated['ketersediaan'],
            'ketersediaan' => (bool) $validated['ketersediaan'],
        ];
        if (isset($validated['kuota_probono'])) $updates['kuota_probono'] = $validated['kuota_probono'];
        $user->profilAdvokat()->updateOrCreate(['user_id' => $user->id], $updates);

        return redirect()->route('advokat.dashboard')
            ->with('success', 'Pengaturan ketersediaan layanan dan total kuota pro bono berhasil diperbarui.');
    }
}
