<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if (! $user || $user->status_akun === 'aktif') {
            return $next($request);
        }

        $this->akhiriSesi($request);

        return redirect()->route('login')->withErrors([
            'email' => 'Akun Anda tidak aktif. Silakan hubungi layanan bantuan Konsulaw.',
        ]);
    }

    private function akhiriSesi(Request $request): void
    {
        Auth::logout();
        $session = $request->session();
        $session->invalidate();
        $session->regenerateToken();
    }
}
