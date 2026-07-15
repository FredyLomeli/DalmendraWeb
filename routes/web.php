<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Web\ReporteCategoriasWebController;

Route::get('/admin/reporte-categorias', [ReporteCategoriasWebController::class, 'index']);