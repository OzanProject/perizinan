<?php

namespace App\Providers;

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
        \Illuminate\Pagination\Paginator::useBootstrapFive();

        // Share Dinas data per-request without leaking static state across tests
        \Illuminate\Support\Facades\View::composer('*', function ($view) {
            $request = request();
            if (!$request->attributes->has('global_dinas_loaded')) {
                $dinas = null;
                try {
                    $dinas = \App\Models\Dinas::first();
                } catch (\Throwable) {
                }
                $request->attributes->set('global_dinas_loaded', true);
                $request->attributes->set('global_dinas', $dinas);
            }
            $view->with('globalDinas', $request->attributes->get('global_dinas'));
        });
    }
}
