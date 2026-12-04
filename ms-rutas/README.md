# ms-rutas

Microservicio de **rutas y programación de viajes** de LogiTrans Express.
PHP 8+ · Slim 4 · Eloquent ORM · MySQL (`db_logistica`, tablas `rutas`, `programaciones_viajes`) · puerto **8004**.

## Arquitectura MVC

| Capa | Archivo | Responsabilidad |
|---|---|---|
| Modelo | `app/Models/Ruta.php`, `ProgramacionViaje.php` (y `Conductor.php`, `Vehiculo.php`, de solo lectura) | Tablas, búsquedas y reglas de negocio (validaciones) |
| Vista | `app/Views/RutaView.php`, `ProgramacionView.php`, `JsonView.php` | Formato JSON de salida |
| Controlador | `app/Controllers/RutaController.php`, `ProgramacionController.php` | Recibe la petición, usa el modelo, responde con la vista |
| Rutas | `app/Routes/api.php` | Une URL + método con un método del controlador |

## Puesta en marcha

```bash
composer install
copy .env.example .env        # (Linux/Mac: cp .env.example .env)
# importar ../database/schema.sql en MySQL (una sola vez para todo el backend)
php -S localhost:8004 -t public
```

Para validar el token lee la tabla `usuarios` (de `ms-auth`); para programar viajes consulta `conductores` y `vehiculos` (de sus servicios). Todas en modo solo lectura.

## Formato de respuesta

```json
{ "success": true, "message": "texto", "data": {} }
```
Con errores de validación (HTTP 422) se agrega `"errors": { "campo": "mensaje" }`.

## Endpoints de rutas

Todos (excepto `/salud`) requieren el header `Authorization: Bearer <token>`.

| Método | Ruta | Descripción | Respuestas |
|---|---|---|---|
| GET | `/api/rutas/salud` | Estado del servicio y de la BD | 200 / 503 |
| GET | `/api/rutas` | Lista. Filtros opcionales: `?ciudad=` (origen o destino), `?origen=`, `?destino=` | 200 |
| GET | `/api/rutas/{id}` | Detalle | 200 / 404 |
| POST | `/api/rutas` | Crea una ruta | 201 / 422 |
| PUT | `/api/rutas/{id}` | Edita una ruta (envía todos los campos) | 200 / 404 / 422 |
| DELETE | `/api/rutas/{id}` | Elimina (no si tiene viajes programados o en historial) | 200 / 404 / 409 |

### Cuerpo de POST y PUT

```json
{
  "ciudad_origen": "Bogota",
  "ciudad_destino": "Cali",
  "distancia": 460,
  "tiempo_estimado": "9 horas",
  "observaciones": "Ruta por el eje cafetero"
}
```
`observaciones` es opcional.

### Reglas de validación
- `ciudad_origen`, `ciudad_destino`, `distancia` y `tiempo_estimado` son obligatorios.
- `distancia`: número **mayor que 0** (kilómetros).
- El destino debe ser **distinto** del origen.
- **Ruta duplicada:** no puede existir otra con el mismo origen y destino (no distingue mayúsculas ni tildes; Bogotá → Cali es distinta de Cali → Bogotá).
- No se elimina una ruta que tenga programaciones de viaje asociadas.

## Programación de viajes

| Método | Ruta | Descripción | Respuestas |
|---|---|---|---|
| GET | `/api/rutas/programaciones` | Lista. Filtros opcionales: `?conductor_id=&vehiculo_id=&estado=&fecha=` (fecha = fecha de salida) | 200 |
| GET | `/api/rutas/programaciones/{id}` | Detalle | 200 / 404 |
| POST | `/api/rutas/programaciones` | Programa un viaje (queda en estado `programado`) | 201 / 422 |
| PUT | `/api/rutas/programaciones/{id}` | Reprograma un viaje (solo si está `programado`) | 200 / 404 / 409 / 422 |

### Cuerpo de POST y PUT

```json
{
  "conductor_id": 1,
  "vehiculo_id": 2,
  "ruta_id": 2,
  "fecha_salida": "2026-12-02",
  "hora_salida": "06:00",
  "fecha_estimada_llegada": "2026-12-02",
  "observaciones": "Carga refrigerada"
}
```
`observaciones` es opcional. La respuesta incluye los nombres legibles: `conductor`, `vehiculo` (placa) y `ruta`.

### Reglas de validación
- Conductor, vehículo y ruta deben **existir**.
- El conductor **no puede estar inactivo**; el vehículo **no puede estar en mantenimiento ni inactivo**.
- La **licencia del conductor** debe seguir vigente hasta la fecha estimada de llegada.
- `fecha_salida` no puede ser anterior a hoy; la llegada no puede ser anterior a la salida.
- **Disponibilidad:** ni el conductor ni el vehículo pueden tener otro viaje activo (`programado`, `en_transito` o `retrasado`) cuyas fechas se solapen. La comparación es por días completos, porque la tabla solo guarda la hora de salida.
- Solo se reprograman viajes en estado `programado` (si no, `409`).
