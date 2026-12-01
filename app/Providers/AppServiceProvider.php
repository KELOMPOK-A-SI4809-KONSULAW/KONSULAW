<?php

namespace App\Providers;

use App\Models\Notifikasi;
use App\Services\NotifikasiService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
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
        View::composer('components.navbar', function ($view) {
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
