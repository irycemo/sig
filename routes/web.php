<?php

use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\DiagramaController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'mapa')->name('mapa');

Route::get('/diagrama', [DiagramaController::class, 'index'])->middleware('auth')->name('diagrama');

Route::get('/dashboard', [DashboardController::class, 'index'])->middleware(['auth'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    require __DIR__.'/admin.php';
});

require __DIR__.'/auth.php';
