<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Web\ReporteCategoriasWebController;
use App\Http\Controllers\Auth\AuthController;

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::get('/admin/reporte-categorias', [ReporteCategoriasWebController::class, 'index'])
        ->name('reporte-categorias');

    Route::get('/admin/reporte-categorias/check', [ReporteCategoriasWebController::class, 'check'])
        ->name('reporte-categorias.check');
});

// Redirige la raíz al reporte (o al login si no hay sesión, por el middleware 'auth')
Route::get('/', fn () => redirect('/admin/reporte-categorias'));
