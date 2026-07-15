# Reporte de Categorías — Documentación técnica

## 1. Qué hace este desarrollo

Este módulo recibe, almacena y expone en una vista web el inventario en
tiempo real de un sistema externo (desarrollo en **Java**, propiedad de un
cliente específico), organizado por sucursal y categoría de producto.

Es un desarrollo **aislado y de un único cliente**: solo existe 1 emisor
autorizado (el sistema Java) y 1 usuario con acceso a la vista web. No está
pensado para multi-tenant ni para escalar a otros clientes — si eso llegara
a necesitarse, se rediseñaría desde cero.

## 2. Arquitectura general

```
┌─────────────────┐        POST + Bearer Token         ┌──────────────────────┐
│  Sistema Java    │ ─────────────────────────────────▶ │  API Laravel         │
│  (del cliente)   │        JSON del inventario          │  /api/reporte-       │
└─────────────────┘                                      │  categorias          │
                                                           └──────────┬───────────┘
                                                                      │ guarda en
                                                                      ▼
                                                           ┌──────────────────────┐
                                                           │  MySQL                │
                                                           │  reportes_categorias  │
                                                           │  (1 sola fila)        │
                                                           └──────────┬───────────┘
                                                                      │ lee
                                                                      ▼
┌─────────────────┐        login (usuario único)         ┌──────────────────────┐
│  Usuario cliente │ ─────────────────────────────────▶  │  Vista web            │
│  (navegador)     │◀───── auto-refresh cada 15s ───────  │  /admin/reporte-      │
└─────────────────┘                                       │  categorias           │
                                                            └──────────────────────┘
```

## 3. Por qué está hecho así (decisiones de diseño)

| Decisión | Razón |
|---|---|
| Guardar en **base de datos** (tabla de 1 fila) en vez de archivo JSON en `storage/` | El hosting de producción es compartido, solo con acceso por **FTP** (sin SSH, sin cron). Escribir archivos en `storage/` en ese tipo de hosting es propenso a fallos de permisos silenciosos. La BD siempre está disponible vía phpMyAdmin/MySQL. |
| Token vía `config('services.dalmendra.token')` en vez de `env()` directo en el controlador | Si el proyecto corre `php artisan config:cache` en producción, `env()` fuera de archivos `config/*.php` deja de leer el valor real. Usar `config()` evita que el endpoint se rompa silenciosamente. |
| Comparación de token con `hash_equals()` | Evita *timing attacks* (un atacante no puede deducir el token midiendo cuánto tarda la comparación carácter por carácter). |
| Autenticación web simple (Auth nativo de Laravel, sin Breeze/Jetstream) | Solo hay 1 usuario, para siempre. Cualquier paquete de scaffolding sería complejidad innecesaria. |
| Auto-refresh por **polling cada 15s** (JS + fetch), no WebSockets | El hosting no soporta conexiones persistentes ni colas (`queue:work`). Polling es la única opción viable sin terminal/cron. |
| Checksum (`sha256`) del payload guardado junto al reporte | Permite al JS del navegador preguntar "¿cambió algo?" con una consulta liviana, sin traer el JSON completo en cada chequeo. |
| Migraciones versionadas en el repo, pero aplicadas a producción vía **SQL manual en phpMyAdmin** | No hay terminal en producción para correr `php artisan migrate`. El SQL se genera en local (`mysqldump`) y se pega una sola vez. |

## 4. Estructura de archivos relevantes

```
app/
  Models/
    ReporteCategoria.php                 → Modelo del reporte (tabla de 1 fila)
  Http/
    Controllers/
      Api/
        ReporteCategoriasController.php  → Recibe el POST del sistema Java
      Web/
        ReporteCategoriasWebController.php → Sirve la vista + endpoint de polling
      Auth/
        AuthController.php               → Login/logout del usuario único
database/
  migrations/
    ..._create_reportes_categorias_table.php
  seeders/
    ClienteUserSeeder.php                → Crea el usuario del cliente
resources/
  views/
    admin/
      reporte-categorias.blade.php       → Vista del reporte + JS de auto-refresh
    auth/
      login.blade.php
routes/
  api.php                                → Ruta pública protegida por token
  web.php                                → Rutas protegidas por sesión (auth)
config/
  services.php                           → Contiene el token de dalmendra
```

## 5. Flujo de datos

### 5.1 Ingesta (API)

**Endpoint:** `POST /api/reporte-categorias`
**Autenticación:** Bearer Token, comparado contra `DALMENDRA_API_TOKEN` (`.env`)
**Rate limit:** 30 peticiones por minuto por IP (`throttle:30,1`)

Body esperado (JSON):

```json
{
  "fechaGeneracion": "2026-07-15T18:30:00",
  "sucursales": [
    {
      "sucursalId": 1,
      "sucursalNombre": "Sucursal Centro",
      "totalCategorias": 1,
      "totalProductos": 2,
      "categorias": [
        {
          "nombre": "Bebidas",
          "palabraClave": "bebidas",
          "totalProductos": 2,
          "productos": [
            {
              "descripcion": "Coca Cola 600ml",
              "existencia": 45,
              "estadoStock": "NORMAL"
            },
            {
              "descripcion": "Agua 1L",
              "existencia": 3,
              "estadoStock": "MINIMO_CRITICO"
            }
          ]
        }
      ]
    }
  ]
}
```

**Valores válidos de `estadoStock`:** `NORMAL`, `BAJO_DESEADO`, `MINIMO_CRITICO`
(controla el color de la fila en la tabla del reporte).

Respuestas:

| Código | Cuándo | Body |
|---|---|---|
| `200` | Guardado correcto | `{"ok": true, "message": "Reporte recibido correctamente"}` |
| `401` | Token ausente o incorrecto | `{"ok": false, "message": "No autorizado"}` |
| `422` | JSON vacío o inválido | `{"ok": false, "message": "JSON vacío o inválido"}` |
| `429` | Se excedió el rate limit | (respuesta estándar de Laravel) |

Cada request **sobrescribe** el reporte anterior (siempre es la fila `id = 1`
de `reportes_categorias`). No hay histórico — el sistema solo conoce el
último estado recibido.

### 5.2 Visualización (Web)

**Ruta:** `GET /admin/reporte-categorias` (requiere sesión iniciada)

- Lee la fila actual de `reportes_categorias`
- Si viene `?sucursal=ID` en la URL, filtra esa sucursal; si no, muestra la primera
- Pinta las categorías de esa sucursal en tarjetas, con tabla de productos
- Colorea cada fila según `estadoStock`

**Endpoint de polling:** `GET /admin/reporte-categorias/check` (requiere sesión)

Devuelve solo el checksum y la fecha de actualización, para que el
JavaScript de la vista decida si debe recargar:

```json
{"checksum": "a1b2c3...", "updated_at": "2026-07-15T18:30:00+00:00"}
```

El navegador consulta este endpoint cada 15 segundos. Si el checksum
cambió respecto al que tenía al cargar la página, muestra un aviso y
recarga automáticamente.

### 5.3 Autenticación web

- `GET /login` — formulario
- `POST /login` — valida credenciales contra la tabla `users` estándar de Laravel
- `POST /logout` — cierra sesión
- Todo lo bajo `/admin/*` requiere sesión activa (middleware `auth`)

Solo existe **1 usuario**, creado vía `database/seeders/ClienteUserSeeder.php`
(o insertado manualmente en producción vía phpMyAdmin — ver sección 7).

## 6. Variables de entorno

| Variable | Descripción |
|---|---|
| `DALMENDRA_API_TOKEN` | Token que el sistema Java debe mandar como `Authorization: Bearer <token>`. Generado con `Str::random(64)` o equivalente — **no** debe ser un texto memorizable. |

Debe existir tanto en `.env` local como en el `.env` de producción, y debe
coincidir con lo configurado del lado del sistema Java.

## 7. Despliegue a producción (hosting sin SSH/cron, solo FTP)

Ver el detalle paso a paso en `README-INTEGRACION.md`. Resumen:

1. Migrar y probar todo en local normalmente (`php artisan migrate`)
2. Generar `schema.sql` sin datos con `mysqldump` (solo estructura de tablas)
3. Generar el `INSERT` del usuario con el password ya hasheado (`Hash::make()` vía `tinker`)
4. Pegar ambos SQL en phpMyAdmin de producción
5. Subir por FTP los archivos PHP/Blade actualizados
6. Confirmar `DALMENDRA_API_TOKEN` en el `.env` de producción
7. Pedir al equipo de Java una prueba real de envío

## 8. Troubleshooting común

| Síntoma | Causa probable | Solución |
|---|---|---|
| API responde `401` con token que parece correcto | Config cacheada con valor viejo, o `.env` sin la variable | `php artisan config:clear`, verificar `.env` |
| Vista muestra "Aún no existe el archivo de reporte" | Nunca ha llegado un POST exitoso, o la tabla está vacía | Verificar con un POST de prueba (ver sección 5.1) |
| La página no se auto-refresca | El checksum no cambió (el nuevo POST mandó exactamente el mismo JSON), o el JS falló silenciosamente | Revisar consola del navegador; confirmar que el nuevo POST trae datos distintos |
| `curl` con `-H` falla en PowerShell | El alias `curl` de PowerShell en realidad es `Invoke-WebRequest`, que no acepta esa sintaxis | Usar `curl.exe` en vez de `curl`, o usar `Invoke-RestMethod` con `-Headers` como hashtable |
| Error `Class "Illuminate\Support\Facades\Carbon" not found` | Import incorrecto de Carbon | Debe ser `use Illuminate\Support\Carbon;` (Carbon no es un facade) |

## 9. Limitaciones conocidas (aceptadas conscientemente)

- **No hay histórico de reportes.** Cada envío sobrescribe el anterior. Si se necesita histórico/auditoría a futuro, requeriría una tabla adicional tipo `reportes_categorias_historial`.
- **No hay multi-cliente.** El diseño asume 1 solo token y 1 solo usuario web para siempre. No hay tabla de "clientes" ni tokens por cliente.
- **Auto-refresh por polling, no push real.** Hay hasta 15 segundos de retraso entre que llega un dato nuevo y que el usuario lo ve reflejado.
- **Sin pruebas automatizadas (tests).** Las validaciones se hicieron manualmente (ver checklist de pruebas del proyecto). Si el proyecto crece, se recomienda agregar Feature Tests para el endpoint API y el login.