<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\ReporteCategoriasController;

// throttle:30,1 = máximo 30 requests por minuto por IP.
// Es más que suficiente para un solo cliente Java mandando su reporte,
// y evita que un token filtrado/mal configurado inunde el servidor.
Route::post('/reporte-categorias', [ReporteCategoriasController::class, 'store'])
    ->middleware('throttle:30,1');
