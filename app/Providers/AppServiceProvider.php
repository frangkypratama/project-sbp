<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Log;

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
        Paginator::defaultView('vendor.pagination.coreui');

        $this->warnIfDebugEnabledInProduction();
    }

    /**
     * APP_DEBUG=true di production membocorkan stack trace (termasuk query SQL) ke user
     * lewat halaman error. Ini biasanya kejadian karena .env produksi dibuat dari copy
     * .env.example mentah-mentah tanpa diubah. Cukup dicatat ke log, jangan sampai crash
     * aplikasi supaya tidak menambah insiden baru gara-gara salah konfigurasi ini.
     */
    private function warnIfDebugEnabledInProduction(): void
    {
        if (config('app.env') === 'production' && config('app.debug')) {
            Log::warning('APP_DEBUG aktif di environment production. Stack trace error bisa terekspos ke user — segera set APP_DEBUG=false di .env.');
        }
    }
}
