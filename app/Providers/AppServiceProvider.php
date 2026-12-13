<?php

namespace App\Providers;

use App\Models\PengaturanDokumen;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        View::composer('pdf.*', function ($view) {
            $view->with('kop', PengaturanDokumen::current());
        });
    }
}
