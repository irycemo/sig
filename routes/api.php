<?php

use App\Http\Controllers\Api\CapaController;
use App\Http\Controllers\Api\FeatureController;
use App\Http\Controllers\Api\SearchController;
use Illuminate\Support\Facades\Route;

Route::middleware('throttle:api')->group(function (): void {
    Route::get('capas', [CapaController::class, 'index'])->name('capas.index');
    Route::get('capas/{capa}/features', [FeatureController::class, 'geoJson'])->name('capas.features');
    Route::get('features/{feature}', [FeatureController::class, 'show'])->name('features.show');
    Route::post('identify', [FeatureController::class, 'identify'])->name('features.identify');
    Route::get('search', [SearchController::class, 'index'])->name('search.index');
});
