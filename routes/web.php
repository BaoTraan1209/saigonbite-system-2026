<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\DashboardController;

Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
Route::view('/kitchen', 'kitchen.index')
    ->name('kitchen.index');
Route::get('/kitchen/{id}', function ($id) {
    return view('kitchen.details', ['orderId' => $id]);
})->whereNumber('id')->name('kitchen.details');
Route::get('/kitchen/{id}/preparation', function ($id) {
    return view('kitchen.preparation', [
        'orderId' => $id
    ]);
})->whereNumber('id')->name('kitchen.preparation');

Route::view('/deliveries', 'deliveries.index')
    ->name('deliveries.index');
Route::get('/deliveries/{id}', function ($id) {
    return view('deliveries.details', [
        'deliveryId' => $id
    ]);
})->whereNumber('id')->name('deliveries.details');
Route::get('/deliveries/{id}/result', function ($id) {
    return view('deliveries.result', [
        'deliveryId' => $id
    ]);
})->whereNumber('id')->name('deliveries.result');