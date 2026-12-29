<?php

use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\EdukasiHukumController as AdminEdukasiHukumController;
use App\Http\Controllers\Admin\ModerasiController as AdminModerasiController;
use App\Http\Controllers\Admin\PenggunaController as AdminPenggunaController;
use App\Http\Controllers\Admin\ProfileController as AdminProfileController;
use App\Http\Controllers\Admin\TransaksiController as AdminTransaksiController;
use App\Http\Controllers\Admin\VerifikasiAdvokatController as AdminVerifikasiAdvokatController;
use App\Http\Controllers\Admin\VerifikasiProBonoController as AdminVerifikasiProBonoController;
use App\Http\Middleware\EnsureUserIsActive;
use App\Http\Controllers\Advokat\DashboardController as AdvokatDashboardController;
use App\Http\Controllers\Advokat\KuotaController as AdvokatKuotaController;
use App\Http\Controllers\Advokat\ProfileController as AdvokatProfileController;
use App\Http\Controllers\AdvokatController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\NewPasswordController;
use App\Http\Controllers\Auth\PasswordResetLinkController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\KamusHukumController;
use App\Http\Controllers\KonsultasiController;
use App\Http\Controllers\LaporanController;
use App\Http\Controllers\Masyarakat\ProfileController as MasyarakatProfileController;
use App\Http\Controllers\NotifikasiController;
use App\Http\Controllers\PembayaranController;
use App\Http\Controllers\ProBonoApplicationController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes - Konsulaw
|--------------------------------------------------------------------------
*/

// Beranda Utama Konsulaw (Berisi Daftar Advokat Terverifikasi)
Route::get('/', [HomeController::class, 'index'])->name('home');

// Halaman Cari Advokat (Direktori Publik Advokat Terverifikasi - LAW-14 & LAW-15)
Route::get('/cari-advokat', [AdvokatController::class, 'index'])->name('advokat.index');

// Halaman Detail Profil Advokat Terverifikasi (LAW-15)
Route::get('/advokat/{id}', [AdvokatController::class, 'show'])
    ->whereNumber('id')
    ->name('advokat.show');

// Halaman Publik Kamus Hukum Populer & Direktori Peraturan (LAW-16 / FR-14 / S13)
Route::get('/kamus-hukum', [KamusHukumController::class, 'index'])->name('kamus.index');
Route::get('/kamus', [KamusHukumController::class, 'redirectKamus'])->name('kamus.alias');
Route::get('/peraturan', [KamusHukumController::class, 'peraturan'])->name('peraturan.index');
Route::get('/kamus-hukum/peraturan/{id}/pdf', [KamusHukumController::class, 'lihatPdf'])
    ->whereNumber('id')
    ->name('kamus.peraturan.pdf');
Route::get('/kamus-hukum/peraturan/{id}/unduh', [KamusHukumController::class, 'unduhPdf'])
    ->whereNumber('id')
    ->name('kamus.peraturan.unduh');

// Rute Autentikasi Pengguna Tamu (Guest)
Route::middleware('guest')->group(function () {
    // Registrasi Pengguna Baru (Masyarakat & Advokat)
    Route::get('/register', [RegisteredUserController::class, 'create'])->name('register');
    Route::post('/register', [RegisteredUserController::class, 'store']);

    // Masuk / Login
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store']);

    // Pemulihan Kata Sandi (Forgot & Reset Password)
    Route::get('/forgot-password', [PasswordResetLinkController::class, 'create'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetLinkController::class, 'store'])->name('password.email');
    Route::get('/reset-password/{token}', [NewPasswordController::class, 'create'])->name('password.reset');
    Route::post('/reset-password', [NewPasswordController::class, 'store'])->name('password.update');
});

// Modul Pengajuan Pro Bono (FR-04, LAW-10)
Route::middleware(EnsureUserIsActive::class)->group(function () {
    Route::get('/pro-bono', [ProBonoApplicationController::class, 'create'])->name('pro-bono.create');
    Route::post('/pro-bono', [ProBonoApplicationController::class, 'store'])->name('pro-bono.store');

    // Formulir Pengajuan Konsultasi (Dapat diakses tamu lalu redirect intended jika belum login)
    Route::get('/konsultasi/ajukan', [KonsultasiController::class, 'create'])->name('konsultasi.create');
});

// Webhook Notifikasi Midtrans Server-to-Server (CSRF Exempt)
Route::post('/midtrans/notification', [PembayaranController::class, 'webhook'])->name('midtrans.notification');

// =========================================================================
// Rute Pengguna Terautentikasi (Auth Protected)
// =========================================================================
Route::middleware(['auth', EnsureUserIsActive::class])->group(function () {
    // Keluar / Logout
    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');

    // Hub Rute Profil Pengguna (Mengarahkan otomatis sesuai role)
    Route::get('/profil', [ProfileController::class, 'index'])->name('profil.index');

    // Notifikasi dalam aplikasi (LAW-9)
    Route::get('/notifikasi', [NotifikasiController::class, 'index'])->name('notifikasi.index');
    Route::get('/notifikasi/jumlah', [NotifikasiController::class, 'jumlah'])->name('notifikasi.jumlah');
    Route::post('/notifikasi/{id}/baca', [NotifikasiController::class, 'baca'])->name('notifikasi.baca');
    Route::post('/notifikasi/baca-semua', [NotifikasiController::class, 'bacaSemua'])->name('notifikasi.baca-semua');

    // Pelaporan Pelanggaran oleh Masyarakat (FR-15 / S12)
    Route::post('/laporan', [LaporanController::class, 'store'])
        ->middleware(['role:masyarakat', 'throttle:laporan'])
        ->name('laporan.store');

    // ---------------------------------------------------------------------
    // 0. Rute Modul Konsultasi & Pembayaran (Masyarakat & Advokat)
    // ---------------------------------------------------------------------
    Route::prefix('konsultasi')->name('konsultasi.')->group(function () {
        Route::post('/ajukan', [KonsultasiController::class, 'store'])->name('store');
        Route::get('/{id}', [KonsultasiController::class, 'show'])->whereNumber('id')->name('show');
        Route::post('/{id}/batal', [KonsultasiController::class, 'batalkan'])->whereNumber('id')->name('batal');
        Route::post('/{id}/batalkan', [KonsultasiController::class, 'batalkan'])->whereNumber('id')->name('batalkan');
        Route::get('/{id}/chat', [KonsultasiController::class, 'chat'])->whereNumber('id')->name('chat');
        Route::get('/{id}/pesan', [KonsultasiController::class, 'ambilPesan'])->whereNumber('id')->name('chat.pesan');
        Route::post('/{id}/chat', [KonsultasiController::class, 'kirimPesan'])->whereNumber('id')->name('chat.kirim');
        Route::get('/{id}/chat/lampiran/{pesanId}', [KonsultasiController::class, 'unduhLampiranPesan'])
            ->whereNumber(['id', 'pesanId'])
            ->name('chat.lampiran');
        Route::post('/{id}/selesai', [KonsultasiController::class, 'selesaikan'])->whereNumber('id')->name('selesaikan');
        Route::post('/{id}/ulasan', [KonsultasiController::class, 'simpanUlasan'])->whereNumber('id')->name('ulasan');
        Route::get('/{id}/lampiran/{index}', [KonsultasiController::class, 'unduhLampiran'])->whereNumber('id')->name('lampiran.unduh');
    });

    Route::prefix('pembayaran')->name('pembayaran.')->group(function () {
        Route::get('/konsultasi/{id}', [PembayaranController::class, 'show'])->whereNumber('id')->name('show');
        Route::post('/konsultasi/{id}', [PembayaranController::class, 'inisialisasi'])->name('inisialisasi');
        Route::get('/{id}/status', [PembayaranController::class, 'status'])->whereNumber('id')->name('status');
        Route::post('/{id}/batal', [PembayaranController::class, 'batalkan'])->whereNumber('id')->name('batal');
    });

    // ---------------------------------------------------------------------
    // 1. Rute Pengelolaan Profil MASYARAKAT
    // ---------------------------------------------------------------------
    Route::middleware('role:masyarakat')->prefix('masyarakat')->name('masyarakat.')->group(function () {
        Route::get('/profil', [MasyarakatProfileController::class, 'edit'])->name('profil.edit');
        Route::put('/profil', [MasyarakatProfileController::class, 'update'])->name('profil.update');
        Route::post('/profil/foto', [MasyarakatProfileController::class, 'updateFoto'])->name('profil.foto');
        Route::delete('/profil/foto', [MasyarakatProfileController::class, 'hapusFoto'])->name('profil.hapus-foto');
        Route::post('/profil/verifikasi-ekonomi', [MasyarakatProfileController::class, 'ajukanVerifikasiEkonomi'])->name('profil.verifikasi-ekonomi');
        Route::put('/profil/password', [MasyarakatProfileController::class, 'updatePassword'])->name('profil.password');
    });

    // ---------------------------------------------------------------------
    // 2. Rute Pengelolaan Profil & Layanan ADVOKAT
    // ---------------------------------------------------------------------
    Route::middleware('role:advokat')->prefix('advokat')->name('advokat.')->group(function () {
        Route::get('/', [AdvokatDashboardController::class, 'index'])->name('home');
        // Dasbor & Menu Konsultasi Advokat (S17 & baselineui.md)
        Route::get('/dashboard', [AdvokatDashboardController::class, 'index'])->name('dashboard');
        Route::get('/konsultasi', [AdvokatDashboardController::class, 'konsultasi'])->name('konsultasi.index');
        Route::get('/konsultasi/{id}', [AdvokatDashboardController::class, 'showKonsultasi'])->whereNumber('id')->name('konsultasi.show');
        Route::put('/layanan', [AdvokatDashboardController::class, 'updateLayanan'])->name('layanan.update');

        // Kuota Pro Bono (S06 & baselineui.md)
        Route::get('/kuota', [AdvokatKuotaController::class, 'edit'])->name('kuota.edit');
        Route::put('/kuota', [AdvokatKuotaController::class, 'update'])->name('kuota.update');

        // Aksi Penerimaan / Penolakan Konsultasi
        Route::post('/konsultasi/{id}/terima', [AdvokatDashboardController::class, 'terima'])->whereNumber('id')->name('konsultasi.terima');
        Route::post('/konsultasi/{id}/tolak', [AdvokatDashboardController::class, 'tolak'])->whereNumber('id')->name('konsultasi.tolak');

        // Profil Saya — halaman utama (multi-tab)
        Route::get('/profil', [AdvokatProfileController::class, 'edit'])->name('profil.edit');
        Route::put('/profil', [AdvokatProfileController::class, 'update'])->name('profil.update');

        // Foto profil
        Route::post('/profil/foto', [AdvokatProfileController::class, 'updateFoto'])->name('profil.foto');
        Route::delete('/profil/foto', [AdvokatProfileController::class, 'hapusFoto'])->name('profil.hapus-foto');

        // Simpan per-tab
        Route::put('/profil/info-pribadi', [AdvokatProfileController::class, 'updateInfoPribadi'])->name('profil.info-pribadi');
        Route::put('/profil/data-profesional', [AdvokatProfileController::class, 'updateDataProfesional'])->name('profil.data-profesional');
        Route::put('/profil/bidang-wilayah', [AdvokatProfileController::class, 'updateBidangWilayah'])->name('profil.bidang-wilayah');
        Route::post('/profil/upload-dokumen', [AdvokatProfileController::class, 'uploadDokumen'])
            ->middleware('throttle:15,1')
            ->name('profil.upload-dokumen');
        Route::post('/profil/kirim-verifikasi', [AdvokatProfileController::class, 'kirimVerifikasi'])->name('profil.kirim-verifikasi');
        Route::get('/dokumen/{id}/preview', [AdvokatProfileController::class, 'previewDokumen'])->name('dokumen.preview');
        Route::put('/profil/tarif-ketersediaan', [AdvokatProfileController::class, 'updateTarifKetersediaan'])->name('profil.tarif-ketersediaan');
        Route::put('/profil/kuota', [AdvokatProfileController::class, 'updateKuota'])->name('profil.kuota');
        Route::put('/profil/password', [AdvokatProfileController::class, 'updatePassword'])->name('profil.password');
    });

    // ---------------------------------------------------------------------
    // 3. Rute Pengelolaan Profil & Pusat Kendali ADMINISTRATOR (Proposal Sdg 16)
    // ---------------------------------------------------------------------
    Route::middleware('role:admin')->prefix('admin')->name('admin.')->group(function () {
        Route::get('/', [AdminDashboardController::class, 'index'])->name('home');
        Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('dashboard');
        Route::get('/profil', [AdminProfileController::class, 'edit'])->name('profil.edit');
        Route::put('/profil/info', [AdminProfileController::class, 'updateInfo'])->name('profil.update-info');
        Route::post('/profil/foto', [AdminProfileController::class, 'updateFoto'])->name('profil.foto');
        Route::delete('/profil/foto', [AdminProfileController::class, 'hapusFoto'])->name('profil.hapus-foto');
        Route::put('/profil/password', [AdminProfileController::class, 'updatePassword'])->name('profil.password');

        // Verifikasi Kredensial Advokat (LAW-8 / D2)
        Route::get('/verifikasi-advokat', [AdminVerifikasiAdvokatController::class, 'index'])->name('verifikasi.index');
        Route::get('/verifikasi-advokat/{id}', [AdminVerifikasiAdvokatController::class, 'show'])->name('verifikasi.show');
        Route::post('/verifikasi-advokat/{id}/setujui', [AdminVerifikasiAdvokatController::class, 'setujui'])->name('verifikasi.setujui');
        Route::post('/verifikasi-advokat/{id}/tolak', [AdminVerifikasiAdvokatController::class, 'tolak'])->name('verifikasi.tolak');
        Route::get('/dokumen-advokat/{id}/preview', [AdminVerifikasiAdvokatController::class, 'previewDokumen'])->name('dokumen.preview');
        Route::get('/dokumen-advokat/{id}/unduh', [AdminVerifikasiAdvokatController::class, 'unduhDokumen'])->name('dokumen.unduh');

        // Verifikasi Status Ekonomi Masyarakat untuk Akses Pro Bono (LAW-11 / FR-04 / PBI-09)
        Route::prefix('verifikasi-pro-bono')->name('verifikasi-probono.')->group(function () {
            Route::get('/', [AdminVerifikasiProBonoController::class, 'index'])->name('index');
            Route::get('/{id}', [AdminVerifikasiProBonoController::class, 'show'])->whereNumber('id')->name('show');
            Route::get('/{id}/dokumen', [AdminVerifikasiProBonoController::class, 'previewDokumen'])->whereNumber('id')->name('dokumen');
            Route::get('/{id}/unduh', [AdminVerifikasiProBonoController::class, 'unduhDokumen'])->whereNumber('id')->name('unduh');
            Route::post('/{id}/setujui', [AdminVerifikasiProBonoController::class, 'setujui'])->whereNumber('id')->name('setujui');
            Route::post('/{id}/tolak', [AdminVerifikasiProBonoController::class, 'tolak'])->whereNumber('id')->name('tolak');
            Route::post('/{id}/pending', [AdminVerifikasiProBonoController::class, 'pending'])->whereNumber('id')->name('pending');
        });

        // Route kompatibilitas lama Verifikasi Pro Bono (mendelegasikan ke VerifikasiEkonomiService)
        Route::post('/verifikasi-probono/{id}/setujui', [AdminProfileController::class, 'setujuiProBono'])->whereNumber('id')->name('probono.setujui');
        Route::post('/verifikasi-probono/{id}/tolak', [AdminProfileController::class, 'tolakProBono'])->whereNumber('id')->name('probono.tolak');
        Route::post('/verifikasi-probono/{id}/pending', [AdminProfileController::class, 'pendingProBono'])->whereNumber('id')->name('probono.pending');

        // CRUD Konten Edukasi Hukum oleh Admin (LAW-17 / FR-14 / PBI-07)
        Route::prefix('edukasi')->name('edukasi.')->group(function () {
            Route::get('/', [AdminEdukasiHukumController::class, 'index'])->name('index');
            Route::post('/kamus', [AdminEdukasiHukumController::class, 'storeKamus'])->name('kamus.store');
            Route::put('/kamus/{id}', [AdminEdukasiHukumController::class, 'updateKamus'])->whereNumber('id')->name('kamus.update');
            Route::delete('/kamus/{id}', [AdminEdukasiHukumController::class, 'destroyKamus'])->whereNumber('id')->name('kamus.destroy');
            Route::post('/peraturan', [AdminEdukasiHukumController::class, 'storePeraturan'])->name('peraturan.store');
            Route::put('/peraturan/{id}', [AdminEdukasiHukumController::class, 'updatePeraturan'])->whereNumber('id')->name('peraturan.update');
            Route::delete('/peraturan/{id}', [AdminEdukasiHukumController::class, 'destroyPeraturan'])->whereNumber('id')->name('peraturan.destroy');
        });

        // Rute Terpisah Admin Kamus Hukum & Peraturan (baselineui.md §10 / S13)
        Route::prefix('kamus')->name('kamus.')->group(function () {
            Route::get('/', [AdminEdukasiHukumController::class, 'kamusIndex'])->name('index');
            Route::post('/', [AdminEdukasiHukumController::class, 'storeKamus'])->name('store');
            Route::put('/{id}', [AdminEdukasiHukumController::class, 'updateKamus'])->whereNumber('id')->name('update');
            Route::delete('/{id}', [AdminEdukasiHukumController::class, 'destroyKamus'])->whereNumber('id')->name('destroy');
        });

        Route::prefix('peraturan')->name('peraturan.')->group(function () {
            Route::get('/', [AdminEdukasiHukumController::class, 'peraturanIndex'])->name('index');
            Route::post('/', [AdminEdukasiHukumController::class, 'storePeraturan'])->name('store');
            Route::put('/{id}', [AdminEdukasiHukumController::class, 'updatePeraturan'])->whereNumber('id')->name('update');
            Route::delete('/{id}', [AdminEdukasiHukumController::class, 'destroyPeraturan'])->whereNumber('id')->name('destroy');
        });

        // Manajemen Akun Pengguna Admin (UC-28 / S12 / LAW-28)
        Route::prefix('pengguna')->name('pengguna.')->group(function () {
            Route::get('/', [AdminPenggunaController::class, 'index'])->name('index');
            Route::match(['patch', 'post'], '/{id}/status', [AdminPenggunaController::class, 'updateStatus'])
                ->whereNumber('id')
                ->name('status');
        });

        // Moderasi Laporan Pengguna & Ulasan oleh Admin (FR-15 / PBI-08 / S12)
        Route::prefix('laporan')->name('laporan.')->group(function () {
            Route::get('/', [AdminModerasiController::class, 'index'])->name('index');
            Route::match(['patch', 'post'], '/{id}', [AdminModerasiController::class, 'tindakLanjut'])
                ->whereNumber('id')
                ->name('tindak-lanjut');
        });
        Route::match(['patch', 'post'], '/ulasan/{id}/moderasi', [AdminModerasiController::class, 'moderasiUlasan'])
            ->whereNumber('id')
            ->name('ulasan.moderasi');

        // Monitor Riwayat Transaksi Pembayaran Midtrans (Read-Only - LAW-30)
        Route::get('/transaksi', [AdminTransaksiController::class, 'index'])->name('transaksi.index');
    });
});
