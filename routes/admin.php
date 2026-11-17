<?php

use App\Http\Controllers\Admin\ActivityLogController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\PartnerController;
use App\Http\Controllers\Admin\RedemptionController;
use App\Http\Controllers\Admin\RewardController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\WasteCategoryController;
use Illuminate\Support\Facades\Route;

Route::get('/', DashboardController::class)->name('dashboard');

Route::resource('kategori', WasteCategoryController::class)
    ->parameters(['kategori' => 'wasteCategory'])
    ->names('categories')
    ->except(['show']);

Route::resource('mitra', PartnerController::class)
    ->parameters(['mitra' => 'partner'])
    ->names('partners')
    ->except(['show']);

Route::get('pengguna', [UserController::class, 'index'])->name('users.index');
Route::get('pengguna/baru', [UserController::class, 'create'])->name('users.create');
Route::post('pengguna', [UserController::class, 'store'])->name('users.store');
Route::patch('pengguna/{user}/peran', [UserController::class, 'updateRole'])->name('users.role');

Route::resource('reward', RewardController::class)
    ->parameters(['reward' => 'reward'])
    ->names('rewards')
    ->except(['show']);

Route::get('penukaran', [RedemptionController::class, 'index'])->name('redemptions.index');
Route::post('penukaran/{redemption}/penuhi', [RedemptionController::class, 'fulfill'])->name('redemptions.fulfill');
Route::post('penukaran/{redemption}/batalkan', [RedemptionController::class, 'cancel'])->name('redemptions.cancel');

Route::get('aktivitas', [ActivityLogController::class, 'index'])->name('activity.index');
