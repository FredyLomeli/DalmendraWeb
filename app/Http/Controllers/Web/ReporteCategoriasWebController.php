<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Carbon\Carbon;

class ReporteCategoriasWebController extends Controller
{
    public function index(Request $request)
    {
        $ruta = 'private/dalmendra/reporte_categorias.json';

        if (!Storage::disk('local')->exists($ruta)) {
            return view('admin.reporte-categorias', [
                'reporte' => null,
                'sucursalActual' => null,
                'sucursales' => [],
                'categorias' => [],
                'fechaFormateada' => null,
                'error' => 'Aún no existe el archivo de reporte.'
            ]);
        }

        $contenido = Storage::disk('local')->get($ruta);
        $reporte = json_decode($contenido, true);

        $sucursales = $reporte['sucursales'] ?? [];
        $sucursalIdSeleccionada = $request->query('sucursal');

        $sucursalActual = null;

        if ($sucursalIdSeleccionada) {
            foreach ($sucursales as $sucursal) {
                if ((string)($sucursal['sucursalId'] ?? '') === (string)$sucursalIdSeleccionada) {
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
            'error' => null
        ]);
    }
}