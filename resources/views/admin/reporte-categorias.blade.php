<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reporte por Categorías</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 0;
            background: #f4f4f4;
            color: #222;
        }

        .contenedor {
            max-width: 1400px;
            margin: 0 auto;
            padding: 16px;
        }

        .topbar {
            background: #ffffff;
            border: 1px solid #ddd;
            border-radius: 8px;
            padding: 16px;
            margin-bottom: 18px;
            display: flex;
            justify-content: space-between;
            align-items: end;
            gap: 16px;
            flex-wrap: wrap;
        }

        .titulo {
            font-size: 28px;
            font-weight: bold;
            margin: 0 0 6px 0;
        }

        .meta {
            font-size: 14px;
            color: #555;
            margin: 3px 0;
        }

        .selector-box {
            min-width: 260px;
        }

        .selector-box label {
            display: block;
            font-size: 13px;
            margin-bottom: 6px;
            color: #444;
            font-weight: bold;
        }

        .selector-box select {
            width: 100%;
            padding: 10px 12px;
            border: 1px solid #ccc;
            border-radius: 6px;
            background: #fff;
            font-size: 14px;
        }

        .grid-categorias {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 16px;
        }

        .card {
            background: white;
            border: 1px solid #ddd;
            border-radius: 8px;
            padding: 14px;
        }

        .categoria-header {
            display: flex;
            justify-content: space-between;
            align-items: start;
            gap: 12px;
            margin-bottom: 10px;
        }

        .categoria-titulo {
            font-size: 18px;
            font-weight: bold;
            margin-bottom: 4px;
        }

        .categoria-sub {
            font-size: 13px;
            color: #666;
        }

        .total-productos {
            font-size: 13px;
            color: #666;
            white-space: nowrap;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th, td {
            border: 1px solid #ddd;
            padding: 8px 10px;
            font-size: 13px;
        }

        th {
            background: #f1f1f1;
            text-align: left;
        }

        td.existencia {
            font-weight: bold;
            text-align: center;
            width: 110px;
        }

        .estado-normal {
            background: transparent;
        }

        .estado-minimo-critico {
            background: #F4B4B4;
        }

        .estado-bajo-deseado {
            background: #F3E7A1;
        }

        .error {
            background: #ffe0e0;
            color: #900;
            padding: 12px;
            border-radius: 6px;
        }

        @media (max-width: 900px) {
            .grid-categorias {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <div class="contenedor">
        <div class="topbar">
            <div>
                <h1 class="titulo">Reporte por Categorías</h1>

                @if($sucursalActual)
                    <div class="meta"><strong>Sucursal:</strong> {{ $sucursalActual['sucursalNombre'] ?? 'Sin nombre' }}</div>
                    <div class="meta"><strong>Última actualización:</strong> {{ $fechaFormateada ?? 'Sin fecha' }}</div>
                    <div class="meta"><strong>Total categorías:</strong> {{ $sucursalActual['totalCategorias'] ?? 0 }}</div>
                    <div class="meta"><strong>Total productos:</strong> {{ $sucursalActual['totalProductos'] ?? 0 }}</div>
                @endif
            </div>

            <div class="selector-box">
                <label for="sucursal">Sucursal</label>
                <form method="GET" action="{{ url('/admin/reporte-categorias') }}">
                    <select name="sucursal" id="sucursal" onchange="this.form.submit()">
                        @foreach($sucursales as $sucursal)
                            <option value="{{ $sucursal['sucursalId'] }}"
                                {{ (($sucursalActual['sucursalId'] ?? null) == $sucursal['sucursalId']) ? 'selected' : '' }}>
                                {{ $sucursal['sucursalNombre'] ?? 'Sucursal' }}
                            </option>
                        @endforeach
                    </select>
                </form>
            </div>
        </div>

        @if ($error)
            <div class="error">{{ $error }}</div>
        @elseif (!$reporte || !$sucursalActual)
            <div class="error">No hay datos para mostrar.</div>
        @else
            <div class="grid-categorias">
                @foreach ($categorias as $categoria)
                    <div class="card">
                        <div class="categoria-header">
                            <div>
                                <div class="categoria-titulo">{{ $categoria['nombre'] ?? 'Sin nombre' }}</div>
                                <div class="categoria-sub">Clave: {{ $categoria['palabraClave'] ?? '-' }}</div>
                            </div>

                            <div class="total-productos">
                                Total productos: {{ $categoria['totalProductos'] ?? 0 }}
                            </div>
                        </div>

                        <table>
                            <thead>
                                <tr>
                                    <th>Descripción</th>
                                    <th>Existencia</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse (($categoria['productos'] ?? []) as $producto)
                                    @php
                                        $estado = strtoupper($producto['estadoStock'] ?? 'NORMAL');
                                        $claseEstado = match ($estado) {
                                            'MINIMO_CRITICO' => 'estado-minimo-critico',
                                            'BAJO_DESEADO' => 'estado-bajo-deseado',
                                            default => 'estado-normal',
                                        };
                                    @endphp
                                    <tr>
                                        <td>{{ $producto['descripcion'] ?? '' }}</td>
                                        <td class="existencia {{ $claseEstado }}">
                                            {{ $producto['existencia'] ?? 0 }}
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="2">No hay productos en esta categoría.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</body>
</html>