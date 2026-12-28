<?php

namespace App\Services;

use App\Models\Konsultasi;
use App\Models\PesanKonsultasi;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class ChatKonsultasiService
{
    public const MAX_POLL_MESSAGES = 50;

    /**
     * Mengambil pesan baru setelah ID tertentu untuk JS polling (LAW-32 / S07).
     *
     * @return array{status: string, is_read_only: bool, last_id: int, pesan: array<int, array<string, mixed>>}
     */
    public function ambilPesanSetelah(Konsultasi $konsultasi, User $viewer, int $afterId): array
    {
        $afterId = max(0, $afterId);

        $pesanBaru = PesanKonsultasi::query()
            ->with('pengirim')
            ->where('konsultasi_id', $konsultasi->id)
            ->when($afterId > 0, fn ($query) => $query->where('id', '>', $afterId))
            ->orderBy('id')
            ->limit(self::MAX_POLL_MESSAGES)
            ->get();

        return [
            'status'       => $konsultasi->status,
            'is_read_only' => $konsultasi->status === Konsultasi::STATUS_SELESAI,
            'last_id'      => $pesanBaru->last()?->id ?? $afterId,
            'pesan'        => $pesanBaru
                ->map(fn (PesanKonsultasi $pesan): array => $this->formatPesan($pesan, $konsultasi->id, $viewer->id))
                ->values()
                ->all(),
        ];
    }

    /**
     * Menyimpan pesan baru beserta berkas lampiran privat opsional.
     */
    public function simpanPesan(Konsultasi $konsultasi, User $pengirim, string $isi, ?UploadedFile $lampiran): PesanKonsultasi
    {
        $lampiranPath = null;
        if ($lampiran !== null) {
            $lampiranPath = $lampiran->store("dokumen/chat/{$konsultasi->id}", 'private');
        }

        $pesan = PesanKonsultasi::create([
            'konsultasi_id' => $konsultasi->id,
            'pengirim_id'   => $pengirim->id,
            'isi'           => $isi,
            'lampiran'      => $lampiranPath,
        ]);

        $pesan->setRelation('pengirim', $pengirim);

        return $pesan;
    }

    /**
     * Menyiapkan payload JSON terstruktur yang aman untuk satu pesan chat.
     *
     * @return array<string, mixed>
     */
    public function formatPesan(PesanKonsultasi $pesan, int $konsultasiId, int $viewerId): array
    {
        $lampiranUrl = $pesan->lampiran
            ? route('konsultasi.chat.lampiran', [$konsultasiId, $pesan->id])
            : null;

        return [
            'id'            => $pesan->id,
            'pengirim_id'   => $pesan->pengirim_id,
            'pengirim_nama' => $pesan->pengirim?->nama ?? $pesan->pengirim?->name ?? 'Pengguna',
            'is_me'         => $pesan->pengirim_id === $viewerId,
            'isi'           => (string) $pesan->isi,
            'lampiran_url'  => $lampiranUrl,
            'lampiran_nama' => $pesan->lampiran ? basename($pesan->lampiran) : null,
            'waktu'         => $pesan->created_at?->translatedFormat('H:i') ?? '',
        ];
    }

    /**
     * Memverifikasi dan menyiapkan informasi berkas lampiran pesan dari storage privat.
     *
     * @return array{full_path: string, mime_type: string, filename: string}|null
     */
    public function siapkanLampiranPesan(Konsultasi $konsultasi, int $pesanId): ?array
    {
        $pesan = PesanKonsultasi::query()
            ->where('konsultasi_id', $konsultasi->id)
            ->findOrFail($pesanId);

        if (! $pesan->lampiran) {
            abort(404, 'Lampiran pesan tidak ditemukan.');
        }

        $disk = Storage::disk('private')->exists($pesan->lampiran)
            ? Storage::disk('private')
            : (Storage::disk('local')->exists($pesan->lampiran) ? Storage::disk('local') : null);

        if (! $disk) {
            return null;
        }

        $fullPath = $disk->path($pesan->lampiran);

        return [
            'full_path' => $fullPath,
            'mime_type' => $disk->mimeType($pesan->lampiran) ?: 'application/octet-stream',
            'filename'  => basename($fullPath),
        ];
    }
}
