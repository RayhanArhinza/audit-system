<?php

use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuditSessionController;
use App\Http\Controllers\AuditController;
/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "web" middleware group. Make something great!
|
*/

Route::get('/', function () {
    return view('welcome');
});

Route::get('/dashboard', function () {
    return view('dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
    // Audit Session Routes
    Route::resource('sessions', AuditSessionController::class);
    
    // Audit Process Routes
    Route::prefix('audit')->name('audit.')->group(function () {
        
        // Upload file audit
        Route::get('{session}/{type}/upload', [AuditController::class, 'upload'])
            ->name('upload');
        
        // Process uploaded files
        Route::post('{session}/{type}/process', [AuditController::class, 'process'])
            ->name('process');
        
        // Show audit result
        Route::get('{session}/{type}/result', [AuditController::class, 'result'])
            ->name('result');
        
        // Download audit result
        Route::get('{session}/{type}/download', [AuditController::class, 'download'])
            ->name('download');
    });
});

require __DIR__.'/auth.php';
