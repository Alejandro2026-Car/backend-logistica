# ms-viajes

Microservicio de **viajes y seguimiento** de LogiTrans Express.
PHP 8+ · Slim 4 · Eloquent ORM · MySQL (`db_logistica`, tablas `seguimientos_viajes`) · puerto **8005**.

## Arquitectura MVC

| Capa | Archivo | Responsabilidad |
|---|---|---|
| Modelo | `app/Models/ProgramacionViaje.php` | Reglas de estados del viaje (transiciones permitidas) |
| Modelo | `app/Models/Seguimiento.php` | Historial (`seguimientos_viajes`) y validación de novedades |
| Modelo | `Conductor.php`, `Vehiculo.php`, `Ruta.php` | Acceso a las bases de otros servicios |
| Vista | `app/Views/ViajeView.php`, `SeguimientoView.php`, `JsonView.php` | Formato JSON de salida |
| Controlador | `app/Controllers/ViajeController.php` | Valida con el modelo, aplica el cambio y responde con la vista |
| Servicios | `app/Services/ViajeService.php`, `SincronizadorRecursos.php` | Cambios que tocan varias bases a la vez |
| Rutas | `app/Routes/api.php` | Une URL + método con un método del controlador |

## Puesta en marcha

```bash
composer install
copy .env.example .env        # (Linux/Mac: cp .env.example .env)
# importar ../database/schema.sql en MySQL (una sola vez para todo el backend)
php -S localhost:8005 -t public
```

Usa la misma base `db_logistica` que los demás servicios.
`SINCRONIZAR_RECURSOS=false` desactiva la escritura de estados en conductores y vehículos.

## Cómo se relaciona con los otros servicios

- Un **viaje** es una programación (tabla `programaciones_viajes`, de `ms-rutas`); `ms-viajes` la lee para comprobar que existe (404 si no).
- El **historial** (estados y novedades) se guarda en su propia tabla, `seguimientos_viajes`.
- Al cambiar el estado de un viaje, `ms-viajes` actualiza también el estado de la programación para que ambos servicios coincidan. Todo el cambio (programación, historial, conductor y vehículo) se hace en **una sola transacción**.
- Al **iniciar** un viaje, conductor y vehículo pasan a `en_ruta`; al **finalizar o cancelar** un viaje en curso vuelven a `disponible`.

## Formato de respuesta

```json
{ "success": true, "message": "texto", "data": {} }
```
Con errores de validación (HTTP 422) se agrega `"errors": { "campo": "mensaje" }`.
Las reglas de estado incumplidas responden `409`.

## Endpoints

Todos (excepto `/salud`) requieren el header `Authorization: Bearer <token>`. `{id}` es el id de la programación.

| Método | Ruta | Descripción | Respuestas |
|---|---|---|---|
| GET | `/api/viajes/salud` | Estado del servicio y de la BD | 200 / 503 |
| GET | `/api/viajes` | Lista de viajes. Filtros: `?estado=&fecha=&conductor_id=&vehiculo_id=` | 200 |
| GET | `/api/viajes/{id}` | Detalle del viaje | 200 / 404 |
| GET | `/api/viajes/{id}/seguimiento` | Historial: estados y novedades | 200 / 404 |
| POST | `/api/viajes/{id}/iniciar` | Inicia un viaje programado | 200 / 404 / 409 |
| POST | `/api/viajes/{id}/finalizar` | Finaliza un viaje en curso | 200 / 404 / 409 |
| PATCH | `/api/viajes/{id}/estado` | Cambia el estado (retrasado, en tránsito, finalizado, cancelado) | 200 / 404 / 409 / 422 |
| POST | `/api/viajes/{id}/novedades` | Registra una novedad | 201 / 404 / 409 / 422 |

### Cuerpos

```json
// POST /iniciar   y   POST /finalizar   (novedad opcional)
{ "novedad": "Salida del patio a las 6:05" }

// PATCH /estado   (novedad obligatoria si el estado es retrasado o cancelado)
{ "estado": "cancelado", "novedad": "El cliente canceló el pedido" }

// POST /novedades   tipo: retraso | incidente | observacion | cambio_operativo
{ "tipo": "incidente", "descripcion": "Llanta pinchada en el km 40" }
```

### Estados y transiciones

```
programado ──► en_transito ◄──► retrasado
    │              │               │
    │              ├──► finalizado ◄┤      (finalizado y cancelado son definitivos)
    └──► cancelado ◄┴───────────────┘
```

### Reglas
- **No se puede iniciar un viaje cancelado** ni uno que ya fue iniciado.
- **No se puede finalizar un viaje que no ha sido iniciado.**
- Se valida que la programación exista (`404`).
- Para iniciar, el conductor no puede estar inactivo ni en ruta, y el vehículo no puede estar en mantenimiento, inactivo ni en ruta.
- Un viaje no puede volver a `programado` (se usa la reprogramación de `ms-rutas`).
- Las novedades no se pueden registrar en viajes finalizados o cancelados.
- Una novedad de tipo **retraso** en un viaje en tránsito lo pasa a `retrasado`.
- En el historial, el tipo de la novedad se guarda como prefijo del texto: `[Incidente] Llanta pinchada…`.
