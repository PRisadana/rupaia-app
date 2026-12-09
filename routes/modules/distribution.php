<?php

use App\Http\Controllers\Distribution\TransactionController;
use App\Http\Controllers\Distribution\TransactionDownloadController;
use App\Http\Controllers\Distribution\SellerDownloadController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'buyer'])->group(function () {
    Route::get('/transactions', [TransactionController::class, 'index'])->name('transactions.index');
    Route::get('/transactions/{transaction}', [TransactionController::class, 'show'])->name('transactions.show');
    Route::get('/transactions/{transaction}/items/{transactionItem}/download', [TransactionDownloadController::class, 'download'])->name('transactions.items.download');
});

Route::middleware(['auth', 'seller'])->group(function () {
    Route::get('/dashboard/content/{content}/download', [SellerDownloadController::class, 'content'])->withTrashed()->middleware('throttle:30,1')->name('content.download');
    Route::post('/dashboard/folder/{folder}/export', [SellerDownloadController::class, 'requestFolderExport'])->middleware('throttle:10,1')->name('folder.export.request');
    Route::get('/dashboard/folder/{folder}/export/download', [SellerDownloadController::class, 'downloadFolderExport'])->middleware('throttle:10,1')->name('folder.export.download');
});
