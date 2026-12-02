<?php

namespace App\Providers;

use App\Models\CustomerPayment;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\View;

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
        View::composer('layouts.app', function ($view): void {
            $isStaff = Auth::guard('employee')->check() || Auth::guard('owner')->check();
            $onlineOrderNotificationCount = $isStaff
                ? CustomerPayment::query()->needsOnlineOrderNotification()->count()
                : 0;

            $view->with('onlineOrderNotificationCount', $onlineOrderNotificationCount);
        });
    }
}
