<?php

namespace App\Http\Controllers;

use App\Services\AdvokatDirectoryService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __construct(
        private readonly AdvokatDirectoryService $directoryService
    ) {}

    /**
     * Menampilkan halaman beranda utama Konsulaw (Direktori Advokat Terverifikasi + Filter Kasus).
     */
    public function index(Request $request): View
    {
        return view('welcome', $this->directoryService->dataBeranda($request));
    }
}
