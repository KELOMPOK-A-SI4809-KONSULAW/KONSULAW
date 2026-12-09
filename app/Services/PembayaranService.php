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

class PembayaranService
{
    public function buatSnapToken(Konsultasi $konsultasi, User $warga): Pembayaran
    {
        if ($konsultasi->jenis_layanan !== 'reguler' || $konsultasi->status !== 'menunggu_pembayaran' || (int) $konsultasi->tarif <= 0) {
            throw new DomainException('Konsultasi ini tidak memenuhi syarat pembayaran.');
        }
        $this->configure();

        $pembayaran = DB::transaction(function () use ($konsultasi): Pembayaran {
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

        if (! $pembayaran->snap_token) {
            $amount = (int) $pembayaran->gross_amount;
            $token = Snap::getSnapToken([
                'transaction_details' => ['order_id' => $pembayaran->order_id, 'gross_amount' => $amount],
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
            ]);
            $pembayaran->update(['snap_token' => $token]);
        }

        return $pembayaran->fresh();
    }

    public function prosesNotifikasi(array $payload): string
    {
        $orderId = (string) ($payload['order_id'] ?? '');
        $statusCode = (string) ($payload['status_code'] ?? '');
        $grossAmount = (string) ($payload['gross_amount'] ?? '');
        $signature = (string) ($payload['signature_key'] ?? '');
        $serverKey = (string) config('midtrans.server_key');
        if ($orderId === '' || $statusCode === '' || $grossAmount === '' || $signature === '' || $serverKey === '') {
            return 'invalid';
        }
        $expected = hash('sha512', $orderId.$statusCode.$grossAmount.$serverKey);
        if (! hash_equals($expected, $signature)) {
            return 'invalid';
        }

        $payment = Pembayaran::where('order_id', $orderId)->first();
        if (! $payment) return 'not_found';
        if ((float) $grossAmount !== (float) $payment->gross_amount) return 'amount_mismatch';

        $this->configure();
        try {
            $verified = $this->verifyWithMidtrans($orderId);
        } catch (\Throwable $e) {
            Log::warning('Midtrans Status API belum dapat memverifikasi transaksi.', ['order_id' => $orderId, 'exception' => $e->getMessage()]);
            return 'unavailable';
        }
        if ((string) ($verified->order_id ?? '') !== $orderId || (float) ($verified->gross_amount ?? 0) !== (float) $payment->gross_amount) {
            return 'amount_mismatch';
        }

        return DB::transaction(function () use ($payment, $payload, $verified): string {
            $lockedPayment = Pembayaran::whereKey($payment->id)->lockForUpdate()->firstOrFail();
            $consultation = Konsultasi::whereKey($lockedPayment->konsultasi_id)->lockForUpdate()->firstOrFail();
            if ($lockedPayment->status === 'lunas') return 'processed';
            if (($lockedPayment->raw_notification['manual_review'] ?? false) === true) return 'duplicate_paid';

            $state = (string) ($verified->transaction_status ?? '');
            $fraud = (string) ($verified->fraud_status ?? '');
            $mapped = match (true) {
                $state === 'settlement' || ($state === 'capture' && $fraud === 'accept') => 'lunas',
                $state === 'capture' && $fraud === 'challenge' => 'pending',
                in_array($state, ['deny', 'failure'], true) => 'gagal',
                $state === 'cancel' => 'dibatalkan',
                $state === 'expire' => 'kedaluwarsa',
                default => 'pending',
            };

            if ($mapped === 'lunas') {
                $otherPaid = Pembayaran::where('konsultasi_id', $consultation->id)->where('id', '!=', $lockedPayment->id)->where('status', 'lunas')->exists();
                if ($otherPaid) {
                    $lockedPayment->update([
                        'payment_type' => $verified->payment_type ?? null,
                        'fraud_status' => $verified->fraud_status ?? null,
                        'transaction_id' => $verified->transaction_id ?? null,
                        'raw_notification' => $payload + ['verified_status' => $state, 'manual_review' => true],
                        'payload_notifikasi' => json_encode($payload + ['verified_status' => $state, 'manual_review' => true]),
                    ]);
                    foreach (User::where('role', 'admin')->where('status_akun', 'aktif')->get() as $admin) {
                        app(NotifikasiService::class)->kirim($admin, 'pembayaran_anomali', 'Perlu Pemeriksaan Pembayaran', "Ada lebih dari satu pembayaran sukses untuk konsultasi #{$consultation->id}. Perlu penanganan manual.", route('admin.profil.edit', ['tab' => 'transaksi']));
                    }
                    return 'duplicate_paid';
                }
            }
            $lockedPayment->update([
                'status' => $mapped,
                'payment_type' => $verified->payment_type ?? null,
                'fraud_status' => $verified->fraud_status ?? null,
                'transaction_id' => $verified->transaction_id ?? null,
                'paid_at' => $mapped === 'lunas' ? now() : $lockedPayment->paid_at,
                'dibayar_pada' => $mapped === 'lunas' ? now() : $lockedPayment->dibayar_pada,
                'expired_at' => $mapped === 'kedaluwarsa' ? now() : $lockedPayment->expired_at,
                'raw_notification' => $payload + ['verified_status' => $state],
                'payload_notifikasi' => json_encode($payload + ['verified_status' => $state]),
            ]);
            if ($mapped === 'lunas' && $consultation->status === 'menunggu_pembayaran') {
                $consultation->update(['status' => 'diajukan']);
                app(NotifikasiService::class)->kirim($consultation->advokat, 'konsultasi_masuk', 'Permintaan Konsultasi Baru', 'Pembayaran konsultasi reguler telah lunas dan permintaan menunggu tanggapan Anda.', route('advokat.dashboard'));
                app(NotifikasiService::class)->kirim($consultation->masyarakat, 'pembayaran_berhasil', 'Pembayaran Berhasil', 'Pembayaran konsultasi Anda telah dikonfirmasi dan permintaan telah diteruskan ke advokat.', route('konsultasi.show', $consultation->id));
            } elseif ($mapped === 'lunas' && $consultation->status === 'dibatalkan') {
                foreach (User::where('role', 'admin')->where('status_akun', 'aktif')->get() as $admin) {
                    app(NotifikasiService::class)->kirim($admin, 'pembayaran_anomali', 'Perlu Pemeriksaan Pembayaran', "Pembayaran konsultasi #{$consultation->id} berhasil setelah konsultasi dibatalkan. Perlu penanganan manual.", route('admin.profil.edit', ['tab' => 'transaksi']));
                }
            }
            return 'processed';
        });
    }

    public function verifyWithMidtrans(string $orderId): object
    {
        return Transaction::status($orderId);
    }

    public function batalkan(Pembayaran $pembayaran): bool
    {
        if ($pembayaran->status !== 'pending') return false;
        $this->configure();
        try {
            Transaction::cancel($pembayaran->order_id);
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
        Config::$serverKey = $serverKey;
        Config::$isProduction = (bool) config('midtrans.is_production', false);
        Config::$isSanitized = (bool) config('midtrans.is_sanitized', true);
        Config::$is3ds = (bool) config('midtrans.is_3ds', true);
    }
}
