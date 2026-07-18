<?php

use App\Http\Controllers\EsewaController;
use App\Http\Controllers\KhaltiController;
use App\Models\Order;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    // quick demo: create a test order if none exists
    $order = Order::firstOrCreate(
        ['product_name' => 'Test Product'],
        ['subtotal' => 100, 'total' => 100]
    );

    return view('checkout', ['order' => $order]);
});

Route::post('/esewa/initiate', [EsewaController::class, 'initiate'])->name('esewa.initiate');
Route::get('/esewa/success', [EsewaController::class, 'success'])->name('esewa.success');
Route::get('/esewa/failure', [EsewaController::class, 'failure'])->name('esewa.failure');


Route::post('/khalti/initiate', [KhaltiController::class, 'initiate'])->name('khalti.initiate');
Route::get('/khalti/callback', [KhaltiController::class, 'callback'])->name('khalti.callback');
