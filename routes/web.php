<?php

use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\CustomerController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\InventoryController;
use App\Http\Controllers\Admin\LandingPageController;
use App\Http\Controllers\Admin\OrderController;
use App\Http\Controllers\Admin\PaymentSettingsController;
use App\Http\Controllers\Admin\ProductController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\SearchController;
use App\Http\Controllers\Admin\SettingsController;
use App\Http\Controllers\Front\CheckoutController;
use App\Http\Controllers\Front\PageController;
use App\Http\Controllers\Front\ShopController;
use App\Http\Middleware\EnsureAdmin;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/admin');

/* ---------------------------------------------------------------- Admin */
Route::prefix('admin')->name('admin.')->group(function () {
    Route::get('login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('login', [AuthController::class, 'login'])->middleware('throttle:10,1')->name('login.post');
    Route::post('logout', [AuthController::class, 'logout'])->name('logout');

    // Admin and order manager
    Route::middleware(EnsureAdmin::class)->group(function () {
        Route::get('/', DashboardController::class)->name('dashboard');

        Route::get('search', SearchController::class)->middleware('throttle:120,1')->name('search');
        Route::get('customers', [CustomerController::class, 'index'])->name('customers.index');
        Route::get('customers/{phone}', [CustomerController::class, 'show'])->name('customers.show');

        Route::get('orders', [OrderController::class, 'index'])->name('orders.index');
        Route::post('orders/bulk', [OrderController::class, 'bulk'])->name('orders.bulk');
        Route::match(['get', 'post'], 'orders/invoices', [OrderController::class, 'invoices'])->name('orders.invoices');
        Route::get('orders/{order}', [OrderController::class, 'show'])->name('orders.show');
        Route::post('orders/{order}/status', [OrderController::class, 'updateStatus'])->name('orders.status');
        Route::post('orders/{order}/courier', [OrderController::class, 'updateCourier'])->name('orders.courier');
        Route::post('orders/{order}/book', [OrderController::class, 'book'])->name('orders.book');
        Route::post('orders/{order}/sync', [OrderController::class, 'sync'])->name('orders.sync');
        Route::post('orders/{order}/refund', [OrderController::class, 'refund'])->name('orders.refund');
        Route::post('orders/{order}/resend', [OrderController::class, 'resend'])->name('orders.resend');

        Route::get('inventory', [InventoryController::class, 'index'])->name('inventory.index');
        Route::get('inventory/movements', [InventoryController::class, 'movements'])->name('inventory.movements');
        Route::post('inventory/{variant}', [InventoryController::class, 'update'])->name('inventory.update');
    });

    // Admin only
    Route::middleware(EnsureAdmin::class.':admin')->group(function () {
        Route::post('products/bulk', [ProductController::class, 'bulk'])->name('products.bulk');
        Route::post('products/{product}/duplicate', [ProductController::class, 'duplicate'])->name('products.duplicate');
        Route::resource('products', ProductController::class)->except('show');
        Route::resource('categories', CategoryController::class)->only(['index', 'store', 'update', 'destroy']);

        Route::get('inventory-export/stock', [InventoryController::class, 'exportStock'])->name('inventory.export');
        Route::get('inventory-export/movements', [InventoryController::class, 'exportMovements'])->name('inventory.movements.export');

        Route::resource('pages', LandingPageController::class)->except('show');
        Route::post('pages/{page}/duplicate', [LandingPageController::class, 'duplicate'])->name('pages.duplicate');
        Route::post('pages/{page}/toggle', [LandingPageController::class, 'toggle'])->name('pages.toggle');

        Route::get('reports', ReportController::class)->name('reports');
        Route::post('reports/expenses', [ReportController::class, 'storeExpense'])->name('reports.expenses.store');
        Route::delete('reports/expenses/{expense}', [ReportController::class, 'destroyExpense'])->name('reports.expenses.destroy');
        Route::post('reports/return-charge', [ReportController::class, 'returnCharge'])->name('reports.return-charge');

        Route::get('payments', [PaymentSettingsController::class, 'edit'])->name('payments.edit');
        Route::post('payments', [PaymentSettingsController::class, 'update'])->name('payments.update');

        Route::get('settings', [SettingsController::class, 'edit'])->name('settings.edit');
        Route::post('settings', [SettingsController::class, 'update'])->name('settings.update');
        Route::post('settings/areas', [SettingsController::class, 'storeArea'])->name('settings.areas.store');
        Route::delete('settings/areas/{area}', [SettingsController::class, 'destroyArea'])->name('settings.areas.destroy');
    });
});

/* ------------------------------------------------------ Public / customer */
Route::get('thank-you/{order:number}', [CheckoutController::class, 'thankYou'])->name('thankyou');
Route::get('shop', [ShopController::class, 'index'])->name('shop');
Route::get('category/{category:slug}', [ShopController::class, 'index'])->name('shop.category');
Route::get('download/{token}', [CheckoutController::class, 'download'])->name('download');

// Keep these last: {page:slug} matches any single segment.
Route::post('{page:slug}/order', [CheckoutController::class, 'store'])->middleware('throttle:10,1')->name('checkout');
Route::get('{page:slug}', [PageController::class, 'show'])->name('page.show');
