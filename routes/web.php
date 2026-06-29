<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DataController;
use App\Http\Controllers\DocumentController;
use App\Http\Controllers\HolderController;
use App\Http\Controllers\PlateRenewalController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\ServiceController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\TaxPaymentController;
use App\Http\Controllers\VehicleController;
use Illuminate\Support\Facades\Route;

Route::get('/login', [AuthController::class, 'login'])->name('login');
Route::post('/login', [AuthController::class, 'authenticate'])->name('login.post');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

Route::middleware('auth')->group(function () {
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard.index');

    Route::resource('vehicles', VehicleController::class)->only(['index', 'store', 'update', 'destroy']);
    Route::resource('holders', HolderController::class)->only(['index', 'store', 'update', 'destroy']);
    Route::resource('tax-payments', TaxPaymentController::class)->only(['index', 'store', 'update', 'destroy']);
    Route::resource('plate-renewals', PlateRenewalController::class)->only(['index', 'store', 'update', 'destroy']);
    Route::resource('documents', DocumentController::class)->parameters(['documents' => 'document'])->only(['index', 'store', 'update', 'destroy']);
    Route::resource('services', ServiceController::class)->parameters(['services' => 'service'])->only(['index', 'store', 'update', 'destroy']);

    Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
    Route::get('/settings', [SettingController::class, 'index'])->name('settings.index');
    Route::put('/settings', [SettingController::class, 'update'])->name('settings.update');

    Route::get('/api/app-data', [DataController::class, 'index'])->name('api.app-data');
});
