<?php

namespace App\Http\Controllers;

use App\Services\AdvokatDirectoryService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdvokatController extends Controller
{
    public function __construct(
        private readonly AdvokatDirectoryService $directoryService
    ) {}

    /**
     * Menampilkan halaman Direktori Advokat Terverifikasi dengan pencarian & filter lengkap (LAW-14 & LAW-15).
     */
    public function index(Request $request): View
    {
        return view('advokat.index', $this->directoryService->dataDirektori($request));
    }

    /**
     * Menampilkan halaman Detail Profil Advokat Terverifikasi publik (LAW-15 / FR-05).
     */
    public function show(Request $request, int $id): View
    {
        return view('advokat.show', $this->directoryService->dataDetail($id, $request->user()));
    }
}
