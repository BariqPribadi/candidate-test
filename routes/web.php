<?php

use App\Http\Controllers\CltLayerController;
use App\Http\Controllers\CltLayupController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\SupplierController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/dashboard', function () {
    return view('dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::get('/suppliers/export', [SupplierController::class, 'export'])->name('suppliers.export');
    Route::get('/suppliers/{supplier}/export', [SupplierController::class, 'exportSingle'])->name('suppliers.export.single');

    Route::get('/layups', [CltLayupController::class, 'index'])->name('layups.index');
    Route::get('/layups/export', [CltLayupController::class, 'export'])->name('layups.export');
    Route::get('/layups/create', [CltLayupController::class, 'createStandalone'])->name('layups.create');
    Route::post('/layups', [CltLayupController::class, 'storeStandalone'])->name('layups.store');

    Route::get('/layers', [CltLayerController::class, 'index'])->name('layers.index');
    Route::get('/layers/export', [CltLayerController::class, 'export'])->name('layers.export');
    Route::get('/layers/create', [CltLayerController::class, 'createStandalone'])->name('layers.create');
    Route::post('/layers', [CltLayerController::class, 'storeStandalone'])->name('layers.store');


    Route::resource('suppliers', SupplierController::class);
    Route::resource('suppliers.layups', CltLayupController::class)->except(['index']);
    Route::resource('suppliers.layups.layers', CltLayerController::class)->except(['index', 'show']);
});


require __DIR__.'/auth.php';
