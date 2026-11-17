<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DepositController;
use App\Http\Controllers\GuideController;
use App\Http\Controllers\HistoryController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PartnerDirectoryController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RedemptionController;
use App\Http\Controllers\RewardController;
use App\Http\Controllers\WasteItemController;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');

Route::get('/panduan', [GuideController::class, 'index'])->name('guide.index');
Route::get('/panduan/{category}', [GuideController::class, 'show'])->name('guide.show');
Route::get('/mitra', [PartnerDirectoryController::class, 'index'])->name('partners.index');

Route::middleware(['auth', 'role:user'])->group(function () {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');

    Route::resource('sampah-saya', WasteItemController::class)
        ->parameters(['sampah-saya' => 'wasteItem'])
        ->names('waste-items')
        ->except(['show']);

    Route::get('setoran', [DepositController::class, 'index'])->name('deposits.index');
    Route::get('setoran/baru', [DepositController::class, 'create'])->name('deposits.create');
    Route::post('setoran', [DepositController::class, 'store'])->name('deposits.store');
    Route::get('setoran/{deposit}', [DepositController::class, 'show'])->name('deposits.show');
    Route::post('setoran/{deposit}/batal', [DepositController::class, 'cancel'])->name('deposits.cancel');

    Route::get('riwayat', [HistoryController::class, 'index'])->name('history.index');
    Route::get('riwayat/poin', [HistoryController::class, 'points'])->name('history.points');

    Route::get('reward', [RewardController::class, 'index'])->name('rewards.index');
    Route::get('reward/penukaran', [RedemptionController::class, 'index'])->name('redemptions.index');
    Route::post('reward/{reward}/tukar', [RedemptionController::class, 'store'])->name('redemptions.store');
    Route::post('reward/penukaran/{redemption}/batal', [RedemptionController::class, 'cancel'])->name('redemptions.cancel');
});

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::get('/notifikasi', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifikasi/baca-semua', [NotificationController::class, 'readAll'])->name('notifications.read-all');
    Route::post('/notifikasi/{notification}/baca', [NotificationController::class, 'read'])->name('notifications.read');
});

Route::middleware(['auth', 'role:partner'])
    ->prefix('partner')
    ->name('partner.')
    ->group(base_path('routes/partner.php'));

Route::middleware(['auth', 'role:admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(base_path('routes/admin.php'));

require __DIR__.'/auth.php';
