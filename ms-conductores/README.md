# ms-conductores

Microservicio de **conductores** de LogiTrans Express.
PHP 8+ · Slim 4 · Eloquent ORM · MySQL (`db_logistica`, tablas `conductores`) · puerto **8002**.

## Arquitectura MVC

| Capa | Archivo | Responsabilidad |
|---|---|---|
| Modelo | `app/Models/Conductor.php` | Tabla, búsquedas y reglas de negocio (validaciones) |
| Vista | `app/Views/ConductorView.php`, `JsonView.php` | Formato JSON de salida |
| Controlador | `app/Controllers/ConductorController.php` | Recibe la petición, usa el modelo, responde con la vista |
| Rutas | `app/Routes/api.php` | Une URL + método con un método del controlador |

## Puesta en marcha

```bash
composer install
copy .env.example .env        # (Linux/Mac: cp .env.example .env)
# importar ../database/schema.sql en MySQL (una sola vez para todo el backend)
php -S localhost:8002 -t public
```

Para validar el token lee la tabla `usuarios` (de `ms-auth`) y, para impedir eliminar conductores con viajes, consulta `programaciones_viajes` (de `ms-rutas`), ambas en modo solo lectura.

## Formato de respuesta

```json
{ "success": true, "message": "texto", "data": {} }
```
Con errores de validación (HTTP 422) se agrega `"errors": { "campo": "mensaje" }`.

## Endpoints

Todos (excepto `/salud`) requieren el header `Authorization: Bearer <token>`.

| Método | Ruta | Descripción | Respuestas |
|---|---|---|---|
| GET | `/api/conductores/salud` | Estado del servicio y de la BD | 200 / 503 |
| GET | `/api/conductores` | Lista. Filtros opcionales: `?documento=&licencia=&estado=` | 200 |
| GET | `/api/conductores/{id}` | Detalle | 200 / 404 |
| POST | `/api/conductores` | Crea un conductor | 201 / 422 |
| PUT | `/api/conductores/{id}` | Edita un conductor (envía todos los campos) | 200 / 404 / 422 |
| PATCH | `/api/conductores/{id}/estado` | Cambia el estado | 200 / 404 / 422 |
| DELETE | `/api/conductores/{id}` | Elimina (no si está `en_ruta` ni si tiene viajes asociados) | 200 / 404 / 409 |

### Cuerpo de POST y PUT

```json
{
  "nombres": "Laura",
  "apellidos": "Gómez",
  "documento": "1000555111",
  "telefono": "3205550000",
  "correo": "laura@logitrans.com",
  "numero_licencia": "LIC-1003",
  "categoria_licencia": "C2",
  "fecha_vencimiento_licencia": "2028-01-31",
  "estado": "disponible"
}
```
`estado` es opcional (por defecto `disponible`).

### Reglas de validación
- Todos los campos son obligatorios, excepto `estado`.
- `documento`: solo números (5 a 20 dígitos) y único.
- `numero_licencia` y `correo`: únicos.
- `telefono`: 7 a 15 dígitos.
- `fecha_vencimiento_licencia`: formato `AAAA-MM-DD` y **no puede estar vencida**.
- `estado`: `disponible`, `en_ruta` o `inactivo`.
