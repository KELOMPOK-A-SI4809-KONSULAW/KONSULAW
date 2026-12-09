<?php

namespace App\Http\Controllers;

use App\Models\Konsultasi;
use App\Models\Pembayaran;
use App\Services\PembayaranService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use DomainException;

class PembayaranController extends Controller
{
    public function __construct(private readonly PembayaranService $pembayaranService) {}

    public function show(Request $request, int $konsultasiId): View
    {
        $konsultasi = Konsultasi::with(['advokat', 'bidangHukum', 'pembayaran'])->findOrFail($konsultasiId);
        Gate::authorize('bayar', $konsultasi);
        abort_unless($konsultasi->jenis_layanan === 'reguler', 404);

        return view('konsultasi.bayar', [
            'konsultasi' => $konsultasi,
            'pembayaran' => $konsultasi->pembayaran,
        ]);
    }

    public function inisialisasi(Request $request, int $konsultasiId): JsonResponse
    {
        $konsultasi = Konsultasi::findOrFail($konsultasiId);
        Gate::authorize('bayar', $konsultasi);
        try {
            $pembayaran = $this->pembayaranService->buatSnapToken($konsultasi, $request->user());
        } catch (DomainException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        } catch (\Throwable $e) {
            report($e);
            return response()->json(['message' => 'Gateway pembayaran belum dapat membuat transaksi. Periksa konfigurasi sandbox.'], 503);
        }

        return response()->json(['snap_token' => $pembayaran->snap_token, 'order_id' => $pembayaran->order_id, 'payment_id' => $pembayaran->id]);
    }

    public function status(Request $request, int $id): JsonResponse
    {
        $pembayaran = Pembayaran::with('konsultasi')->findOrFail($id);
        Gate::authorize('bayar', $pembayaran->konsultasi);
        return response()->json([
            'status' => $pembayaran->status,
            'consultation_status' => $pembayaran->konsultasi->status,
        ]);
    }

    public function batalkan(Request $request, int $id): JsonResponse
    {
        $pembayaran = Pembayaran::with('konsultasi')->findOrFail($id);
        Gate::authorize('bayar', $pembayaran->konsultasi);
        $cancelled = $this->pembayaranService->batalkan($pembayaran);
        return response()->json(['cancelled' => $cancelled, 'status' => $pembayaran->fresh()->status], $cancelled ? 200 : 409);
    }

    public function webhook(Request $request): JsonResponse
    {
        $result = $this->pembayaranService->prosesNotifikasi($request->all());
        return match ($result) {
            'processed', 'duplicate_paid' => response()->json(['status' => 'success'], 200),
            'not_found' => response()->json(['message' => 'Order pembayaran tidak ditemukan.'], 404),
            'amount_mismatch' => response()->json(['message' => 'Nominal pembayaran tidak cocok.'], 422),
            'unavailable' => response()->json(['message' => 'Status transaksi belum dapat diverifikasi.'], 503),
            default => response()->json(['message' => 'Signature pembayaran tidak valid.'], 403),
        };
    }
}
