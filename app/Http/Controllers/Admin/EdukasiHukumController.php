<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BidangHukum;
use App\Models\KamusHukum;
use App\Models\Peraturan;
use App\Services\EdukasiHukumService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class EdukasiHukumController extends Controller
{
    private const PESAN_VALIDASI_KAMUS = [
        'istilah.required' => 'Nama istilah hukum wajib diisi.',
        'arti_awam.required' => 'Penjelasan bahasa awam wajib diisi.',
        'arti_awam.min' => 'Penjelasan bahasa awam minimal 10 karakter agar mudah dipahami masyarakat.',
    ];

    private const PESAN_VALIDASI_PERATURAN = [
        'nomor_tahun.required' => 'Nomor dan tahun peraturan wajib diisi (contoh: UU No. 16 Tahun 2011).',
        'judul.required' => 'Judul peraturan wajib diisi.',
        'bidang_hukum_id.required' => 'Silakan pilih bidang hukum peraturan.',
        'ringkasan_awam.required' => 'Ringkasan bahasa awam wajib diisi.',
        'ringkasan_awam.min' => 'Ringkasan bahasa awam minimal 15 karakter.',
        'file_pdf.mimes' => 'Berkas peraturan harus berformat PDF.',
        'file_pdf.mimetypes' => 'Berkas peraturan harus berupa dokumen PDF yang valid.',
        'file_pdf.max' => 'Ukuran berkas PDF maksimal 10 MB.',
    ];

    public function __construct(
        private readonly EdukasiHukumService $edukasiService
    ) {}

    /**
     * Menampilkan Dashboard Admin CRUD Konten Edukasi Hukum (LAW-17 / FR-14 / PBI-07).
     */
    public function index(Request $request): View
    {
        $tab = in_array($request->query('tab'), ['kamus', 'peraturan'], true)
            ? $request->query('tab')
            : 'kamus';

        return view('admin.edukasi.index', $this->siapkanDataIndex($request, $tab, null));
    }

    /**
     * Halaman khusus CRUD Kamus Hukum (/admin/kamus — baselineui.md §10 / S13).
     */
    public function kamusIndex(Request $request): View
    {
        return view('admin.kamus.index', $this->siapkanDataIndex($request, 'kamus', 'kamus'));
    }

    /**
     * Halaman khusus CRUD Peraturan (/admin/peraturan — baselineui.md §10 / S13).
     */
    public function peraturanIndex(Request $request): View
    {
        return view('admin.peraturan.index', $this->siapkanDataIndex($request, 'peraturan', 'peraturan'));
    }

    /**
     * Menyimpan istilah Kamus Hukum baru (LAW-17).
     */
    public function storeKamus(Request $request): RedirectResponse
    {
        if (! $this->edukasiService->tabelTersedia()) {
            return $this->redirectTujuan($request, 'kamus')
                ->with('error', 'Tabel kamus_hukum belum dimigrasi. Jalankan migrasi database terlebih dahulu.');
        }

        $payload = $this->validasiPayloadKamus($request);
        KamusHukum::create(array_merge($payload, ['dibuat_oleh' => $request->user()?->id]));

        return $this->redirectTujuan($request, 'kamus')
            ->with('success', 'Istilah kamus hukum berhasil ditambahkan.');
    }

    /**
     * Memperbarui istilah Kamus Hukum yang ada (LAW-17).
     */
    public function updateKamus(Request $request, int $id): RedirectResponse
    {
        $kamus = KamusHukum::query()->findOrFail($id);
        $kamus->update($this->validasiPayloadKamus($request, $kamus->id));

        return $this->redirectTujuan($request, 'kamus')
            ->with('success', 'Istilah kamus hukum berhasil diperbarui.');
    }

    /**
     * Menghapus istilah Kamus Hukum (LAW-17).
     */
    public function destroyKamus(Request $request, int $id): RedirectResponse
    {
        $kamus = KamusHukum::query()->findOrFail($id);
        $kamus->delete();

        return $this->redirectTujuan($request, 'kamus')
            ->with('success', 'Istilah kamus hukum berhasil dihapus.');
    }

    /**
     * Menyimpan Peraturan Perundang-undangan baru beserta unggah PDF opsional (LAW-17).
     */
    public function storePeraturan(Request $request): RedirectResponse
    {
        if (! $this->edukasiService->tabelTersedia()) {
            return $this->redirectTujuan($request, 'peraturan')
                ->with('error', 'Tabel peraturan belum dimigrasi. Jalankan migrasi database terlebih dahulu.');
        }

        $payload = $this->validasiPayloadPeraturan($request);
        $pdfPath = $request->hasFile('file_pdf')
            ? $this->edukasiService->simpanPdfPeraturan($request->file('file_pdf'))
            : null;

        Peraturan::create(array_merge($payload, [
            'file_pdf_path' => $pdfPath,
            'dibuat_oleh' => $request->user()?->id,
        ]));

        return $this->redirectTujuan($request, 'peraturan')
            ->with('success', 'Peraturan perundang-undangan berhasil ditambahkan.');
    }

    /**
     * Memperbarui Peraturan Perundang-undangan dan mengganti/menghapus PDF bila diminta (LAW-17).
     */
    public function updatePeraturan(Request $request, int $id): RedirectResponse
    {
        $peraturan = Peraturan::query()->findOrFail($id);
        $payload = $this->validasiPayloadPeraturan($request, true);
        $pdfLama = $peraturan->file_pdf_path;
        $pdfBaru = $pdfLama;

        if ($request->hasFile('file_pdf')) {
            // Simpan file baru dulu sebelum menghapus file lama
            $pdfBaru = $this->edukasiService->simpanPdfPeraturan($request->file('file_pdf'));
        } elseif ($request->boolean('hapus_pdf')) {
            $pdfBaru = null;
        }

        $peraturan->update(array_merge($payload, ['file_pdf_path' => $pdfBaru]));

        if ($pdfLama && $pdfLama !== $pdfBaru) {
            $this->edukasiService->hapusPdfPeraturan($pdfLama);
        }

        return $this->redirectTujuan($request, 'peraturan')
            ->with('success', 'Peraturan perundang-undangan berhasil diperbarui.');
    }

    /**
     * Menghapus Peraturan Perundang-undangan beserta file PDF terkait (LAW-17).
     */
    public function destroyPeraturan(Request $request, int $id): RedirectResponse
    {
        $peraturan = Peraturan::query()->findOrFail($id);
        $pdfLama = $peraturan->file_pdf_path;
        $peraturan->delete();

        $this->edukasiService->hapusPdfPeraturan($pdfLama);

        return $this->redirectTujuan($request, 'peraturan')
            ->with('success', 'Peraturan perundang-undangan berhasil dihapus.');
    }

    /**
     * @return array<string, mixed>
     */
    private function siapkanDataIndex(Request $request, string $tab, ?string $halamanKhusus): array
    {
        $kataKunci = trim((string) $request->query('q', ''));
        $bidangFilter = trim((string) $request->query('bidang', ''));
        $tabelSiap = $this->edukasiService->tabelTersedia();
        $bidangList = Schema::hasTable('bidang_hukum') ? BidangHukum::query()->orderBy('nama')->get() : collect();
        $dasar = compact('tab', 'halamanKhusus', 'kataKunci', 'bidangFilter', 'tabelSiap', 'bidangList');

        if (! $tabelSiap) {
            return $dasar + ['totalKamus' => 0, 'totalPeraturan' => 0, 'totalPeraturanPdf' => 0, 'kamusList' => collect(), 'peraturanList' => collect()];
        }

        $saring = function ($query) use ($kataKunci, $bidangFilter) {
            $query->with(['bidangHukum', 'pembuat'])->cari($kataKunci);
            if ($bidangFilter !== '') {
                $query->where('bidang_hukum_id', $bidangFilter);
            }

            return $query->orderByDesc('id');
        };

        return $dasar + [
            'totalKamus' => KamusHukum::query()->count(),
            'totalPeraturan' => Peraturan::query()->count(),
            'totalPeraturanPdf' => Peraturan::query()->whereNotNull('file_pdf_path')->where('file_pdf_path', '!=', '')->count(),
            'kamusList' => $saring(KamusHukum::query())->paginate(10, ['*'], 'kamus_page')->withQueryString(),
            'peraturanList' => $saring(Peraturan::query())->paginate(10, ['*'], 'peraturan_page')->withQueryString(),
        ];
    }

    /**
     * Memvalidasi dan menormalisasi payload form Kamus Hukum untuk create maupun update.
     *
     * @return array<string, mixed>
     */
    private function validasiPayloadKamus(Request $request, ?int $ignoreId = null): array
    {
        $aturanUnik = Rule::unique('kamus_hukum', 'istilah');
        if ($ignoreId !== null) {
            $aturanUnik->ignore($ignoreId);
        }

        $validated = $request->validate([
            'istilah' => ['required', 'string', 'max:100', $aturanUnik],
            'bidang_hukum_id' => ['nullable', 'exists:bidang_hukum,id'],
            'arti_awam' => ['required', 'string', 'min:10', 'max:3000'],
            'contoh' => ['nullable', 'string', 'max:2000'],
        ], self::PESAN_VALIDASI_KAMUS);

        $contoh = trim((string) Arr::get($validated, 'contoh', ''));

        return [
            'istilah' => trim((string) Arr::get($validated, 'istilah', '')),
            'bidang_hukum_id' => Arr::get($validated, 'bidang_hukum_id'),
            'arti_awam' => trim((string) Arr::get($validated, 'arti_awam', '')),
            'contoh' => $contoh !== '' ? $contoh : null,
        ];
    }

    /**
     * Memvalidasi dan menormalisasi payload form Peraturan untuk create maupun update.
     *
     * @return array<string, mixed>
     */
    private function validasiPayloadPeraturan(Request $request, bool $izinkanHapusPdf = false): array
    {
        $rules = [
            'nomor_tahun' => ['required', 'string', 'max:120'],
            'judul' => ['required', 'string', 'max:255'],
            'bidang_hukum_id' => ['required', 'exists:bidang_hukum,id'],
            'ringkasan_awam' => ['required', 'string', 'min:15', 'max:5000'],
            'file_pdf' => ['nullable', 'file', 'mimes:pdf', 'mimetypes:application/pdf', 'max:10240'],
        ];
        if ($izinkanHapusPdf) {
            $rules['hapus_pdf'] = ['nullable', 'boolean'];
        }

        $validated = $request->validate($rules, self::PESAN_VALIDASI_PERATURAN);

        return [
            'nomor_tahun' => trim((string) Arr::get($validated, 'nomor_tahun', '')),
            'judul' => trim((string) Arr::get($validated, 'judul', '')),
            'bidang_hukum_id' => Arr::get($validated, 'bidang_hukum_id'),
            'ringkasan_awam' => trim((string) Arr::get($validated, 'ringkasan_awam', '')),
        ];
    }

    private function redirectTujuan(Request $request, string $tab): RedirectResponse
    {
        if ($request->routeIs('admin.kamus.*')) {
            return redirect()->route('admin.kamus.index');
        }

        if ($request->routeIs('admin.peraturan.*')) {
            return redirect()->route('admin.peraturan.index');
        }

        return redirect()->route('admin.edukasi.index', ['tab' => $tab]);
    }
}
