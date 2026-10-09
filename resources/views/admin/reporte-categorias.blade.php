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
            display: flex;
            flex-direction: column;
            gap: 10px;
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

        .logout-btn {
            background: none;
            border: 1px solid #ccc;
            border-radius: 6px;
            padding: 8px 12px;
            font-size: 13px;
            color: #555;
            cursor: pointer;
            align-self: flex-end;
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

        .aviso-actualizacion {
            display: none;
            background: #d4edda;
            color: #155724;
            padding: 10px 14px;
            border-radius: 6px;
            margin-bottom: 14px;
            font-size: 14px;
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
        <div id="aviso-actualizacion" class="aviso-actualizacion">
            Hay una nueva actualización del inventario disponible. Recargando...
        </div>

        <div class="topbar">
            <div>
                <h1 class="titulo">Reporte por Categorías</h1>

                @if($sucursalActual)
                    <div class="meta"><strong>Sucursal:</strong> {{ $sucursalActual['sucursalNombre'] ?? 'Sin nombre' }}</div>
                    <div class="meta"><strong>Última actualización:</strong> {{ $fechaFormateada ?? 'Sin fecha' }}</div>
                    <div class="meta"><strong>Total categorías:</strong> {{ $sucursalActual['totalCategorias'] ?? 0 }}</div>
                    <div class="meta"><strong>Total productos:</strong> {{ $sucursalActual['totalProductos'] ?? 0 }}</div>
                    @if(isset($sucursalActual['entradasTotalHoy']))
                        <div class="meta" style="margin-top: 8px;">
                            <strong>Entradas Hoy:</strong> {{ $sucursalActual['entradasTotalHoy'] }} 
                            <span style="color: #666; font-size: 13px;">(Compras: {{ $sucursalActual['entradasComprasHoy'] ?? 0 }} | Movimientos: {{ $sucursalActual['entradasMovimientosHoy'] ?? 0 }})</span>
                        </div>
                    @endif
                @endif
            </div>

            <div class="selector-box">
                <div>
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

                <form method="POST" action="{{ url('/logout') }}">
                    @csrf
                    <button type="submit" class="logout-btn">Cerrar sesión</button>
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
                                    <tr class="{{ $claseEstado }}">
                                        <td>{{ $producto['descripcion'] ?? '' }}</td>
                                        <td class="existencia">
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

    @if ($checksum)
        <script>
            // Auto-refresh por polling: no hay WebSockets/colas disponibles en el
            // hosting, así que cada 15s el navegador pregunta si cambió el checksum
            // del reporte. Si cambió, recarga la página (conserva el filtro de
            // sucursal porque va en la URL como query string).
            (function () {
                const CHECKSUM_INICIAL = @json($checksum);
                const URL_CHECK = @json(url('/admin/reporte-categorias/check'));
                const INTERVALO_MS = 15000;

                async function verificarCambios() {
                    try {
                        const respuesta = await fetch(URL_CHECK, {
                            headers: { 'Accept': 'application/json' },
                        });

                        if (!respuesta.ok) return;

                        const datos = await respuesta.json();

                        if (datos.checksum && datos.checksum !== CHECKSUM_INICIAL) {
                            document.getElementById('aviso-actualizacion').style.display = 'block';
                            setTimeout(() => window.location.reload(), 1200);
                        }
                    } catch (e) {
                        // Silencioso: si falla una vez, se reintenta en el siguiente ciclo.
                    }
                }

                setInterval(verificarCambios, INTERVALO_MS);
            })();
        </script>
    @endif
</body>
</html>
