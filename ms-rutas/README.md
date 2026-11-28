# ms-rutas

Microservicio de **rutas y programación de viajes** de LogiTrans Express.
PHP 8+ · Slim 4 · Eloquent ORM · MySQL (`db_rutas`) · puerto **8004**.

## Arquitectura MVC

| Capa | Archivo | Responsabilidad |
|---|---|---|
| Modelo | `app/Models/Ruta.php`, `ProgramacionViaje.php` | Tablas, búsquedas y reglas de negocio (validaciones) |
| Vista | `app/Views/RutaView.php`, `JsonView.php` | Formato JSON de salida |
| Controlador | `app/Controllers/RutaController.php` | Recibe la petición, usa el modelo, responde con la vista |
| Rutas | `app/Routes/api.php` | Une URL + método con un método del controlador |

## Puesta en marcha

```bash
composer install
copy .env.example .env        # (Linux/Mac: cp .env.example .env)
# importar database/schema.sql en MySQL
php -S localhost:8004 -t public
```

El `.env` incluye la conexión de solo lectura a `db_auth` (`AUTH_DB_*`), usada para validar el token.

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
_(En desarrollo: programar, consultar y reprogramar.)_
