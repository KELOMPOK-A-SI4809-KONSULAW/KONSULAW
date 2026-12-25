<?php

namespace App\Services;

use App\Models\Laporan;
use App\Models\Notifikasi;
use App\Models\User;

class NotifikasiService
{
    /**
     * Kirim notifikasi dalam aplikasi ke pengguna penerima.
     */
    public function kirim(
        User $penerima,
        string $tipe,
        string $judul,
        string $isi,
        ?string $tautan = null
    ): Notifikasi {
        return Notifikasi::create([
            'user_id' => $penerima->id,
            'tipe'    => $tipe,
            'judul'   => $judul,
            'isi'     => $isi,
            'tautan'  => $tautan,
        ]);
    }

    /**
     * Kirim notifikasi saat verifikasi advokat disetujui admin (LAW-9).
     */
    public function kirimVerifikasiAdvokatDisetujui(User $advokat): Notifikasi
    {
        return $this->kirim(
            $advokat,
            Notifikasi::TIPE_VERIFIKASI_DISETUJUI,
            'Verifikasi Advokat Disetujui',
            'Selamat, dokumen legalitas Anda telah diverifikasi. Profil Anda kini tampil di direktori dengan badge Terverifikasi.',
            route('advokat.profil.edit')
        );
    }

    /**
     * Kirim notifikasi saat verifikasi advokat ditolak admin beserta alasannya (LAW-9).
     */
    public function kirimVerifikasiAdvokatDitolak(User $advokat, string $alasan): Notifikasi
    {
        return $this->kirim(
            $advokat,
            Notifikasi::TIPE_VERIFIKASI_DITOLAK,
            'Verifikasi Advokat Ditolak',
            "Pengajuan verifikasi Anda belum dapat disetujui. Alasan: {$alasan}. Perbaiki dokumen lalu kirim ulang.",
            route('advokat.profil.edit', ['tab' => 'dokumen-verifikasi'])
        );
    }

    /**
     * Kirim notifikasi ke administrator aktif saat ada laporan baru masuk (D6).
     */
    public function kirimLaporanBaruKeAdmin(User $admin, Laporan $laporan): Notifikasi
    {
        return $this->kirim(
            $admin,
            Notifikasi::TIPE_LAPORAN_BARU,
            'Laporan Baru Masuk',
            "Laporan baru terkait {$laporan->labelTargetTipe()} telah masuk dan menunggu peninjauan.",
            route('admin.laporan.index', ['status' => Laporan::STATUS_BARU])
        );
    }

    /**
     * Hitung jumlah notifikasi yang belum dibaca milik pengguna.
     */
    public function jumlahBelumDibaca(User $user): int
    {
        return Notifikasi::where('user_id', $user->id)
            ->belumDibaca()
            ->count();
    }

    /**
     * Tandai satu notifikasi sebagai sudah dibaca.
     */
    public function tandaiDibaca(Notifikasi $notifikasi): bool
    {
        if ($notifikasi->sudahDibaca()) {
            return true;
        }

        return $notifikasi->update(['dibaca_pada' => now()]);
    }

    /**
     * Tandai seluruh notifikasi pengguna sebagai sudah dibaca.
     */
    public function tandaiSemuaDibaca(User $user): int
    {
        return Notifikasi::where('user_id', $user->id)
            ->belumDibaca()
            ->update(['dibaca_pada' => now()]);
    }
}
