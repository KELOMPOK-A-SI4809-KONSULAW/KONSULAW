<?php

namespace App\Providers;

use App\Models\Konsultasi;
use App\Models\Notifikasi;
use App\Policies\KonsultasiPolicy;
use App\Services\NotifikasiService;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        if (
            config('app.force_https')
            || (app()->environment('production') && str_starts_with((string) config('app.url'), 'https://'))
        ) {
            URL::forceScheme('https');
        }

        Gate::policy(Konsultasi::class, KonsultasiPolicy::class);

        RateLimiter::for('laporan', function (Request $request) {
            return Limit::perHour(10)->by($request->user()?->id ?: $request->ip());
        });

        View::composer(['components.navbar', 'layouts.warga', 'layouts.advokat', 'layouts.admin'], function ($view) {
            if (! Auth::check() || ! Schema::hasTable('notifikasi')) {
                $view->with([
                    'unreadNotifikasiCount' => 0,
                    'recentNotifikasi'      => collect(),
                ]);

                return;
            }

            $user = Auth::user();
            $service = app(NotifikasiService::class);

            $view->with([
                'unreadNotifikasiCount' => $service->jumlahBelumDibaca($user),
                'recentNotifikasi'      => Notifikasi::where('user_id', $user->id)
                    ->latest('created_at')
                    ->take(5)
                    ->get(),
            ]);
        });
    }
}
