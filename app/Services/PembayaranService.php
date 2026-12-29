<?php

namespace App\Services;

use App\Models\Konsultasi;
use App\Models\Pembayaran;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use DomainException;
use LogicException;
use Midtrans\Config;
use Midtrans\Snap;
use Midtrans\Transaction;
use RuntimeException;

class PembayaranService
{
    public function buatSnapToken(Konsultasi $konsultasi, User $warga): Pembayaran
    {
        $this->pastikanKonsultasiBisaDibayar($konsultasi);
        $this->configure();

        $pembayaran = $this->ambilAtauBuatPembayaranPending($konsultasi);
        $this->buatSnapTokenJikaBelumAda($pembayaran, $konsultasi, $warga);

        return $pembayaran->fresh();
    }

    private function pastikanKonsultasiBisaDibayar(Konsultasi $konsultasi): void
    {
        if ($konsultasi->batas_bayar !== null && $konsultasi->batas_bayar->isPast()) {
            throw new DomainException('Batas waktu pembayaran konsultasi ini telah berakhir.');
        }

        if ($konsultasi->jenis_layanan === 'reguler'
            && $konsultasi->status === 'menunggu_pembayaran'
            && (int) $konsultasi->tarif > 0) {
            return;
        }

        throw new DomainException('Konsultasi ini tidak memenuhi syarat pembayaran.');
    }

    private function ambilAtauBuatPembayaranPending(Konsultasi $konsultasi): Pembayaran
    {
        return DB::transaction(function () use ($konsultasi): Pembayaran {
            $locked = Konsultasi::whereKey($konsultasi->id)->lockForUpdate()->firstOrFail();
            if ($locked->status !== 'menunggu_pembayaran' || $locked->jenis_layanan !== 'reguler') {
                throw new DomainException('Konsultasi ini tidak lagi menunggu pembayaran.');
            }
            $payment = $locked->pembayarans()->where('status', 'pending')->latest('id')->first();
            if (! $payment) {
                $payment = $locked->pembayarans()->create([
                    'order_id' => 'KSL-'.$locked->id.'-'.bin2hex(random_bytes(8)),
                    'gross_amount' => (int) $locked->tarif,
                    'jumlah' => (int) $locked->tarif,
                    'status' => 'pending',
                ]);
            }
            if ((int) $payment->gross_amount !== (int) $locked->tarif) {
                throw new DomainException('Nominal percobaan pembayaran tidak sesuai tarif konsultasi.');
            }
            return $payment;
        });
    }

    private function buatSnapTokenJikaBelumAda(
        Pembayaran $pembayaran,
        Konsultasi $konsultasi,
        User $warga
    ): void {
        if ($pembayaran->snap_token) {
            return;
        }

        $pembayaran->update([
            'snap_token' => $this->requestSnapToken($this->payloadSnap($pembayaran, $konsultasi, $warga)),
        ]);
    }

    public function requestSnapToken(array $payload): string
    {
        if (! class_exists(Snap::class)) {
            throw new RuntimeException('SDK midtrans/midtrans-php belum terpasang.');
        }

        return (string) Snap::getSnapToken($payload);
    }

    private function payloadSnap(Pembayaran $pembayaran, Konsultasi $konsultasi, User $warga): array
    {
        $amount = (int) $pembayaran->gross_amount;

        return [
            'transaction_details' => [
                'order_id' => $pembayaran->order_id,
                'gross_amount' => $amount,
            ],
            'customer_details' => [
                'first_name' => $warga->nama ?? $warga->name,
                'email' => $warga->email,
                'phone' => $warga->no_hp,
            ],
            'item_details' => [[
                'id' => 'KONSUL-'.$konsultasi->id,
                'price' => $amount,
                'quantity' => 1,
                'name' => 'Konsultasi: '.mb_substr($konsultasi->judul, 0, 45),
            ]],
            'expiry' => ['unit' => 'hours', 'duration' => 24],
        ];
    }

    public function prosesNotifikasi(array $payload): string
    {
        $signatureData = $this->ambilDataSignature($payload);
        if ($signatureData === null || ! $this->signatureValid($signatureData)) {
            return 'invalid';
        }

        $payment = Pembayaran::where('order_id', $signatureData['order_id'])->first();
        if (! $payment) {
            return 'not_found';
        }
        if ((float) $signatureData['gross_amount'] !== (float) $payment->gross_amount) {
            return 'amount_mismatch';
        }

        $verified = $this->verifikasiTransaksi($signatureData['order_id']);
        if ($verified === null) {
            return 'unavailable';
        }
        if (! $this->statusTerverifikasiCocok($verified, $signatureData['order_id'], $payment)) {
            return 'amount_mismatch';
        }

        return $this->simpanHasilNotifikasi($payment, $payload, $verified);
    }

    /** @return array{order_id: string, status_code: string, gross_amount: string, signature: string, server_key: string}|null */
    private function ambilDataSignature(array $payload): ?array
    {
        $data = [
            'order_id' => (string) ($payload['order_id'] ?? ''),
            'status_code' => (string) ($payload['status_code'] ?? ''),
            'gross_amount' => (string) ($payload['gross_amount'] ?? ''),
            'signature' => (string) ($payload['signature_key'] ?? ''),
            'server_key' => (string) (config('midtrans.signature_key') ?: config('midtrans.server_key')),
        ];

        foreach ($data as $value) {
            if ($value === '') {
                return null;
            }
        }

        return $data;
    }

    private function signatureValid(array $signatureData): bool
    {
        $kandidatKey = array_values(array_unique(array_filter([
            (string) config('midtrans.signature_key'),
            (string) config('midtrans.server_key'),
        ], static fn (string $k): bool => $k !== '')));

        foreach ($kandidatKey as $secretKey) {
            $expected = hash(
                'sha512',
                $signatureData['order_id'].$signatureData['status_code'].$signatureData['gross_amount'].$secretKey
            );

            if (hash_equals($expected, $signatureData['signature'])) {
                return true;
            }
        }

        return false;
    }

    private function verifikasiTransaksi(string $orderId): ?object
    {
        $this->configure();

        try {
            return $this->verifyWithMidtrans($orderId);
        } catch (\Throwable $e) {
            Log::warning('Midtrans Status API belum dapat memverifikasi transaksi.', [
                'order_id' => $orderId,
                'exception' => $e->getMessage(),
            ]);

            return null;
        }
    }

    private function statusTerverifikasiCocok(object $verified, string $orderId, Pembayaran $payment): bool
    {
        return (string) ($verified->order_id ?? '') === $orderId
            && (float) ($verified->gross_amount ?? 0) === (float) $payment->gross_amount;
    }

    private function simpanHasilNotifikasi(Pembayaran $payment, array $payload, object $verified): string
    {
        return DB::transaction(function () use ($payment, $payload, $verified): string {
            $lockedPayment = Pembayaran::whereKey($payment->id)->lockForUpdate()->firstOrFail();
            $consultation = Konsultasi::whereKey($lockedPayment->konsultasi_id)->lockForUpdate()->firstOrFail();

            if ($lockedPayment->status === 'lunas') {
                return 'processed';
            }
            if (($lockedPayment->raw_notification['manual_review'] ?? false) === true) {
                return 'duplicate_paid';
            }

            $state = (string) ($verified->transaction_status ?? '');
            $status = $this->mapStatusPembayaran($state, (string) ($verified->fraud_status ?? ''));

            if ($status === 'lunas' && $this->sudahAdaPembayaranLunas($consultation, $lockedPayment)) {
                $this->tandaiUntukPemeriksaanManual($lockedPayment, $payload, $verified, $state);
                $this->beriTahuAdminPembayaranGanda($consultation);

                return 'duplicate_paid';
            }

            $this->perbaruiStatusPembayaran($lockedPayment, $payload, $verified, $state, $status);
            $this->prosesDampakStatusPembayaran($consultation, $status);

            return 'processed';
        });
    }

    private function mapStatusPembayaran(string $state, string $fraud): string
    {
        return match (true) {
            $state === 'settlement' || ($state === 'capture' && $fraud === 'accept') => 'lunas',
            $state === 'capture' && $fraud === 'challenge' => 'pending',
            in_array($state, ['deny', 'failure'], true) => 'gagal',
            $state === 'cancel' => 'dibatalkan',
            $state === 'expire' => 'kedaluwarsa',
            default => 'pending',
        };
    }

    private function sudahAdaPembayaranLunas(Konsultasi $consultation, Pembayaran $payment): bool
    {
        return Pembayaran::where('konsultasi_id', $consultation->id)
            ->where('id', '!=', $payment->id)
            ->where('status', 'lunas')
            ->exists();
    }

    private function tandaiUntukPemeriksaanManual(
        Pembayaran $payment,
        array $payload,
        object $verified,
        string $state
    ): void {
        $notification = $payload + [
            'verified_status' => $state,
            'manual_review' => true,
        ];

        $payment->update([
            'payment_type' => $verified->payment_type ?? null,
            'fraud_status' => $verified->fraud_status ?? null,
            'transaction_id' => $verified->transaction_id ?? null,
            'raw_notification' => $notification,
            'payload_notifikasi' => json_encode($notification),
        ]);
    }

    private function perbaruiStatusPembayaran(
        Pembayaran $payment,
        array $payload,
        object $verified,
        string $state,
        string $status
    ): void {
        $notification = $payload + ['verified_status' => $state];
        $now = now();

        $payment->update([
            'status' => $status,
            'payment_type' => $verified->payment_type ?? null,
            'fraud_status' => $verified->fraud_status ?? null,
            'transaction_id' => $verified->transaction_id ?? null,
            'paid_at' => $status === 'lunas' ? $now : $payment->paid_at,
            'dibayar_pada' => $status === 'lunas' ? $now : $payment->dibayar_pada,
            'expired_at' => $status === 'kedaluwarsa' ? $now : $payment->expired_at,
            'raw_notification' => $notification,
            'payload_notifikasi' => json_encode($notification),
        ]);
    }

    private function prosesDampakStatusPembayaran(Konsultasi $consultation, string $status): void
    {
        if ($status !== 'lunas') {
            return;
        }

        if ($consultation->status === 'menunggu_pembayaran') {
            $consultation->update(['status' => 'diajukan']);
            $this->beriTahuPihakKonsultasiLunas($consultation);

            return;
        }

        if ($consultation->status === 'dibatalkan') {
            $this->beriTahuAdminPembayaranSetelahPembatalan($consultation);
        }
    }

    private function beriTahuPihakKonsultasiLunas(Konsultasi $consultation): void
    {
        $notifikasi = app(NotifikasiService::class);
        $notifikasi->kirim(
            $consultation->advokat,
            'konsultasi_masuk',
            'Permintaan Konsultasi Baru',
            'Pembayaran konsultasi reguler telah lunas dan permintaan menunggu tanggapan Anda.',
            route('advokat.dashboard', [], false)
        );
        $notifikasi->kirim(
            $consultation->masyarakat,
            'pembayaran_berhasil',
            'Pembayaran Berhasil',
            'Pembayaran konsultasi Anda telah dikonfirmasi dan permintaan telah diteruskan ke advokat.',
            route('konsultasi.show', $consultation->id, false)
        );
    }

    private function beriTahuAdminPembayaranGanda(Konsultasi $consultation): void
    {
        $this->beriTahuAdminAnomali(
            "Ada lebih dari satu pembayaran sukses untuk konsultasi #{$consultation->id}. Perlu penanganan manual."
        );
    }

    private function beriTahuAdminPembayaranSetelahPembatalan(Konsultasi $consultation): void
    {
        $this->beriTahuAdminAnomali(
            "Pembayaran konsultasi #{$consultation->id} berhasil setelah konsultasi dibatalkan. Perlu penanganan manual."
        );
    }

    private function beriTahuAdminAnomali(string $message): void
    {
        $notifikasi = app(NotifikasiService::class);

        foreach (User::where('role', 'admin')->where('status_akun', 'aktif')->get() as $admin) {
            $notifikasi->kirim(
                $admin,
                'pembayaran_anomali',
                'Perlu Pemeriksaan Pembayaran',
                $message,
                route('admin.home', [], false)
            );
        }
    }

    public function verifyWithMidtrans(string $orderId): object
    {
        if (! class_exists(Transaction::class)) {
            throw new RuntimeException('SDK midtrans/midtrans-php belum terpasang.');
        }

        return Transaction::status($orderId);
    }

    public function cancelWithMidtrans(string $orderId): void
    {
        if (! class_exists(Transaction::class)) {
            throw new RuntimeException('SDK midtrans/midtrans-php belum terpasang.');
        }

        Transaction::cancel($orderId);
    }

    public function batalkan(Pembayaran $pembayaran): bool
    {
        if ($pembayaran->status !== 'pending') return false;
        $this->configure();
        try {
            $this->cancelWithMidtrans($pembayaran->order_id);
        } catch (\Throwable $e) {
            Log::info('Pembatalan transaksi Midtrans belum dikonfirmasi.', ['order_id' => $pembayaran->order_id]);
            return false;
        }
        return DB::transaction(function () use ($pembayaran): bool {
            $locked = Pembayaran::whereKey($pembayaran->id)->lockForUpdate()->firstOrFail();
            if ($locked->status !== 'pending') return false;
            $locked->update(['status' => 'dibatalkan']);
            return true;
        });
    }

    private function configure(): void
    {
        $serverKey = (string) config('midtrans.server_key');
        if ($serverKey === '') throw new LogicException('Midtrans Server Key belum diatur.');
        if (! class_exists(Config::class)) {
            return;
        }
        Config::$serverKey = $serverKey;
        Config::$isProduction = (bool) config('midtrans.is_production', false);
        Config::$isSanitized = (bool) config('midtrans.is_sanitized', true);
        Config::$is3ds = (bool) config('midtrans.is_3ds', true);
    }
}
