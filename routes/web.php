<?php

// All website routes are defined here.
// Public routes = customer website, Admin routes = admin panel.

use App\Http\Controllers\Admin\AuthController as AdminAuthController;
use App\Http\Controllers\Admin\BackupController;
use App\Http\Controllers\Admin\BillingController;
use App\Http\Controllers\Admin\CustomerController as AdminCustomerController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\DeliveryController;
use App\Http\Controllers\Admin\DispatchHistoryController;
use App\Http\Controllers\Admin\NotificationController;
use App\Http\Controllers\Admin\OrderController as AdminOrderController;
use App\Http\Controllers\Admin\ProductController as AdminProductController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\SecurityController;
use App\Http\Controllers\Admin\SettingController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\MonthlyAccountController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\RepeatOrderController;
use App\Http\Controllers\TrackOrderController;
use App\Http\Middleware\EnsureAdminIsActive;
use App\Http\Middleware\LogAdminActions;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Customer website
|--------------------------------------------------------------------------
*/
Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/products', [ProductController::class, 'index'])->name('products.index');
Route::get('/about', [PageController::class, 'about'])->name('about');
Route::get('/contact', [PageController::class, 'contact'])->name('contact');

Route::get('/order', [OrderController::class, 'create'])->name('order.create');
Route::post('/order', [OrderController::class, 'store'])
    ->middleware('throttle:12,1')
    ->name('order.store');
Route::get('/order/success/{orderNumber}', [OrderController::class, 'success'])->name('order.success');

Route::get('/track-order', [TrackOrderController::class, 'index'])->name('track.index');
Route::post('/track-order', [TrackOrderController::class, 'track'])
    ->middleware('throttle:15,1')
    ->name('track.submit');

Route::get('/repeat-order', [RepeatOrderController::class, 'index'])->name('repeat.index');
Route::post('/repeat-order', [RepeatOrderController::class, 'lookup'])
    ->middleware('throttle:15,1')
    ->name('repeat.lookup');
Route::post('/repeat-order/place', [RepeatOrderController::class, 'place'])
    ->middleware('throttle:12,1')
    ->name('repeat.place');

Route::get('/monthly-account', [MonthlyAccountController::class, 'create'])->name('monthly.create');
Route::post('/monthly-account', [MonthlyAccountController::class, 'store'])
    ->middleware('throttle:5,1')
    ->name('monthly.store');

/*
|--------------------------------------------------------------------------
| Admin authentication
|--------------------------------------------------------------------------
*/
Route::prefix('admin')->name('admin.')->group(function () {
    Route::get('/login', [AdminAuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AdminAuthController::class, 'login'])
        ->middleware('throttle:6,1')
        ->name('login.submit');

    Route::post('/logout', [AdminAuthController::class, 'logout'])
        ->middleware('auth:admin')
        ->name('logout');

    /*
    |----------------------------------------------------------------------
    | Everything below requires a signed-in admin
    |----------------------------------------------------------------------
    */
    Route::middleware(['auth:admin', EnsureAdminIsActive::class, LogAdminActions::class])->group(function () {
        Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

        Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications');

        // Orders
        Route::get('/orders', [AdminOrderController::class, 'index'])->name('orders.index');
        Route::get('/orders/{order}', [AdminOrderController::class, 'show'])->name('orders.show');
        Route::get('/orders/{order}/edit', [AdminOrderController::class, 'edit'])->name('orders.edit');
        Route::put('/orders/{order}', [AdminOrderController::class, 'update'])->name('orders.update');
        Route::patch('/orders/{order}/status', [AdminOrderController::class, 'updateStatus'])->name('orders.status');
        Route::post('/orders/{order}/cancel', [AdminOrderController::class, 'cancel'])->name('orders.cancel');
        Route::post('/orders/{order}/payment', [AdminOrderController::class, 'recordPayment'])->name('orders.payment');
        Route::post('/orders/{order}/assign', [AdminOrderController::class, 'assign'])->name('orders.assign');
        Route::post('/orders/{order}/quick-dispatch', [AdminOrderController::class, 'quickDispatch'])->name('orders.quick-dispatch');

        // Customers
        Route::get('/customers', [AdminCustomerController::class, 'index'])->name('customers.index');
        Route::get('/customers/create', [AdminCustomerController::class, 'create'])->name('customers.create');
        Route::post('/customers', [AdminCustomerController::class, 'store'])->name('customers.store');
        Route::get('/customers/{customer}', [AdminCustomerController::class, 'show'])->name('customers.show');
        Route::get('/customers/{customer}/edit', [AdminCustomerController::class, 'edit'])->name('customers.edit');
        Route::put('/customers/{customer}', [AdminCustomerController::class, 'update'])->name('customers.update');
        Route::post('/customers/{customer}/monthly', [AdminCustomerController::class, 'monthlyStatus'])->name('customers.monthly');

        // Products
        Route::get('/products', [AdminProductController::class, 'index'])->name('products.index');
        Route::get('/products/create', [AdminProductController::class, 'create'])->name('products.create');
        Route::post('/products', [AdminProductController::class, 'store'])->name('products.store');
        Route::get('/products/{product}/edit', [AdminProductController::class, 'edit'])->name('products.edit');
        Route::put('/products/{product}', [AdminProductController::class, 'update'])->name('products.update');
        Route::patch('/products/{product}/availability', [AdminProductController::class, 'toggleAvailability'])->name('products.availability');

        // Monthly billing
        Route::get('/billing', [BillingController::class, 'index'])->name('billing.index');
        Route::post('/billing/generate', [BillingController::class, 'generate'])->name('billing.generate');
        Route::get('/billing/invoices/{invoice}', [BillingController::class, 'show'])->name('billing.invoice');
        Route::get('/billing/invoices/{invoice}/print', [BillingController::class, 'print'])->name('billing.invoice.print');
        Route::post('/billing/invoices/{invoice}/payment', [BillingController::class, 'recordPayment'])->name('billing.invoice.payment');
        Route::get('/billing/payments', [BillingController::class, 'payments'])->name('billing.payments');

        // Reports
        Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
        Route::get('/reports/export', [ReportController::class, 'export'])->name('reports.export');

        // Deliveries
        Route::get('/deliveries', [DeliveryController::class, 'index'])->name('deliveries.index');
        Route::get('/deliveries/personnel', [DeliveryController::class, 'personnel'])->name('deliveries.personnel');
        Route::post('/deliveries/personnel', [DeliveryController::class, 'storePersonnel'])->name('deliveries.personnel.store');
        Route::put('/deliveries/personnel/{personnel}', [DeliveryController::class, 'updatePersonnel'])->name('deliveries.personnel.update');
        Route::post('/deliveries/assign', [DeliveryController::class, 'assign'])->name('deliveries.assign');
        Route::patch('/deliveries/{order}/status', [DeliveryController::class, 'updateStatus'])->name('deliveries.status');
        Route::get('/dispatch-history', [DispatchHistoryController::class, 'index'])->name('dispatch-history.index');

        // Security and backup
        Route::get('/security-log', [SecurityController::class, 'index'])->name('security.index');
        Route::get('/backup/download', [BackupController::class, 'download'])
            ->middleware('throttle:3,1')
            ->name('backup.download');

        // Settings
        Route::get('/settings', [SettingController::class, 'index'])->name('settings.index');
        Route::put('/settings', [SettingController::class, 'update'])->name('settings.update');
        Route::get('/settings/account', [SettingController::class, 'account'])->name('settings.account');
        Route::put('/settings/account', [SettingController::class, 'updateAccount'])->name('settings.account.update');
    });
});
