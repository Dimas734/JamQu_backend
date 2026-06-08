<?php

use App\Http\Controllers\Api\ProdukController;
use App\Http\Controllers\Api\TransaksiController;
use App\Http\Controllers\Api\DetailTransaksiController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application.
| These routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group.
|
*/

// ==================== PRODUK API ====================
Route::prefix('produk')->name('produk.')->group(function () {
    // GET /api/produk - Menampilkan semua produk
    Route::get('/', [ProdukController::class, 'index'])->name('index');
    
    // POST /api/produk - Menambah produk baru
    Route::post('/', [ProdukController::class, 'store'])->name('store');
    
    // GET /api/produk/{id} - Menampilkan detail produk
    Route::get('/{id}', [ProdukController::class, 'show'])->name('show');
    
    // PUT /api/produk/{id} - Mengupdate produk
    Route::put('/{id}', [ProdukController::class, 'update'])->name('update');
    
    // PATCH /api/produk/{id} - Mengupdate sebagian data produk
    Route::patch('/{id}', [ProdukController::class, 'update'])->name('patch');
    
    // DELETE /api/produk/{id} - Menghapus produk
    Route::delete('/{id}', [ProdukController::class, 'destroy'])->name('destroy');
});

// ==================== TRANSAKSI API ====================
Route::prefix('transaksi')->name('transaksi.')->group(function () {
    // GET /api/transaksi - Menampilkan semua transaksi (dengan relasi user & detail)
    Route::get('/', [TransaksiController::class, 'index'])->name('index');
    
    // POST /api/transaksi - Membuat transaksi baru (dengan items)
    Route::post('/', [TransaksiController::class, 'store'])->name('store');
    
    // GET /api/transaksi/{id} - Menampilkan detail transaksi (dengan relasi)
    Route::get('/{id}', [TransaksiController::class, 'show'])->name('show');
    
    // PUT /api/transaksi/{id} - Mengupdate transaksi (termasuk items)
    Route::put('/{id}', [TransaksiController::class, 'update'])->name('update');
    
    // PATCH /api/transaksi/{id} - Mengupdate status pembayaran
    Route::patch('/{id}/status', [TransaksiController::class, 'updateStatus'])->name('update-status');
    
    // DELETE /api/transaksi/{id} - Menghapus transaksi
    Route::delete('/{id}', [TransaksiController::class, 'destroy'])->name('destroy');
    
    // GET /api/transaksi/user/{userId} - Transaksi berdasarkan user
    Route::get('/user/{userId}', [TransaksiController::class, 'getByUser'])->name('by-user');
    
    // GET /api/transaksi/{id}/invoice - Mendapatkan data invoice
    Route::get('/{id}/invoice', [TransaksiController::class, 'invoice'])->name('invoice');
});

// ==================== DETAIL TRANSAKSI API ====================
Route::prefix('detail-transaksi')->name('detail-transaksi.')->group(function () {
    // GET /api/detail-transaksi - Menampilkan semua detail transaksi
    Route::get('/', [DetailTransaksiController::class, 'index'])->name('index');
    
    // GET /api/detail-transaksi/transaksi/{transaksiId} - Detail berdasarkan transaksi
    Route::get('/transaksi/{transaksiId}', [DetailTransaksiController::class, 'getByTransaksi'])->name('by-transaksi');
    
    // POST /api/detail-transaksi - Menambah detail transaksi
    Route::post('/', [DetailTransaksiController::class, 'store'])->name('store');
    
    // GET /api/detail-transaksi/{id} - Detail satu item
    Route::get('/{id}', [DetailTransaksiController::class, 'show'])->name('show');
    
    // PUT /api/detail-transaksi/{id} - Mengupdate detail transaksi
    Route::put('/{id}', [DetailTransaksiController::class, 'update'])->name('update');
    
    // PATCH /api/detail-transaksi/{id}/jumlah - Update jumlah saja
    Route::patch('/{id}/jumlah', [DetailTransaksiController::class, 'updateJumlah'])->name('update-jumlah');
    
    // DELETE /api/detail-transaksi/{id} - Menghapus detail transaksi
    Route::delete('/{id}', [DetailTransaksiController::class, 'destroy'])->name('destroy');
    
    // POST /api/detail-transaksi/bulk - Menambah banyak detail sekaligus
    Route::post('/bulk', [DetailTransaksiController::class, 'storeBulk'])->name('store-bulk');
});