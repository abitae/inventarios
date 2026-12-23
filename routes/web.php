<?php

use App\Http\Controllers\AreaController;
use App\Http\Controllers\AssetController;
use App\Http\Controllers\AssetImageController;
use App\Http\Controllers\AssetSpreadsheetController;
use App\Http\Controllers\AssetStatusController;
use App\Http\Controllers\AssetTransferController;
use App\Http\Controllers\BranchController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ResponsibleController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return auth()->check()
        ? redirect()->route('dashboard')
        : redirect()->route('login');
})->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', DashboardController::class)->name('dashboard');

    Route::resource('branches', BranchController::class)->except(['show', 'create', 'edit']);
    Route::redirect('areas', '/branches')->name('areas.index');
    Route::resource('areas', AreaController::class)->except(['index', 'show', 'create', 'edit']);
    Route::resource('responsibles', ResponsibleController::class)->except(['show', 'create', 'edit']);
    Route::get('assets/export', [AssetSpreadsheetController::class, 'export'])->name('assets.export');
    Route::get('assets/import/template', [AssetSpreadsheetController::class, 'template'])->name('assets.import.template');
    Route::post('assets/import', [AssetSpreadsheetController::class, 'import'])->name('assets.import');
    Route::resource('assets', AssetController::class)->except(['destroy', 'create', 'edit']);

    Route::post('assets/{asset}/transfers', [AssetTransferController::class, 'store'])
        ->name('assets.transfers.store');
    Route::post('assets/{asset}/status', [AssetStatusController::class, 'store'])
        ->name('assets.status.store');
    Route::post('assets/{asset}/images', [AssetImageController::class, 'store'])
        ->name('assets.images.store');
    Route::get('assets/{asset}/images/{image}', [AssetImageController::class, 'show'])
        ->scopeBindings()
        ->name('assets.images.show');
    Route::delete('assets/{asset}/images/{image}', [AssetImageController::class, 'destroy'])
        ->scopeBindings()
        ->name('assets.images.destroy');
});

require __DIR__.'/settings.php';
