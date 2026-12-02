<?php

namespace App\Http\Controllers;

use App\Models\Konsultasi;
use App\Models\Pembayaran;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;
use App\Services\NotifikasiService;
use Midtrans\Config;
use Midtrans\Snap;

class PembayaranController extends Controller
{
    public function __construct(private readonly NotifikasiService $notifikasiService) {}
    /**
     * Inisialisasi Snap Token untuk pembayaran Midtrans (B3.1 s.d. B3.4).
     */
    public function inisialisasi(Request $request, int $konsultasiId): JsonResponse|RedirectResponse
    {
        $user = $request->user();
        $konsultasi = Konsultasi::with(['advokat.profilAdvokat', 'pembayaran'])->findOrFail($konsultasiId);

        if ($user->id !== $konsultasi->masyarakat_id) {
            abort(403, 'Akses ditolak.');
        }

        if ($konsultasi->status !== 'menunggu_pembayaran') {
            return back()->with('error', 'Konsultasi ini tidak dalam status menunggu pembayaran.');
        }

        if ($konsultasi->jenis_layanan !== 'reguler' || (int) $konsultasi->tarif <= 0) {
            abort(422, 'Pembayaran hanya tersedia untuk konsultasi reguler dengan tarif yang valid.');
        }

        $pembayaran = $konsultasi->pembayaran;
        if (! $pembayaran || $pembayaran->status !== 'pending') {
            $pembayaran = Pembayaran::create([
                'konsultasi_id' => $konsultasi->id,
                'order_id'      => 'KSL-' . $konsultasi->id . '-' . bin2hex(random_bytes(6)),
                'jumlah'        => $konsultasi->tarif,
                'gross_amount'  => $konsultasi->tarif,
                'status'        => 'pending',
            ]);
        }

        // Jika sudah ada token yang valid, gunakan token tersebut
        if ($pembayaran->snap_token) {
            if ($request->wantsJson()) {
                return response()->json(['snap_token' => $pembayaran->snap_token]);
            }
            return back();
        }

        try {
            Config::$serverKey    = config('midtrans.server_key');
            Config::$isProduction = (bool) config('midtrans.is_production', false);
            Config::$isSanitized  = (bool) config('midtrans.is_sanitized', true);
            Config::$is3ds        = (bool) config('midtrans.is_3ds', true);

            $params = [
                'transaction_details' => [
                    'order_id'     => $pembayaran->order_id,
                    'gross_amount' => (int) $pembayaran->gross_amount,
                ],
                'customer_details' => [
                    'first_name' => $user->nama ?? $user->name,
                    'email'      => $user->email,
                    'phone'      => $user->no_hp ?? '081234567890',
                ],
                'item_details' => [[
                    'id'       => 'KONSUL-' . $konsultasi->id,
                    'price'    => (int) $pembayaran->gross_amount,
                    'quantity' => 1,
                    'name'     => 'Konsultasi: ' . mb_substr($konsultasi->judul, 0, 45),
                ]],
                'expiry' => [
                    'unit'     => 'hours',
                    'duration' => 24,
                ],
            ];

            $snapToken = Snap::getSnapToken($params);
            $pembayaran->update(['snap_token' => $snapToken]);

            if ($request->wantsJson()) {
                return response()->json(['snap_token' => $snapToken]);
            }
            return back();
        } catch (\Throwable $e) {
            Log::warning('Midtrans Snap Exception: ' . $e->getMessage());
            return response()->json(['message' => 'Gateway pembayaran belum dapat membuat transaksi. Periksa konfigurasi sandbox.'], 503);
        }
    }

    /**
     * Simulasi Pembayaran Sandbox Sukses (B3.4 Cadangan Demo).
     * Sangat berguna untuk pengujian lokal saat webhook belum tersambung ke publik.
     */
    public function simulasiSukses(Request $request, int $konsultasiId): RedirectResponse
    {
        $user = $request->user();
        $konsultasi = Konsultasi::with('pembayaran', 'advokat')->findOrFail($konsultasiId);

        if ($user->id !== $konsultasi->masyarakat_id && $user->role !== 'admin') {
            abort(403, 'Akses tidak diizinkan.');
        }

        if ($konsultasi->status !== 'menunggu_pembayaran') {
            return back()->with('error', 'Konsultasi ini tidak dalam antrean pembayaran.');
        }

        $pembayaran = $konsultasi->pembayarans()->where('status', 'pending')->latest('id')->first() ?? Pembayaran::create([
            'konsultasi_id' => $konsultasi->id,
            'order_id'      => 'KSL-' . $konsultasi->id . '-' . bin2hex(random_bytes(6)),
            'jumlah'        => $konsultasi->tarif,
            'gross_amount'  => $konsultasi->tarif,
            'status'        => 'pending',
        ]);

        $pembayaran->update([
            'status'             => 'lunas',
            'metode'             => 'qris_sandbox',
            'transaction_id'     => 'TRX-SIM-' . strtoupper(bin2hex(random_bytes(6))),
            'dibayar_pada'       => now(),
            'paid_at'            => now(),
            'raw_notification'   => ['simulasi' => true, 'timestamp' => now()->toIso8601String()],
            'payload_notifikasi' => json_encode(['simulasi' => true, 'timestamp' => now()->toIso8601String()]),
        ]);

        $konsultasi->update(['status' => 'diajukan']);

        return redirect()->route('konsultasi.chat', $konsultasi->id)
            ->with('success', 'Pembayaran sandbox terkonfirmasi. Permintaan Anda telah diteruskan ke advokat.');
    }

    /**
     * Webhook Notifikasi Midtrans Server-to-Server (B3.3, B3.4).
     * Endpoint: POST /midtrans/notification (Exempt CSRF).
     */
    public function webhook(Request $request): JsonResponse
    {
        $payload = $request->all();

        $orderId     = $payload['order_id'] ?? null;
        $statusCode  = $payload['status_code'] ?? null;
        $grossAmount = $payload['gross_amount'] ?? null;
        $signature   = $payload['signature_key'] ?? null;

        if (! $orderId || ! $statusCode || ! $grossAmount || ! $signature) {
            return response()->json(['message' => 'Payload tidak lengkap.'], 400);
        }

        // Verifikasi Signature Key (B3.3)
        $serverKey = config('midtrans.server_key');
        $validSignature = hash('sha512', $orderId . $statusCode . $grossAmount . $serverKey);

        if (! hash_equals($validSignature, (string) $signature)) {
            Log::warning("Midtrans Webhook: Signature tidak cocok untuk order {$orderId}");
            return response()->json(['message' => 'Invalid signature key.'], 403);
        }

        $pembayaran = Pembayaran::with('konsultasi')->where('order_id', $orderId)->first();
        if (! $pembayaran) {
            return response()->json(['message' => 'Order pembayaran tidak ditemukan.'], 404);
        }

        if ((int) round((float) $grossAmount) !== (int) $pembayaran->gross_amount) {
            Log::warning("Midtrans Webhook: Nominal tidak cocok untuk order {$orderId}");
            return response()->json(['message' => 'Nominal pembayaran tidak cocok.'], 422);
        }

        // Status API Midtrans menjadi sumber akhir setelah signature valid.
        try {
            Config::$serverKey = config('midtrans.server_key');
            Config::$isProduction = (bool) config('midtrans.is_production', false);
            $verified = \Midtrans\Transaction::status($orderId);
            $payload['transaction_status'] = $verified->transaction_status ?? $payload['transaction_status'] ?? '';
            $payload['fraud_status'] = $verified->fraud_status ?? $payload['fraud_status'] ?? null;
            $payload['payment_type'] = $verified->payment_type ?? $payload['payment_type'] ?? null;
            $payload['transaction_id'] = $verified->transaction_id ?? $payload['transaction_id'] ?? null;
            if ((int) round((float) ($verified->gross_amount ?? 0)) !== (int) $pembayaran->gross_amount) {
                return response()->json(['message' => 'Nominal Status API tidak cocok.'], 422);
            }
        } catch (\Throwable $e) {
            Log::warning('Midtrans Status API Exception: ' . $e->getMessage());
            return response()->json(['message' => 'Status transaksi belum dapat diverifikasi.'], 503);
        }

        if ($pembayaran->status === 'lunas') {
            return response()->json(['message' => 'Transaksi sudah diproses sebelumnya.'], 200);
        }

        $transactionStatus = $payload['transaction_status'] ?? '';
        $fraudStatus       = $payload['fraud_status'] ?? 'accept';
        $paymentType       = $payload['payment_type'] ?? null;

        if ($transactionStatus === 'capture' || $transactionStatus === 'settlement') {
            if ($fraudStatus === 'accept') {
                DB::transaction(function () use ($pembayaran, $payload, $paymentType, $fraudStatus) {
                    $lockedPayment = Pembayaran::whereKey($pembayaran->id)->lockForUpdate()->firstOrFail();
                    $konsultasi = Konsultasi::whereKey($lockedPayment->konsultasi_id)->lockForUpdate()->firstOrFail();
                    if ($lockedPayment->status === 'lunas') return;
                    $lunasLain = Pembayaran::where('konsultasi_id', $konsultasi->id)
                        ->where('id', '!=', $lockedPayment->id)->where('status', 'lunas')->exists();
                    if ($lunasLain) {
                        $lockedPayment->update(['status' => 'gagal', 'raw_notification' => $payload, 'payload_notifikasi' => json_encode($payload)]);
                        foreach (\App\Models\User::where('role', 'admin')->where('status_akun', 'aktif')->get() as $admin) {
                            $this->notifikasiService->kirim($admin, 'pembayaran_anomali', 'Perlu Pemeriksaan Pembayaran', "Ada pembayaran lebih dari satu yang berhasil untuk konsultasi #{$konsultasi->id}.", route('admin.profil.edit', ['tab' => 'transaksi']));
                        }
                        return;
                    }
                    $lockedPayment->update([
                    'status'             => 'lunas',
                    'gross_amount'       => $lockedPayment->gross_amount,
                    'payment_type'       => $paymentType,
                    'fraud_status'       => $fraudStatus,
                    'transaction_id'     => $payload['transaction_id'] ?? null,
                    'dibayar_pada'       => now(),
                    'paid_at'            => now(),
                    'raw_notification'   => $payload,
                    'payload_notifikasi' => json_encode($payload),
                ]);
                    if ($konsultasi->status === 'menunggu_pembayaran') {
                        $konsultasi->update(['status' => 'diajukan']);
                        $this->notifikasiService->kirim($konsultasi->advokat, 'konsultasi_masuk', 'Permintaan Konsultasi Baru', 'Pembayaran konsultasi reguler telah lunas dan permintaan menunggu tanggapan Anda.', route('advokat.dashboard'));
                        $this->notifikasiService->kirim($konsultasi->masyarakat, 'pembayaran_berhasil', 'Pembayaran Berhasil', 'Pembayaran konsultasi Anda telah dikonfirmasi dan permintaan telah diteruskan ke advokat.', route('konsultasi.show', $konsultasi->id));
                    } elseif ($konsultasi->status === 'dibatalkan') {
                        foreach (\App\Models\User::where('role', 'admin')->where('status_akun', 'aktif')->get() as $admin) {
                            $this->notifikasiService->kirim($admin, 'pembayaran_anomali', 'Perlu Pemeriksaan Pembayaran', "Pembayaran konsultasi #{$konsultasi->id} berhasil setelah konsultasi dibatalkan. Perlu penanganan manual.", route('admin.profil.edit', ['tab' => 'transaksi']));
                        }
                    }
                });
            }
        } elseif (in_array($transactionStatus, ['cancel', 'deny', 'expire'])) {
            if (! in_array($pembayaran->status, ['lunas', 'kedaluwarsa', 'dibatalkan', 'gagal'], true)) $pembayaran->update([
                'status'             => $transactionStatus === 'expire' ? 'kedaluwarsa' : ($transactionStatus === 'deny' ? 'gagal' : 'dibatalkan'),
                'expired_at'         => $transactionStatus === 'expire' ? now() : null,
                'payment_type'       => $paymentType,
                'fraud_status'       => $fraudStatus,
                'raw_notification'   => $payload,
                'payload_notifikasi' => json_encode($payload),
            ]);

        }

        return response()->json(['status' => 'success'], 200);
    }
}
