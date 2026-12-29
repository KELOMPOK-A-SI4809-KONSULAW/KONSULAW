<?php

namespace App\Http\Controllers;

use App\Models\BidangHukum;
use App\Models\Konsultasi;
use App\Models\Laporan;
use App\Models\Ulasan;
use App\Models\User;
use App\Models\Wilayah;
use App\Services\ChatKonsultasiService;
use App\Services\NotifikasiService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class KonsultasiController extends Controller
{
    public function __construct(
        private readonly NotifikasiService $notifikasiService,
        private readonly ChatKonsultasiService $chatService,
    ) {}
    /**
     * Menampilkan formulir pengajuan konsultasi (B2.1, B4A.3, B4A.4).
     * Mendukung 2 pintu masuk:
     * 1. Dari Tombol Utama Beranda/Dasbor (belum ada advokat) -> Langkah 1: Pilih Advokat
     * 2. Dari Kartu Advokat (?advokat={id}) -> Advokat sudah terpilih, langsung ke Langkah 2: Jenis Layanan
     */
    public function create(Request $request): View|RedirectResponse
    {
        if (! auth()->check()) {
            return redirect()->guest(route('login'))
                ->with('error', 'Silakan masuk ke akun Anda terlebih dahulu untuk mengajukan konsultasi hukum.');
        }

        $user = $request->user();

        // Hanya masyarakat yang dapat mengajukan konsultasi
        if ($user->role !== 'masyarakat') {
            return redirect()->route('home')
                ->with('error', 'Hanya akun Masyarakat yang dapat mengajukan permintaan konsultasi hukum.');
        }

        $advokatTerpilih = null;
        $advokatId = $request->query('advokat');

        if ($advokatId) {
            $advUser = User::with(['profilAdvokat.bidangHukum', 'profilAdvokat.wilayahPraktik', 'wilayah'])
                ->where('role', 'advokat')
                ->where('id', $advokatId)
                ->first();

            // Validasi kredensial advokat terpilih
            if ($advUser && $advUser->profilAdvokat &&
                $advUser->profilAdvokat->isTerverifikasi() &&
                $advUser->status_akun === 'aktif' &&
                $advUser->profilAdvokat->tersedia) {

                // Cegah pengajuan duplikasi bila sudah ada konsultasi aktif
                $duplikat = Konsultasi::where('masyarakat_id', $user->id)
                    ->where('advokat_id', $advUser->id)
                    ->whereIn('status', ['menunggu_pembayaran', 'diajukan', 'berlangsung'])
                    ->first();

                if ($duplikat) {
                    return redirect()->route('konsultasi.show', $duplikat->id)
                        ->with('error', 'Anda sudah memiliki sesi konsultasi aktif dengan Advokat ' . ($advUser->nama ?? $advUser->name) . '. Silakan lanjutkan konsultasi yang sedang berjalan.');
                }

                $advokatTerpilih = $advUser;
            } else {
                return redirect()->route('konsultasi.create')
                    ->with('error', 'Advokat yang Anda pilih sedang tidak aktif atau tidak ditemukan. Silakan pilih advokat lain.');
            }
        }

        // Daftar advokat terverifikasi yang siap konsultasi (untuk Langkah 1)
        $daftarAdvokat = User::where('role', 'advokat')
            ->where('status_akun', 'aktif')
            ->whereHas('profilAdvokat', function ($q) {
                $q->terverifikasi()
                  ->where('tersedia', true);
            })
            ->with(['profilAdvokat.bidangHukum', 'profilAdvokat.wilayahPraktik', 'profilAdvokat.ulasan', 'wilayah'])
            ->get();

        $daftarBidang  = BidangHukum::orderBy('nama')->get();
        $daftarWilayah = Wilayah::whereIn('tingkat', ['kabupaten_kota', 'provinsi'])->orderBy('nama')->get();

        // Cek status ekonomi efektif pengguna
        $statusEkonomi = $user->statusEkonomiEfektif();

        // Ambil draf pengisian dari session jika ada (B2.2)
        $drafKasus = session('draf_konsultasi', []);

        return view('konsultasi.ajukan', compact(
            'user',
            'advokatTerpilih',
            'daftarAdvokat',
            'daftarBidang',
            'daftarWilayah',
            'statusEkonomi',
            'drafKasus'
        ));
    }

    /**
     * Menyimpan permohonan konsultasi baru (B2.1, B2.6, B4A.4).
     */
    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();

        if ($user->role !== 'masyarakat') {
            abort(403, 'Akses tidak diizinkan.');
        }

        $validated = $request->validate([
            'advokat_id'        => ['required', 'exists:users,id'],
            'bidang_id'         => ['required', 'exists:bidang_hukum,id'],
            'jenis_layanan'     => ['required', 'in:reguler,pro_bono'],
            'judul'             => ['required', 'string', 'max:255'],
            'kronologi'         => ['required', 'string', 'min:30', 'max:2000'],
            'pertanyaan_hukum'  => ['nullable', 'string', 'max:2000'],
            'lampiran.*'        => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ], [
            'advokat_id.required'    => 'Silakan pilih advokat yang dituju.',
            'bidang_id.required'     => 'Kategori bidang hukum wajib dipilih.',
            'jenis_layanan.required' => 'Pilih jenis layanan (Reguler atau Pro Bono).',
            'judul.required'         => 'Judul masalah hukum wajib diisi.',
            'kronologi.required'     => 'Kronologi kejadian perkara wajib diisi untuk bahan telaah advokat.',
            'kronologi.min'          => 'Kronologi kejadian minimal terdiri dari 30 karakter agar jelas dipahami.',
            'kronologi.max'          => 'Kronologi kejadian maksimal 2000 karakter.',
            'lampiran.*.mimes'       => 'Berkas lampiran harus berformat PDF, JPG, JPEG, atau PNG.',
            'lampiran.*.max'         => 'Ukuran masing-masing berkas lampiran maksimal 5 MB.',
        ]);

        $advokat = User::with('profilAdvokat.bidangHukum')->where('role', 'advokat')->findOrFail($validated['advokat_id']);
        $profilAdvokat = $advokat->profilAdvokat;

        if (! $profilAdvokat || ! $profilAdvokat->isTerverifikasi() || $advokat->status_akun !== 'aktif' || ! $profilAdvokat->tersedia) {
            return back()->withInput()->with('error', 'Advokat ini saat ini sedang tidak menerima konsultasi baru.');
        }

        if (! $profilAdvokat->bidangHukum->contains('id', (int) $validated['bidang_id'])) {
            return back()->withInput()->withErrors([
                'bidang_id' => 'Bidang hukum yang dipilih tidak termasuk keahlian advokat ini.',
            ]);
        }

        // Cek batasan 3 konsultasi menunggu pembayaran per pengguna
        if ($validated['jenis_layanan'] === 'reguler') {
            $totalMenungguBayar = Konsultasi::where('masyarakat_id', $user->id)
                ->where('status', Konsultasi::STATUS_MENUNGGU_PEMBAYARAN)
                ->count();
            if ($totalMenungguBayar >= 3) {
                return back()->withInput()->with('error', 'Anda telah mencapai batas maksimal 3 konsultasi yang menunggu pembayaran. Silakan selesaikan atau batalkan pengajuan sebelumnya terlebih dahulu.');
            }
        }

        // Cek cabang Pro Bono (S08 langkah 1 & 2)
        if ($validated['jenis_layanan'] === 'pro_bono') {
            // Simpan draf ke session agar tidak hilang
            session()->put('draf_konsultasi', [
                'advokat_id'       => $validated['advokat_id'],
                'bidang_id'        => $validated['bidang_id'],
                'judul'            => $validated['judul'],
                'kronologi'        => $validated['kronologi'],
                'pertanyaan_hukum' => $validated['pertanyaan_hukum'] ?? null,
            ]);

            // Verifikasi status ekonomi efektif
            if ($user->statusEkonomiEfektif() !== 'pro_bono') {
                return redirect()->route('masyarakat.profil.edit', ['tab' => 'status-layanan'])
                    ->with('error', 'Untuk menggunakan jalur Pro Bono gratis, akun Anda harus terverifikasi status Pro Bono terlebih dahulu. Draf konsultasi Anda telah disimpan.');
            }

            // Cek kuota pro bono advokat
            if ($profilAdvokat->sisaKuotaProBono() <= 0) {
                return back()->withInput()->with('error', 'Kuota pro bono advokat ini habis bulan ini. Pilih advokat lain atau layanan reguler.');
            }
        }

        // Cegah pengajuan ganda ke advokat yang sama jika masih ada konsultasi aktif
        $duplikat = Konsultasi::where('masyarakat_id', $user->id)
            ->where('advokat_id', $advokat->id)
            ->whereIn('status', [
                Konsultasi::STATUS_MENUNGGU_PEMBAYARAN,
                Konsultasi::STATUS_DIAJUKAN,
                Konsultasi::STATUS_BERLANGSUNG,
            ])
            ->first();

        if ($duplikat) {
            return redirect()->route('konsultasi.show', $duplikat->id)
                ->with('error', 'Anda sudah memiliki permohonan konsultasi aktif dengan advokat ini.');
        }

        // Hitung tarif snapshot sebelum mengunggah lampiran agar tidak meninggalkan berkas yatim
        $tarif = $validated['jenis_layanan'] === 'reguler'
            ? (int) $profilAdvokat->tarif_konsultasi
            : 0;
        if ($validated['jenis_layanan'] === 'reguler' && $tarif <= 0) {
            return back()->withInput()->with('error', 'Tarif konsultasi reguler advokat ini belum tersedia.');
        }

        // Proses unggah berkas kasus opsional (maks 3 file)
        $lampiranPaths = [];
        if ($request->hasFile('lampiran')) {
            $files = array_slice($request->file('lampiran'), 0, 3);
            foreach ($files as $file) {
                $path = $file->store("dokumen/kasus/{$user->id}", 'private');
                $lampiranPaths[] = [
                    'nama_asli' => $file->getClientOriginalName(),
                    'path'      => $path,
                    'ukuran'    => $file->getSize(),
                    'ekstensi'  => $file->getClientOriginalExtension(),
                ];
            }
        }

        try {
            $konsultasi = DB::transaction(function () use ($user, $advokat, $validated, $tarif, $lampiranPaths): Konsultasi {
                $isReguler = $validated['jenis_layanan'] === 'reguler';

                $konsultasi = Konsultasi::create([
                    'masyarakat_id'    => $user->id,
                    'advokat_id'       => $advokat->id,
                    'bidang_id'        => $validated['bidang_id'],
                    'jenis_layanan'    => $validated['jenis_layanan'],
                    'tarif'            => $tarif,
                    'judul'            => $validated['judul'],
                    'kronologi'        => $validated['kronologi'],
                    'pertanyaan_hukum' => $validated['pertanyaan_hukum'] ?? null,
                    'lampiran'         => $lampiranPaths,
                    'status'           => $isReguler ? Konsultasi::STATUS_MENUNGGU_PEMBAYARAN : Konsultasi::STATUS_DIAJUKAN,
                    'batas_bayar'      => $isReguler ? now()->addHours(24) : null,
                ]);

                // Pro bono langsung masuk antrean advokat dan memicu notifikasi tanpa pembayaran
                if (! $isReguler && Schema::hasTable('notifikasi')) {
                    $this->notifikasiService->kirim(
                        $advokat,
                        'konsultasi_masuk',
                        'Permintaan Pro Bono Baru',
                        "Permintaan konsultasi Pro Bono baru dari {$user->nama} ({$validated['judul']}).",
                        route('advokat.konsultasi.index', ['tab' => 'masuk'])
                    );
                }

                return $konsultasi;
            });
        } catch (\Throwable $e) {
            foreach ($lampiranPaths as $item) {
                if (! empty($item['path'])) {
                    Storage::disk('private')->delete($item['path']);
                }
            }
            throw $e;
        }

        // Hapus draf di session jika berhasil
        session()->forget('draf_konsultasi');

        if ($konsultasi->jenis_layanan === 'reguler') {
            return redirect()->route('konsultasi.show', $konsultasi->id)
                ->with('success', 'Pengajuan konsultasi reguler berhasil dibuat. Silakan selesaikan pembayaran agar permintaan diteruskan ke advokat.');
        }

        return redirect()->route('konsultasi.show', $konsultasi->id)
            ->with('success', 'Permintaan konsultasi Pro Bono Anda berhasil dikirim ke advokat dan sedang menunggu tanggapan.');
    }

    /**
     * Menampilkan rincian konsultasi dan status proses (B2.3, B2.4).
     */
    public function show(Request $request, int $id): View|RedirectResponse
    {
        $user = $request->user();

        $konsultasi = Konsultasi::with(['masyarakat.wilayah', 'advokat.profilAdvokat', 'bidangHukum', 'pembayaran', 'ulasan'])
            ->findOrFail($id);

        // Otorisasi via KonsultasiPolicy (cegah IDOR)
        Gate::authorize('view', $konsultasi);

        // Sebelum pembayaran lunas, advokat tidak boleh melihat permintaan (flowbisnis.md & transaksi.md)
        if ($user->role === 'advokat' && $konsultasi->status === Konsultasi::STATUS_MENUNGGU_PEMBAYARAN) {
            abort(404);
        }

        $sudahLaporLayanan = $user->role === 'masyarakat'
            && Schema::hasTable('laporan')
            && Laporan::where('pelapor_id', $user->id)
                ->where('target_tipe', Laporan::TARGET_LAYANAN)
                ->where('target_id', $konsultasi->id)
                ->aktif()
                ->exists();

        return view('konsultasi.show', compact('konsultasi', 'user', 'sudahLaporLayanan'));
    }

    /**
     * Membatalkan konsultasi sebelum membayar (hanya saat status menunggu_pembayaran).
     */
    public function batalkan(Request $request, int $id): RedirectResponse
    {
        $konsultasi = Konsultasi::findOrFail($id);

        Gate::authorize('batal', $konsultasi);

        if ($konsultasi->status !== Konsultasi::STATUS_MENUNGGU_PEMBAYARAN) {
            return back()->with('error', 'Pengajuan hanya dapat dibatalkan saat berstatus Menunggu Pembayaran.');
        }

        DB::transaction(function () use ($konsultasi): void {
            $locked = Konsultasi::whereKey($konsultasi->id)->lockForUpdate()->firstOrFail();
            if ($locked->status !== Konsultasi::STATUS_MENUNGGU_PEMBAYARAN) {
                return;
            }
            $locked->update([
                'status'        => Konsultasi::STATUS_DIBATALKAN,
                'dibatalkan_at' => now(),
            ]);
            $locked->pembayarans()->where('status', 'pending')->update([
                'status' => 'dibatalkan',
            ]);
        });

        return redirect()->route('konsultasi.show', $konsultasi->id)
            ->with('success', 'Konsultasi berhasil dibatalkan.');
    }

    /**
     * Halaman Ruang Chat Konsultasi Dua Arah (B2.5, FR-11).
     * Aturan Inti: Hanya dapat diakses saat status 'berlangsung' (atau 'selesai' sebagai read-only).
     */
    public function chat(Request $request, int $id): View|RedirectResponse
    {
        $user = $request->user();

        $konsultasi = Konsultasi::with([
            'masyarakat',
            'advokat.profilAdvokat',
            'pesan' => fn ($query) => $query->with('pengirim')->orderBy('id'),
            'ulasan',
        ])->findOrFail($id);

        Gate::authorize('chat', $konsultasi);

        // Cek gerbang chat: Hanya bisa dibuka jika status berlangsung atau selesai
        if (! in_array($konsultasi->status, ['berlangsung', 'selesai'])) {
            $pesanAlasan = match ($konsultasi->status) {
                'diajukan'            => 'Ruang chat baru akan dibuka setelah advokat menerima permintaan konsultasi.',
                'menunggu_pembayaran' => 'Ruang chat baru akan dibuka setelah pembayaran sesi konsultasi terkonfirmasi.',
                'ditolak'             => 'Permintaan konsultasi ini ditolak oleh advokat.',
                'dibatalkan'          => 'Permintaan konsultasi ini telah dibatalkan atau melewati batas waktu pembayaran.',
                default               => 'Sesi chat konsultasi belum dapat diakses.',
            };

            return redirect()->route('konsultasi.show', $konsultasi->id)
                ->with('error', $pesanAlasan);
        }

        $isReadOnly = ($konsultasi->status === 'selesai');

        $sudahLaporLayanan = $user->role === 'masyarakat'
            && Schema::hasTable('laporan')
            && Laporan::where('pelapor_id', $user->id)
                ->where('target_tipe', Laporan::TARGET_LAYANAN)
                ->where('target_id', $konsultasi->id)
                ->aktif()
                ->exists();

        return view('konsultasi.chat', compact('konsultasi', 'user', 'isReadOnly', 'sudahLaporLayanan'));
    }

    /**
     * Endpoint JSON untuk JS polling pesan chat baru setiap 3-5 detik (LAW-32 / S07).
     */
    public function ambilPesan(Request $request, int $id): JsonResponse
    {
        $konsultasi = Konsultasi::findOrFail($id);

        Gate::authorize('chat', $konsultasi);

        if (! $konsultasi->chatBisaDibaca()) {
            return response()->json([
                'message' => 'Sesi chat konsultasi belum dapat diakses.',
            ], 403);
        }

        $afterId = max(0, (int) $request->query('after', 0));
        $payload = $this->chatService->ambilPesanSetelah($konsultasi, $request->user(), $afterId);

        return response()->json($payload, 200, [
            'Cache-Control' => 'private, no-store',
        ]);
    }

    /**
     * Mengirim pesan dalam sesi chat konsultasi (FR-11 / LAW-32).
     */
    public function kirimPesan(Request $request, int $id): RedirectResponse|JsonResponse
    {
        $user = $request->user();
        $konsultasi = Konsultasi::findOrFail($id);

        Gate::authorize('chat', $konsultasi);

        // Jika selesai, chat menjadi read-only (B2.5)
        if ($konsultasi->status !== Konsultasi::STATUS_BERLANGSUNG) {
            $pesanTutup = 'Konsultasi ini telah selesai atau tidak aktif. Pesan baru tidak dapat dikirim.';
            if ($request->expectsJson()) {
                return response()->json([
                    'message'      => $pesanTutup,
                    'status'       => $konsultasi->status,
                    'is_read_only' => $konsultasi->status === Konsultasi::STATUS_SELESAI,
                ], 422);
            }

            return back()->with('error', $pesanTutup);
        }

        $validated = $request->validate([
            'isi'      => ['required_without:lampiran', 'nullable', 'string', 'max:3000'],
            'lampiran' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'mimetypes:application/pdf,image/jpeg,image/png', 'max:5120'],
        ], [
            'isi.required_without' => 'Pesan teks atau berkas lampiran wajib diisi.',
            'lampiran.mimes'       => 'Format berkas lampiran harus PDF, JPG, JPEG, atau PNG.',
            'lampiran.mimetypes'   => 'Tipe konten berkas lampiran harus PDF, JPG, atau PNG yang valid.',
            'lampiran.max'         => 'Ukuran lampiran maksimal 5 MB.',
        ]);

        $pesan = $this->chatService->simpanPesan(
            $konsultasi,
            $user,
            (string) ($validated['isi'] ?? ''),
            $request->file('lampiran')
        );

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Pesan berhasil dikirim.',
                'pesan'   => $this->chatService->formatPesan($pesan, $konsultasi->id, $user->id),
            ], 201);
        }

        return back();
    }

    /**
     * Mengakhiri sesi konsultasi (khusus advokat pemilik konsultasi) -> Status menjadi 'selesai' (LAW-32 / S07).
     */
    public function selesaikan(Request $request, int $id): RedirectResponse
    {
        $user = $request->user();
        $konsultasi = Konsultasi::findOrFail($id);

        Gate::authorize('selesai', $konsultasi);

        if ($konsultasi->status !== 'berlangsung') {
            return back()->with('error', 'Hanya konsultasi yang sedang berlangsung yang dapat diselesaikan.');
        }

        $konsultasi->update(['status' => 'selesai', 'selesai_at' => now()]);
        if ($konsultasi->masyarakat) {
            $this->notifikasiService->kirim(
                $konsultasi->masyarakat,
                'konsultasi_selesai',
                'Konsultasi Selesai',
                'Konsultasi Anda selesai. Silakan berikan rating dan ulasan.',
                route('konsultasi.show', $konsultasi->id)
            );
        }

        return redirect()->route('konsultasi.show', $konsultasi->id)
            ->with('success', 'Sesi konsultasi hukum telah resmi diselesaikan. Terima kasih atas kerja sama Anda.');
    }

    /**
     * Memberi rating dan ulasan setelah konsultasi selesai (FR-13, B4.4).
     */
    public function simpanUlasan(Request $request, int $id): RedirectResponse
    {
        $user = $request->user();
        $konsultasi = Konsultasi::findOrFail($id);

        Gate::authorize('ulasan', $konsultasi);

        if ($konsultasi->status !== 'selesai') {
            return back()->with('error', 'Penilaian hanya dapat diberikan setelah sesi konsultasi dinyatakan selesai.');
        }

        // Cek apakah sudah pernah mengulas
        if (Ulasan::where('konsultasi_id', $konsultasi->id)->exists()) {
            return back()->with('error', 'Anda sudah memberikan ulasan untuk konsultasi ini.');
        }

        $validated = $request->validate([
            'rating'   => ['required', 'integer', 'between:1,5'],
            'komentar' => ['nullable', 'string', 'max:1000'],
        ], [
            'rating.required' => 'Nilai rating bintang 1 sampai 5 wajib dipilih.',
            'rating.between'  => 'Rating harus bernilai antara 1 sampai 5 bintang.',
        ]);

        $komentar = isset($validated['komentar']) && trim($validated['komentar']) !== ''
            ? trim($validated['komentar'])
            : null;

        $ulasanTersimpan = DB::transaction(function () use ($konsultasi, $user, $validated, $komentar): bool {
            $locked = Konsultasi::whereKey($konsultasi->id)->lockForUpdate()->firstOrFail();
            if ($locked->status !== Konsultasi::STATUS_SELESAI
                || Ulasan::where('konsultasi_id', $locked->id)->exists()) {
                return false;
            }

            Ulasan::create([
                'konsultasi_id'   => $locked->id,
                'masyarakat_id'   => $user->id,
                'advokat_id'      => $locked->advokat_id,
                'rating'          => $validated['rating'],
                'komentar'        => $komentar,
                'status_moderasi' => Ulasan::STATUS_DISETUJUI,
            ]);

            if ($locked->advokat) {
                $this->notifikasiService->kirim(
                    $locked->advokat,
                    'ulasan_baru',
                    'Ulasan Baru',
                    'Masyarakat memberikan rating dan ulasan setelah konsultasi selesai.',
                    route('advokat.profil.edit', ['tab' => 'ulasan'])
                );
            }

            return true;
        });

        if (! $ulasanTersimpan) {
            return back()->with('error', 'Anda sudah memberikan ulasan untuk konsultasi ini.');
        }

        return redirect()->route('konsultasi.show', $konsultasi->id)
            ->with('success', 'Terima kasih! Ulasan dan rating Anda telah berhasil disimpan.');
    }

    /**
     * Mengunduh berkas lampiran kasus secara aman dari storage privat (FR-16).
     */
    public function unduhLampiran(Request $request, int $id, int $index): BinaryFileResponse|RedirectResponse
    {
        $user = $request->user();
        $konsultasi = Konsultasi::findOrFail($id);

        Gate::authorize('view', $konsultasi);

        $lampiran = $konsultasi->lampiran ?? [];
        if (! isset($lampiran[$index])) {
            return back()->with('error', 'Berkas lampiran tidak ditemukan.');
        }

        $item = $lampiran[$index];
        $path = is_array($item) ? (string) ($item['path'] ?? '') : '';
        if ($path === '') {
            return back()->with('error', 'Berkas lampiran tidak ditemukan.');
        }

        $disk = Storage::disk('private')->exists($path)
            ? Storage::disk('private')
            : (Storage::disk('local')->exists($path) ? Storage::disk('local') : null);

        if (! $disk) {
            return back()->with('error', 'Berkas fisik tidak ditemukan di server.');
        }

        $namaAsli = basename(str_replace(['/', '\\'], DIRECTORY_SEPARATOR, (string) ($item['nama_asli'] ?? '')));
        $namaUnduh = $namaAsli !== '' && $namaAsli !== '.' && $namaAsli !== '..'
            ? $namaAsli
            : 'Lampiran_Kasus';

        return response()->download($disk->path($path), $namaUnduh, [
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    /**
     * Mengunduh atau membuka lampiran pesan chat secara aman dari storage privat (FR-16 / LAW-32).
     */
    public function unduhLampiranPesan(int $id, int $pesanId): BinaryFileResponse|RedirectResponse
    {
        $konsultasi = Konsultasi::findOrFail($id);

        Gate::authorize('chat', $konsultasi);

        $berkas = $this->chatService->siapkanLampiranPesan($konsultasi, $pesanId);

        if (! $berkas) {
            return back()->with('error', 'Berkas fisik lampiran pesan tidak ditemukan di server.');
        }

        return response()->file($berkas['full_path'], [
            'Content-Type'           => $berkas['mime_type'],
            'Content-Disposition'    => 'inline; filename="' . $berkas['filename'] . '"',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control'          => 'private, no-store',
        ]);
    }
}
