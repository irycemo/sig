<?php

use App\Livewire\Admin\CapasCrud;
use App\Livewire\Admin\FeaturesCrud;
use App\Livewire\Admin\UsuariosCrud;
use Illuminate\Support\Facades\Route;

Route::get('admin/livewire/capas', CapasCrud::class)->name('admin.livewire.capas');
Route::get('admin/livewire/capas/{capa}/features', FeaturesCrud::class)->name('admin.livewire.features');
Route::get('admin/livewire/usuarios', UsuariosCrud::class)->name('admin.livewire.usuarios');

/* Route::get('admin/capas', [CapaController::class, 'index'])->name('admin.capas.index');
Route::get('admin/capas/crear', [CapaController::class, 'create'])->name('admin.capas.create');
Route::post('admin/capas', [CapaController::class, 'store'])->name('admin.capas.store');
Route::get('admin/capas/{capa}', [CapaController::class, 'show'])->name('admin.capas.show');
Route::get('admin/capas/{capa}/editar', [CapaController::class, 'edit'])->name('admin.capas.edit');
Route::put('admin/capas/{capa}', [CapaController::class, 'update'])->name('admin.capas.update');
Route::delete('admin/capas/{capa}', [CapaController::class, 'destroy'])->name('admin.capas.destroy');

Route::get('admin/capas/{capa}/features/crear', [FeatureController::class, 'create'])->name('admin.features.create');
Route::post('admin/capas/{capa}/features', [FeatureController::class, 'store'])->name('admin.features.store');
Route::post('admin/capas/{capa}/features/importar', [FeatureController::class, 'importar'])->name('admin.features.importar');
Route::get('admin/capas/{capa}/features/exportar', [FeatureController::class, 'exportar'])->name('admin.features.exportar');
Route::get('admin/features/{feature}/editar', [FeatureController::class, 'edit'])->name('admin.features.edit');
Route::put('admin/features/{feature}', [FeatureController::class, 'update'])->name('admin.features.update');
Route::delete('admin/features/{feature}', [FeatureController::class, 'destroy'])->name('admin.features.destroy'); */
