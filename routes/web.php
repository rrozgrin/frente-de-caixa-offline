<?php

use App\Http\Controllers\ProductController;
use App\Http\Controllers\StockEntryController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::resource('products', ProductController::class)->only(['index', 'create', 'store', 'edit', 'update']);
Route::get('/products/{product}/stock-entries', [StockEntryController::class, 'index'])->name('stock-entries.index');
Route::get('/products/{product}/stock-entries/create', [StockEntryController::class, 'create'])->name('stock-entries.create');
Route::post('/products/{product}/stock-entries', [StockEntryController::class, 'store'])->name('stock-entries.store');
