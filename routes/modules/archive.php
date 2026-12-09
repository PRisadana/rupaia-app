<?php

use App\Http\Controllers\Archive\AdminPurgeSettingController;
use App\Http\Controllers\Archive\ArchivedContentController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'seller'])->group(function () {
    Route::get('/dashboard/content/archive', [ArchivedContentController::class, 'index'])->name('archive.index');
    Route::post('/dashboard/content/{content}/restore', [ArchivedContentController::class, 'restore'])->whereNumber('content')->name('content.restore');
    Route::delete('/dashboard/content/{content}/force', [ArchivedContentController::class, 'forceDestroy'])->whereNumber('content')->name('content.force-delete');
});

Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/settings/purge', [AdminPurgeSettingController::class, 'edit'])->name('setting.purge.edit');
    Route::patch('/settings/purge', [AdminPurgeSettingController::class, 'update'])->name('setting.purge.update');
});
