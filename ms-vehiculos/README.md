# ms-vehiculos

Microservicio de **vehículos** de LogiTrans Express.
PHP 8+ · Slim 4 · Eloquent ORM · MySQL (`db_logistica`, tablas `vehiculos`) · puerto **8003**.

## Arquitectura MVC

| Capa | Archivo | Responsabilidad |
|---|---|---|
| Modelo | `app/Models/Vehiculo.php` | Tabla, búsquedas y reglas de negocio (validaciones) |
| Vista | `app/Views/VehiculoView.php`, `JsonView.php` | Formato JSON de salida |
| Controlador | `app/Controllers/VehiculoController.php` | Recibe la petición, usa el modelo, responde con la vista |
| Rutas | `app/Routes/api.php` | Une URL + método con un método del controlador |

## Puesta en marcha

```bash
composer install
copy .env.example .env        # (Linux/Mac: cp .env.example .env)
# importar ../database/schema.sql en MySQL (una sola vez para todo el backend)
php -S localhost:8003 -t public
```

Para validar el token lee la tabla `usuarios` (de `ms-auth`) y, para impedir eliminar vehículos con viajes, consulta `programaciones_viajes` (de `ms-rutas`), ambas en modo solo lectura.

## Formato de respuesta

```json
{ "success": true, "message": "texto", "data": {} }
```
Con errores de validación (HTTP 422) se agrega `"errors": { "campo": "mensaje" }`.

## Endpoints

Todos (excepto `/salud`) requieren el header `Authorization: Bearer <token>`.

| Método | Ruta | Descripción | Respuestas |
|---|---|---|---|
| GET | `/api/vehiculos/salud` | Estado del servicio y de la BD | 200 / 503 |
| GET | `/api/vehiculos` | Lista. Filtros opcionales: `?placa=&tipo=&estado=` | 200 |
| GET | `/api/vehiculos/{id}` | Detalle | 200 / 404 |
| POST | `/api/vehiculos` | Crea un vehículo | 201 / 422 |
| PUT | `/api/vehiculos/{id}` | Edita un vehículo (envía todos los campos) | 200 / 404 / 422 |
| PATCH | `/api/vehiculos/{id}/estado` | Cambia el estado | 200 / 404 / 422 |
| DELETE | `/api/vehiculos/{id}` | Elimina (no si está `en_ruta` ni si tiene viajes asociados) | 200 / 404 / 409 |

### Cuerpo de POST y PUT

```json
{
  "placa": "DEF456",
  "tipo_vehiculo": "Camion",
  "capacidad_carga": 8000,
  "modelo": "2023",
  "marca": "Hino",
  "estado": "disponible"
}
```
`estado` es opcional (por defecto `disponible`).

### Reglas de validación
- Todos los campos son obligatorios, excepto `estado`.
- `placa`: se guarda en mayúsculas, de 5 a 10 caracteres (letras, números o guion) y **única**.
- `capacidad_carga`: número **mayor que 0**.
- `estado`: `disponible`, `en_ruta`, `mantenimiento` o `inactivo`.
