<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\ReporteCategoriasController;

Route::post('/reporte-categorias', [ReporteCategoriasController::class, 'store']);