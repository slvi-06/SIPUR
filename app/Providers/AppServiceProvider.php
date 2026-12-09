<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Pagination\Paginator;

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
        // Supaya pagination (mis. $spjs->links()) memakai style
        // Bootstrap, bukan default Tailwind (yang icon panahnya
        // tampil mentah/raksasa karena Tailwind CSS tidak dipakai
        // di project ini).
        Paginator::useBootstrap();
    }
}