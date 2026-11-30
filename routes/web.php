<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    if (! auth()->check()) {
        return redirect()->route('login');
    }

    return match (auth()->user()->role) {
        'admin' => redirect()->route('admin.operations'),
        'customer' => redirect()->route('order.start'),
        'manager' => redirect()->route('manager.dashboard'),
        'kitchen' => redirect()->route('kitchen.index'),
        'delivery' => redirect()->route('deliveries.index'),
        default => abort(403),
    };
})->name('dashboard');

Route::get('/login', [AuthController::class, 'create'])->name('login');
Route::post('/login', [AuthController::class, 'store'])->middleware('throttle:5,1')->name('login.store');
Route::post('/logout', [AuthController::class, 'destroy'])->middleware('auth')->name('logout');

Route::middleware(['auth', 'role:customer'])->group(function () {
    Route::view('/order', 'start')->name('order.start');
    Route::view('/order/menu', 'menu')->name('order.menu');
    Route::view('/order/checkout', 'checkout')->name('order.checkout');
    Route::view('/order/review', 'review')->name('order.review');
    Route::view('/order/success', 'success')->name('order.success');
});

Route::middleware(['auth', 'role:admin'])->group(function () {
    Route::view('/admin/catalog', 'admin.dashboard')->name('admin.dashboard');
    Route::view('/admin/catalog/brands', 'admin.brands.index')->name('admin.brands.index');
    Route::view('/admin/catalog/brands/create', 'admin.brands.form')->name('admin.brands.create');
    Route::view('/admin/catalog/brands/{brand}/edit', 'admin.brands.form')->name('admin.brands.edit');
    Route::view('/admin/catalog/items', 'admin.items.index')->name('admin.items.index');
});

Route::middleware(['auth', 'role:manager'])->group(function () {
    Route::get('/manager', [DashboardController::class, 'index'])->name('manager.dashboard');
});

Route::middleware(['auth', 'role:admin'])->group(function () {
    Route::get('/admin/operations', [DashboardController::class, 'index'])->name('admin.operations');
});

Route::middleware(['auth', 'role:admin,kitchen'])->group(function () {
    Route::view('/kitchen', 'kitchen.index')->name('kitchen.index');
    Route::get('/kitchen/{id}', fn ($id) => view('kitchen.details', ['orderId' => $id]))
        ->whereNumber('id')->name('kitchen.details');
    Route::get('/kitchen/{id}/preparation', fn ($id) => view('kitchen.preparation', ['orderId' => $id]))
        ->whereNumber('id')->name('kitchen.preparation');
});

Route::middleware(['auth', 'role:admin,delivery'])->group(function () {
    Route::view('/deliveries', 'deliveries.index')->name('deliveries.index');
    Route::get('/deliveries/{id}', fn ($id) => view('deliveries.details', ['deliveryId' => $id]))
        ->whereNumber('id')->name('deliveries.details');
    Route::get('/deliveries/{id}/result', fn ($id) => view('deliveries.result', ['deliveryId' => $id]))
        ->whereNumber('id')->name('deliveries.result');
});
