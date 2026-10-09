# Documentación del Sistema de Reportes de Inventario

## Descripción General
Este proyecto expone una API para recibir reportes de inventario de forma segura desde un sistema externo y proporciona una interfaz web protegida para visualizar el estado actualizado del inventario en pantalla.

El sistema está diseñado para mantener únicamente **el último estado** del reporte. Al recibir un nuevo reporte válido, los datos anteriores se sobreescriben de manera automática.

---

## 1. Configuración de Seguridad (.env)
La API está protegida mediante un Bearer Token. Para configurar o cambiar este token, debes modificar (o agregar) la siguiente variable en el archivo `.env` de tu servidor:

```env
DALMENDRA_API_TOKEN=tu_token_secreto_aqui
```
*(Nota: Internamente, Laravel leerá este token en `config/services.php` bajo `services.dalmendra.token`).*

---

## 2. Integración con la API

Para enviar un reporte de inventario al servidor, el cliente debe realizar una petición HTTP POST cumpliendo con las siguientes especificaciones:

### Endpoint
```http
POST /api/reporte-categorias
```

### Cabeceras (Headers) Obligatorias
```http
Authorization: Bearer <TU_TOKEN_SECRETO>
Content-Type: application/json
Accept: application/json
```

### Restricciones (Rate Limiting)
Para proteger el servidor, el endpoint permite un máximo de **30 peticiones por minuto** por dirección IP.

### Formato del Payload (Cuerpo de la Petición)
El cuerpo debe ser un JSON válido. El sistema guarda todo el JSON proporcionado, pero detecta y formatea el campo `fechaGeneracion` si se envía.

**Ejemplo de Petición:**
```json
{
  "fechaGeneracion": "2023-10-08T20:30:00Z",
  "datosInventario": [
    { "categoria": "A", "cantidad": 100 },
    { "categoria": "B", "cantidad": 50 }
  ]
}
```

### Respuestas del Servidor
Dependiendo del resultado de la operación, la API responderá con distintos códigos HTTP:

- **`200 OK`**: El reporte fue recibido y procesado correctamente.
  ```json
  {
    "ok": true,
    "message": "Reporte recibido correctamente"
  }
  ```
- **`401 Unauthorized`**: El token no fue enviado, está vacío o no coincide con el del servidor.
  ```json
  {
    "ok": false,
    "message": "No autorizado"
  }
  ```
- **`422 Unprocessable Entity`**: El cuerpo de la petición está vacío o el JSON es inválido.
  ```json
  {
    "ok": false,
    "message": "JSON vacío o inválido"
  }
  ```

---

## 3. Lógica de Almacenamiento (Base de Datos)
El sistema guarda el inventario en la tabla `reportes_categorias`. 
Para evitar acumular miles de registros, **siempre se actualiza la misma fila (ID = 1)**. 

Se almacenan los siguientes datos:
* `payload`: El JSON completo en formato de texto.
* `checksum`: Una firma criptográfica (SHA-256) generada automáticamente a partir del payload para validar integridad o cambios rápidos.
* `fecha_generacion`: Convertida a formato `datetime` a partir de lo que se envía en el payload.

---

## 4. Visualización Web
Los administradores pueden visualizar el inventario accediendo a través del navegador. Estas rutas están protegidas y requieren que el usuario inicie sesión.

* **URL de Acceso:** `GET /admin/reporte-categorias`
* **Chequeo de actualizaciones (polling):** `GET /admin/reporte-categorias/check` (utilizada internamente para actualizar la pantalla sin recargar la página).
