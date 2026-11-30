<?php

use App\Http\Controllers\Api\CatalogController;
use App\Http\Controllers\Api\CustomerAddressController;
use App\Http\Controllers\Api\DeliveryController;
use App\Http\Controllers\Api\HubController;
use App\Http\Controllers\Api\KitchenController;
use App\Http\Controllers\Api\KitchenStaffController;
use App\Http\Controllers\Api\OrderController;
use App\Http\Controllers\Api\ReportController;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth'])->group(function () {
    Route::middleware('role:admin,customer,manager')->group(function () {
        Route::get('/hubs', [HubController::class, 'index']);
        Route::get('/hubs/{hub}', [HubController::class, 'show']);
        Route::get('/brands', [CatalogController::class, 'index']);
        Route::get('/brands/{brand}/items', [CatalogController::class, 'items']);
        Route::get('/brands/{brand}', [CatalogController::class, 'show']);
        Route::get('/menu-items', [CatalogController::class, 'menuItems']);
        Route::get('/orders/{order}', [OrderController::class, 'show']);
    });

    Route::middleware('role:admin')->group(function () {
        Route::get('/kitchen/staff', [KitchenStaffController::class, 'index']);
        Route::patch('/kitchen/staff/{user}', [KitchenStaffController::class, 'update']);
        Route::post('/hubs', [HubController::class, 'store']);
        Route::put('/hubs/{hub}', [HubController::class, 'update']);
        Route::put('/hubs/{hub}/brands', [HubController::class, 'syncBrands']);
        Route::patch('/hubs/{hub}/status', [HubController::class, 'changeStatus']);
        Route::post('/brands', [CatalogController::class, 'store']);
        Route::put('/brands/{brand}', [CatalogController::class, 'update']);
        Route::delete('/brands/{brand}', [CatalogController::class, 'destroy']);
        Route::post('/menu-items', [CatalogController::class, 'storeItem']);
        Route::put('/menu-items/{menuItem}', [CatalogController::class, 'updateItem']);
        Route::delete('/menu-items/{menuItem}', [CatalogController::class, 'deleteItem']);
        Route::get('/orders', [OrderController::class, 'index']);
    });

    Route::middleware('role:admin,kitchen')->group(function () {
        Route::get('/kitchen/orders', [KitchenController::class, 'index']);
        Route::patch('/kitchen/orders/{order}/status', [KitchenController::class, 'updateStatus']);
    });

    Route::middleware('role:admin,delivery')->group(function () {
        Route::get('/deliveries', [DeliveryController::class, 'index']);
        Route::get('/deliveries/{delivery}', [DeliveryController::class, 'show']);
        Route::patch('/deliveries/{delivery}/status', [DeliveryController::class, 'updateStatus']);
    });

    Route::middleware('role:customer')->group(function () {
        Route::get('/customers/me/addresses', [CustomerAddressController::class, 'index']);
        Route::post('/customers/me/addresses', [CustomerAddressController::class, 'store']);
        Route::post('/orders/preview', [OrderController::class, 'preview']);
        Route::post('/orders', [OrderController::class, 'store']);
    });

    Route::middleware('role:admin,manager')->group(function () {
        Route::get('/reports/summary', [ReportController::class, 'summary']);
    });
});
