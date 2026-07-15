<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ReporteCategoria;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class ReporteCategoriasController extends Controller
{
    public function store(Request $request)
    {
        $tokenEsperado = config('services.dalmendra.token');
        $tokenRecibido = $request->bearerToken();

        // hash_equals evita timing attacks al comparar el token.
        // Se valida por separado que ninguno venga vacío para no dar
        // un "true" accidental comparando "" contra "".
        if (
            !$tokenEsperado ||
            !$tokenRecibido ||
            !hash_equals($tokenEsperado, $tokenRecibido)
        ) {
            return response()->json([
                'ok' => false,
                'message' => 'No autorizado',
            ], 401);
        }

        $data = $request->json()->all();

        if (empty($data)) {
            return response()->json([
                'ok' => false,
                'message' => 'JSON vacío o inválido',
            ], 422);
        }

        $payload = json_encode($data, JSON_UNESCAPED_UNICODE);
        $checksum = hash('sha256', $payload);

        $fechaGeneracion = null;
        if (!empty($data['fechaGeneracion'])) {
            try {
                $fechaGeneracion = Carbon::parse($data['fechaGeneracion']);
            } catch (\Throwable $e) {
                $fechaGeneracion = null;
            }
        }

        // Siempre es la fila con id = 1: se sobrescribe en cada request,
        // igual que antes se sobrescribía el archivo JSON.
        ReporteCategoria::updateOrCreate(
            ['id' => 1],
            [
                'payload' => $payload,
                'checksum' => $checksum,
                'fecha_generacion' => $fechaGeneracion,
            ]
        );

        return response()->json([
            'ok' => true,
            'message' => 'Reporte recibido correctamente',
        ]);
    }
}
