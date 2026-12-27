<?php

use App\Http\Controllers\Settings\ProfileController;
use App\Http\Controllers\Settings\SecurityController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth'])->prefix('admin')->group(function () {
    Route::redirect('configuraciones', '/configuraciones/perfil');

    Route::get('configuraciones/perfil', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('configuraciones/perfil', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('configuraciones/perfil', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::get('configuraciones/seguridad', [SecurityController::class, 'edit'])->name('security.edit');
    Route::put('configuraciones/seguridad', [SecurityController::class, 'update'])->name('user-password.update');
});
