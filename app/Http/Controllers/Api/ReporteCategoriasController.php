<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ReporteCategoriasController extends Controller
{
    public function store(Request $request)
    {
        $tokenEsperado = env('DALMENDRA_API_TOKEN');

        if (!$tokenEsperado || $request->bearerToken() !== $tokenEsperado) {
            return response()->json([
                'ok' => false,
                'message' => 'No autorizado'
            ], 401);
        }

        $data = $request->json()->all();

        if (empty($data)) {
            return response()->json([
                'ok' => false,
                'message' => 'JSON vacío o inválido'
            ], 422);
        }

        Storage::disk('local')->put(
            'private/dalmendra/reporte_categorias.json',
            json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)
        );

        return response()->json([
            'ok' => true,
            'message' => 'Reporte recibido correctamente'
        ]);
    }
}