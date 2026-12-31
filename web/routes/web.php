<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\MasterController;
use App\Http\Controllers\PurchaseController;
use App\Http\Controllers\StockController;
use App\Http\Controllers\TransactionController;
use Illuminate\Support\Facades\Route;

Route::get('/masuk', [AuthController::class, 'form'])->name('login');
Route::post('/masuk', [AuthController::class, 'login'])->middleware('throttle:10,1')->name('login.submit');

Route::middleware('signed')->group(function () {
    Route::post('/keluar', [AuthController::class, 'logout'])->name('logout');
    Route::get('/akun', [AuthController::class, 'account'])->name('account');
    Route::put('/akun', [AuthController::class, 'password'])->name('account.password');

    Route::get('/', [StockController::class, 'dashboard'])->name('dashboard');
    Route::get('/stok', [StockController::class, 'index'])->name('stock');
    Route::get('/stok/{id}', [StockController::class, 'card'])->whereNumber('id')->name('stock.card');
    Route::get('/laporan', [StockController::class, 'report'])->name('report');
    Route::get('/laporan/stok.csv', [StockController::class, 'stockCsv'])->name('report.stock');
    Route::get('/laporan/pergerakan.csv', [StockController::class, 'movementCsv'])->name('report.movements');

    Route::get('/transaksi', [TransactionController::class, 'index'])->name('trx.index');
    Route::get('/transaksi/baru/{kind}', [TransactionController::class, 'create'])->whereIn('kind', ['masuk', 'keluar', 'transfer'])->name('trx.create');
    Route::post('/transaksi', [TransactionController::class, 'store'])->name('trx.store');
    Route::get('/transaksi/{id}', [TransactionController::class, 'show'])->whereNumber('id')->name('trx.show');

    Route::get('/pembelian', [PurchaseController::class, 'index'])->name('po.index');
    Route::get('/pembelian/baru', [PurchaseController::class, 'create'])->name('po.create');
    Route::post('/pembelian', [PurchaseController::class, 'store'])->name('po.store');
    Route::get('/pembelian/{id}', [PurchaseController::class, 'show'])->whereNumber('id')->name('po.show');
    Route::post('/pembelian/{id}/status/{action}', [PurchaseController::class, 'status'])->whereNumber('id')->whereIn('action', ['order', 'cancel'])->name('po.status');
    Route::post('/pembelian/{id}/terima', [PurchaseController::class, 'receive'])->whereNumber('id')->name('po.receive');

    Route::prefix('data/{type}')->whereIn('type', ['barang', 'gudang', 'supplier', 'pengguna'])->group(function () {
        Route::get('/', [MasterController::class, 'index'])->name('master.index');
        Route::get('/baru', [MasterController::class, 'create'])->name('master.create');
        Route::post('/', [MasterController::class, 'store'])->name('master.store');
        Route::get('/{id}', [MasterController::class, 'edit'])->whereNumber('id')->name('master.edit');
        Route::put('/{id}', [MasterController::class, 'update'])->whereNumber('id')->name('master.update');
    });
});
