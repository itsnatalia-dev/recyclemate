<?php

use App\Http\Controllers\Partner\DashboardController;
use App\Http\Controllers\Partner\DepositController;
use App\Http\Controllers\Partner\RecapController;
use Illuminate\Support\Facades\Route;

Route::get('/', DashboardController::class)->name('dashboard');

Route::get('rekap', RecapController::class)->name('recap.index');

Route::get('setoran', [DepositController::class, 'index'])->name('deposits.index');
Route::get('setoran/{deposit}', [DepositController::class, 'show'])->name('deposits.show');
Route::post('setoran/{deposit}/konfirmasi', [DepositController::class, 'confirm'])->name('deposits.confirm');
Route::post('setoran/{deposit}/jemput', [DepositController::class, 'startPickup'])->name('deposits.pickup');
Route::post('setoran/{deposit}/tolak', [DepositController::class, 'reject'])->name('deposits.reject');
Route::post('setoran/{deposit}/verifikasi', [DepositController::class, 'verify'])->name('deposits.verify');
Route::post('setoran/{deposit}/selesai', [DepositController::class, 'complete'])->name('deposits.complete');
