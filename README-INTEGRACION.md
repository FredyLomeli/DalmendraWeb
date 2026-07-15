# Guía de integración y despliegue

Esta carpeta contiene los archivos nuevos/actualizados para el proyecto.
Cada uno respeta la ruta exacta donde debe ir dentro de tu Laravel.

## 1. Copiar archivos a tu proyecto

Copia cada archivo a la misma ruta relativa dentro de tu proyecto Laravel local:

```
database/migrations/2026_07_15_000001_create_reportes_categorias_table.php
database/seeders/ClienteUserSeeder.php
app/Models/ReporteCategoria.php
app/Http/Controllers/Api/ReporteCategoriasController.php     (reemplaza el actual)
app/Http/Controllers/Web/ReporteCategoriasWebController.php  (reemplaza el actual)
app/Http/Controllers/Auth/AuthController.php                 (nuevo)
routes/web.php                                                (reemplaza el actual)
routes/api.php                                                (reemplaza el actual)
resources/views/auth/login.blade.php                          (nuevo)
resources/views/admin/reporte-categorias.blade.php            (reemplaza el actual)
```

⚠️ `config/services.php.SNIPPET.php` **no lo copies tal cual** — abre tu
`config/services.php` real y agrega el bloque `'dalmendra' => [...]` dentro
del array que ya existe.

## 2. Verificar que ya exista la tabla `users`

Laravel trae por defecto una migración `xxxx_create_users_table.php`. Si tu
proyecto la tiene intacta (lo normal), no necesitas tocar nada ahí — el
`AuthController` y el seeder ya funcionan con esa tabla estándar.

## 3. Trabajar en local como siempre

```bash
php artisan migrate
```

Esto crea la tabla `reportes_categorias` (y `users` si no existía) en tu
base de datos local. Prueba todo el flujo ahí primero:
- Manda un POST de prueba al endpoint con Postman/Insomnia usando el token
- Edita `database/seeders/ClienteUserSeeder.php` con el email y password
  reales del cliente, corre `php artisan db:seed --class=ClienteUserSeeder`
- Entra a `/login`, valida que veas el reporte, valida que el auto-refresh
  funcione (cambia el JSON de prueba y espera unos 15s)

## 4. Generar el SQL para producción (phpMyAdmin)

Como en producción no hay terminal, generas el SQL una sola vez desde tu
máquina local, apuntando a tu base de datos local ya migrada:

```bash
mysqldump -u TU_USUARIO -p --no-data --skip-comments NOMBRE_BD reportes_categorias users > schema.sql
```

Esto te da el `CREATE TABLE` de ambas tablas sin datos. Si `users` ya
existía de antes en producción, quita `users` del comando.

Para el usuario del cliente, genera el `INSERT` real (con el password ya
hasheado) así:

```bash
php artisan tinker
```
```php
Hash::make('la-password-real-del-cliente');
// copia el resultado, algo como: $2y$12$abc123...
```

Y arma el INSERT a mano (ajusta columnas según tu tabla `users`):

```sql
INSERT INTO users (name, email, password, created_at, updated_at)
VALUES ('Cliente Dalmendra', 'correo-real@cliente.com', '$2y$12$PEGA_AQUI_EL_HASH', NOW(), NOW());
```

## 5. Aplicar en phpMyAdmin de producción

1. Entra a phpMyAdmin del hosting
2. Selecciona la base de datos del proyecto
3. Pestaña "SQL" → pega el contenido de `schema.sql` → Continuar
4. Pega el `INSERT` del usuario → Continuar
5. Sube por FTP los archivos PHP/Blade actualizados
6. Verifica en el `.env` de producción que `DALMENDRA_API_TOKEN` sea el
   mismo que usa el cliente Java (esto no cambió, sigue igual que hoy)

## 6. Validar en producción

- Pide al desarrollo Java que mande un reporte de prueba
- Entra a `/login` con las credenciales del cliente
- Confirma que el reporte se vea y que al llegar un nuevo POST se refresque solo

## Notas importantes

- **No se necesita `storage:link` ni carpeta `storage/` accesible** — todo
  vive en BD ahora, por eso funciona con FTP puro.
- Si en el futuro cambian de hosting a uno con SSH, todo este flujo se
  vuelve aún más simple (`php artisan migrate` directo en producción).
- El auto-refresh es por polling cada 15s, no websockets — funciona en
  cualquier hosting compartido sin configuración especial.
