<?php

use App\Enums\Permission;
use App\Http\Controllers\AreaController;
use App\Http\Controllers\AssetController;
use App\Http\Controllers\AssetImageController;
use App\Http\Controllers\AssetLabelController;
use App\Http\Controllers\AssetSpreadsheetController;
use App\Http\Controllers\AssetStatusController;
use App\Http\Controllers\AssetTransferController;
use App\Http\Controllers\BranchController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\CustodyDocumentController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\InventoryCountController;
use App\Http\Controllers\InventoryCountItemController;
use App\Http\Controllers\MovementReportController;
use App\Http\Controllers\ResponsibleController;
use App\Http\Controllers\UserAccessLinkController;
use App\Http\Controllers\UserController;
use Illuminate\Auth\Middleware\Authorize;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return auth()->check()
        ? redirect()->route('dashboard')
        : redirect()->route('login');
})->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', DashboardController::class)->name('dashboard');

    Route::get('branches', [BranchController::class, 'index'])->name('branches.index');
    Route::redirect('areas', '/branches')->name('areas.index');
    Route::get('categories', [CategoryController::class, 'index'])->name('categories.index');
    Route::get('responsibles', [ResponsibleController::class, 'index'])->name('responsibles.index');
    Route::get('responsibles/{responsible}', [ResponsibleController::class, 'show'])->name('responsibles.show');
    Route::get('responsibles/{responsible}/custody-document', CustodyDocumentController::class)
        ->name('responsibles.custody-document');

    Route::get('assets', [AssetController::class, 'index'])->name('assets.index');
    Route::get('assets/export', [AssetSpreadsheetController::class, 'export'])->name('assets.export');
    Route::get('assets/labels', AssetLabelController::class)->name('assets.labels');
    Route::get('assets/{asset}', [AssetController::class, 'show'])->whereNumber('asset')->name('assets.show');
    Route::get('assets/{asset}/images/{image}', [AssetImageController::class, 'show'])
        ->scopeBindings()
        ->name('assets.images.show');

    Route::get('counts', [InventoryCountController::class, 'index'])->name('counts.index');
    Route::get('counts/{count}', [InventoryCountController::class, 'show'])->name('counts.show');

    Route::get('reports/movements', [MovementReportController::class, 'index'])->name('reports.movements');
    Route::get('reports/movements/export', [MovementReportController::class, 'export'])
        ->name('reports.movements.export');

    Route::middleware(Authorize::using(Permission::ManageAssets))->group(function () {
        Route::get('assets/import/template', [AssetSpreadsheetController::class, 'template'])
            ->name('assets.import.template');
        Route::post('assets/import', [AssetSpreadsheetController::class, 'import'])->name('assets.import');
        Route::resource('assets', AssetController::class)->only(['store', 'update']);
        Route::post('assets/{asset}/transfers', [AssetTransferController::class, 'store'])
            ->name('assets.transfers.store');
        Route::post('assets/{asset}/status', [AssetStatusController::class, 'store'])
            ->name('assets.status.store');
        Route::post('assets/{asset}/images', [AssetImageController::class, 'store'])
            ->name('assets.images.store');
        Route::delete('assets/{asset}/images/{image}', [AssetImageController::class, 'destroy'])
            ->scopeBindings()
            ->name('assets.images.destroy');

        Route::post('counts', [InventoryCountController::class, 'store'])->name('counts.store');
        Route::post('counts/{count}/items', [InventoryCountItemController::class, 'store'])
            ->name('counts.items.store');
        Route::delete('counts/{count}/items/{item}', [InventoryCountItemController::class, 'destroy'])
            ->scopeBindings()
            ->name('counts.items.destroy');
        Route::post('counts/{count}/items/{item}/transfer', [InventoryCountItemController::class, 'transfer'])
            ->scopeBindings()
            ->name('counts.items.transfer');
    });

    Route::post('counts/{count}/close', [InventoryCountController::class, 'close'])
        ->middleware(Authorize::using(Permission::CloseCounts))
        ->name('counts.close');

    Route::middleware(Authorize::using(Permission::ManageCatalogs))->group(function () {
        Route::resource('branches', BranchController::class)->only(['store', 'update', 'destroy']);
        Route::resource('areas', AreaController::class)->only(['store', 'update', 'destroy']);
        Route::resource('categories', CategoryController::class)->only(['store', 'update', 'destroy']);
        Route::resource('responsibles', ResponsibleController::class)->only(['store', 'update', 'destroy']);
    });

    Route::middleware(Authorize::using(Permission::ManageUsers))->group(function () {
        Route::resource('users', UserController::class)->only(['index', 'store', 'update']);
        Route::post('users/{user}/access-link', [UserAccessLinkController::class, 'store'])
            ->middleware('throttle:6,1')
            ->name('users.access-link.store');
    });
});

require __DIR__.'/settings.php';
