<?php

use App\Http\Controllers\DocumentController;
use App\Http\Controllers\DocumentExportController;
use App\Http\Controllers\DocumentImportController;
use App\Http\Controllers\DocumentShareController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard')->name('home');

Route::middleware(['auth'])->group(function () {
    Route::get('dashboard', [DocumentController::class, 'index'])->name('dashboard');

    Route::post('documents/import', DocumentImportController::class)
        ->middleware('throttle:20,1')
        ->name('documents.import');

    Route::get('documents/{document}/export', DocumentExportController::class)->name('documents.export');

    Route::resource('documents', DocumentController::class)
        ->only(['store', 'show', 'update', 'destroy']);

    // scopeBindings: a share id only resolves under the document it belongs to.
    Route::scopeBindings()->group(function () {
        Route::post('documents/{document}/shares', [DocumentShareController::class, 'store'])
            ->middleware('throttle:30,1') // the form reveals whether an email is registered
            ->name('documents.shares.store');
        Route::patch('documents/{document}/shares/{share}', [DocumentShareController::class, 'update'])
            ->name('documents.shares.update');
        Route::delete('documents/{document}/shares/{share}', [DocumentShareController::class, 'destroy'])
            ->name('documents.shares.destroy');
    });
});

require __DIR__.'/settings.php';
require __DIR__.'/auth.php';
