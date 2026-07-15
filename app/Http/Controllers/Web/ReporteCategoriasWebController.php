<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\ReporteCategoria;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class ReporteCategoriasWebController extends Controller
{
    public function index(Request $request)
    {
        $registro = ReporteCategoria::actual();

        if (!$registro) {
            return view('admin.reporte-categorias', [
                'reporte' => null,
                'sucursalActual' => null,
                'sucursales' => [],
                'categorias' => [],
                'fechaFormateada' => null,
                'checksum' => null,
                'error' => 'Aún no existe el archivo de reporte.',
            ]);
        }

        $reporte = $registro->data();

        $sucursales = $reporte['sucursales'] ?? [];
        $sucursalIdSeleccionada = $request->query('sucursal');

        $sucursalActual = null;

        if ($sucursalIdSeleccionada) {
            foreach ($sucursales as $sucursal) {
                if ((string) ($sucursal['sucursalId'] ?? '') === (string) $sucursalIdSeleccionada) {
                    $sucursalActual = $sucursal;
                    break;
                }
            }
        }

        if (!$sucursalActual) {
            $sucursalActual = $sucursales[0] ?? null;
        }

        $categorias = $sucursalActual['categorias'] ?? [];

        $fechaFormateada = null;
        if (!empty($reporte['fechaGeneracion'])) {
            $fechaFormateada = Carbon::parse($reporte['fechaGeneracion'])->format('d/m/Y H:i');
        }

        return view('admin.reporte-categorias', [
            'reporte' => $reporte,
            'sucursales' => $sucursales,
            'sucursalActual' => $sucursalActual,
            'categorias' => $categorias,
            'fechaFormateada' => $fechaFormateada,
            'checksum' => $registro->checksum,
            'error' => null,
        ]);
    }

    /**
     * Endpoint liviano para que el JS del navegador pregunte
     * "¿cambió el reporte desde que cargué la página?".
     * No trae el JSON completo, solo el checksum actual.
     */
    public function check()
    {
        $registro = ReporteCategoria::actual();

        return response()->json([
            'checksum' => $registro?->checksum,
            'updated_at' => $registro?->updated_at?->toIso8601String(),
        ]);
    }
}
