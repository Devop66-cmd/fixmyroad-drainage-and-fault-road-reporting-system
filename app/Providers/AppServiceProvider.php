<?php

namespace App\Providers;

use App\Support\Portal;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
    }

    public function boot(): void
    {
        View::composer('*', function ($view) {
            try {
                $settings = Portal::settings();
            } catch (\Throwable $e) {
                $settings = ['luganda_enabled' => '0', 'support_toll_free' => '', 'support_city_line' => '', 'support_dispatch_email' => ''];
            }
            if (($settings['luganda_enabled'] ?? '0') !== '1') {
                session(['lang' => 'en']);
            } elseif (in_array(request('lang'), ['en', 'lg'], true)) {
                session(['lang' => request('lang')]);
            }
            $view->with('portalSettings', $settings);
        });
    }
}
