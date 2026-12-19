<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Pembayaran;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class TransaksiController extends Controller
{
    private const PER_HALAMAN = 15;

    private const DAFTAR_STATUS = [
        'pending',
        'lunas',
        'gagal',
        'kedaluwarsa',
        'dibatalkan',
    ];

    /**
     * Menampilkan daftar riwayat pembayaran Midtrans untuk Admin (murni Read-Only / LAW-30).
     */
    public function index(Request $request): View
    {
        if (! Schema::hasTable('pembayaran')) {
            return view('admin.transaksi.index', $this->dataKosong());
        }

        $statusAktif = $this->normalisasiStatus($request->input('status'));
        $kataKunci = trim((string) $request->input('q', ''));

        $query = Pembayaran::query()->with([
            'konsultasi.masyarakat',
            'konsultasi.advokat',
            'konsultasi.bidangHukum',
        ]);

        $this->terapkanFilter($query, $statusAktif, $kataKunci);

        $transaksiList = $query->latest('id')->paginate(self::PER_HALAMAN);
        $transaksiList->withQueryString();

        return view('admin.transaksi.index', array_merge($this->hitungStatistik(), [
            'tabelSiap'     => true,
            'transaksiList' => $transaksiList,
            'statusAktif'   => $statusAktif,
            'kataKunci'     => $kataKunci,
            'daftarStatus'  => self::DAFTAR_STATUS,
        ]));
    }

    private function normalisasiStatus(mixed $status): string
    {
        $nilai = trim((string) $status);

        return in_array($nilai, self::DAFTAR_STATUS, true) ? $nilai : 'semua';
    }

    private function terapkanFilter(Builder $query, string $statusAktif, string $kataKunci): void
    {
        if ($statusAktif !== 'semua') {
            $query->where('status', $statusAktif);
        }

        if ($kataKunci === '') {
            return;
        }

        $pola = '%' . $kataKunci . '%';
        $query->where(function (Builder $sub) use ($pola) {
            $sub->where('order_id', 'like', $pola);
            $sub->orWhere('transaction_id', 'like', $pola);
            $sub->orWhere('payment_type', 'like', $pola);
            $sub->orWhere('metode', 'like', $pola);
            $sub->orWhereHas('konsultasi.masyarakat', function (Builder $userQuery) use ($pola) {
                $userQuery->where('nama', 'like', $pola);
            });
            $sub->orWhereHas('konsultasi.advokat', function (Builder $advQuery) use ($pola) {
                $advQuery->where('nama', 'like', $pola);
            });
        });
    }

    /**
     * @return array<string, int>
     */
    private function hitungStatistik(): array
    {
        $totalTransaksi = Pembayaran::count();
        $totalLunas = Pembayaran::where('status', 'lunas')->count();
        $totalMenunggu = Pembayaran::where('status', 'pending')->count();
        $totalNominalLunas = (int) Pembayaran::where('status', 'lunas')
            ->selectRaw('COALESCE(SUM(CASE WHEN gross_amount > 0 THEN gross_amount ELSE jumlah END), 0) as total')
            ->value('total');

        return [
            'totalTransaksi'    => $totalTransaksi,
            'totalLunas'        => $totalLunas,
            'totalMenunggu'     => $totalMenunggu,
            'totalNominalLunas' => $totalNominalLunas,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function dataKosong(): array
    {
        return [
            'tabelSiap'         => false,
            'transaksiList'     => new LengthAwarePaginator([], 0, self::PER_HALAMAN),
            'statusAktif'       => 'semua',
            'kataKunci'         => '',
            'daftarStatus'      => self::DAFTAR_STATUS,
            'totalTransaksi'    => 0,
            'totalLunas'        => 0,
            'totalMenunggu'     => 0,
            'totalNominalLunas' => 0,
        ];
    }
}
