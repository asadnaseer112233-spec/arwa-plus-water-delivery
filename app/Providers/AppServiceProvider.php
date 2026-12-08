<?php

namespace App\Providers;

use App\Models\Customer;
use App\Models\Order;
use App\Models\Setting;
use Illuminate\Pagination\Paginator;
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
        // Match Laravel's pagination links to the Bootstrap 5 styles used
        // on both the customer website and the admin panel.
        Paginator::useBootstrapFive();

        // Share common data with the admin layout.
        // This runs whenever layouts.admin view is rendered.
        View::composer('layouts.admin', function ($view) {
            $view->with([
                'pendingOrderCount' => Order::where('status', Order::STATUS_PENDING)->count(),
                'pendingMonthlyCount' => Customer::where('monthly_status', 'pending')->count(),
                'navBusiness' => Setting::business(),
            ]);
        });
    }
}
