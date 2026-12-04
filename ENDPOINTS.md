# Documentación de endpoints · LogiTrans Express

Backend de 5 microservicios REST (PHP 8 · Slim 4 · Eloquent · MySQL). Cada uno responde JSON.
El detalle de cada servicio (ejemplos, validaciones y arquitectura) está en su propio `README.md`.

| Servicio | Puerto | Tablas propias | Prefijo |
|---|---|---|---|
| ms-auth | 8001 | `usuarios` | `/api/auth` |
| ms-conductores | 8002 | `conductores` | `/api/conductores` |
| ms-vehiculos | 8003 | `vehiculos` | `/api/vehiculos` |
| ms-rutas | 8004 | `rutas`, `programaciones_viajes` | `/api/rutas` |
| ms-viajes | 8005 | `seguimientos_viajes` | `/api/viajes` |

Todos usan la misma base de datos, `db_logistica`.

## Convenciones

**Autenticación.** Se inicia sesión en `POST /api/auth/login`, que devuelve un `token`. Todos los endpoints
(menos `login` y `/salud`) exigen el header:

```
Authorization: Bearer <token>
```

Sin token, o con la sesión cerrada, la respuesta es `401`.

**Formato de respuesta.**

```json
{ "success": true, "message": "texto", "data": {} }
```

Errores de validación (`422`) agregan `"errors": { "campo": "mensaje" }`.

| Código | Significado |
|---|---|
| 200 / 201 | Correcto / creado |
| 401 | Token ausente o sesión inválida |
| 403 | Usuario inactivo |
| 404 | El recurso no existe |
| 409 | Regla de negocio incumplida (estado no permitido, registro con viajes asociados…) |
| 422 | Datos no válidos |
| 503 | El servicio no alcanza la base de datos |

## ms-auth · `/api/auth`

| Método | Ruta | Token | Descripción |
|---|---|---|---|
| GET | `/salud` | No | Estado del servicio |
| POST | `/login` | No | Cuerpo: `{usuario, contrasena}` (usuario o correo). Devuelve `token` y datos del usuario |
| POST | `/logout` | Sí | Invalida el token |
| GET | `/validar` | Sí | Confirma que la sesión sigue activa |

## ms-conductores · `/api/conductores`

| Método | Ruta | Descripción |
|---|---|---|
| GET | `/salud` | Estado del servicio |
| GET | `/` | Lista. Filtros: `?documento=&licencia=&estado=` |
| GET | `/{id}` | Detalle |
| POST | `/` | Crea. Campos: `nombres, apellidos, documento, telefono, correo, numero_licencia, categoria_licencia, fecha_vencimiento_licencia, estado?` |
| PUT | `/{id}` | Edita (mismos campos) |
| PATCH | `/{id}/estado` | `{estado}`: `disponible`, `en_ruta`, `inactivo` |
| DELETE | `/{id}` | Elimina (409 si está en ruta o tiene viajes asociados) |

Validaciones: documento, licencia y correo únicos; licencia no vencida; formatos de documento, teléfono y correo.

## ms-vehiculos · `/api/vehiculos`

| Método | Ruta | Descripción |
|---|---|---|
| GET | `/salud` | Estado del servicio |
| GET | `/` | Lista. Filtros: `?placa=&tipo=&estado=` |
| GET | `/{id}` | Detalle |
| POST | `/` | Crea. Campos: `placa, tipo_vehiculo, capacidad_carga, modelo, marca, estado?` |
| PUT | `/{id}` | Edita (mismos campos) |
| PATCH | `/{id}/estado` | `{estado}`: `disponible`, `en_ruta`, `mantenimiento`, `inactivo` |
| DELETE | `/{id}` | Elimina (409 si está en ruta o tiene viajes asociados) |

Validaciones: placa única (se guarda en mayúsculas); capacidad mayor que 0.

## ms-rutas · `/api/rutas`

### Rutas

| Método | Ruta | Descripción |
|---|---|---|
| GET | `/salud` | Estado del servicio |
| GET | `/` | Lista. Filtros: `?ciudad=` (origen o destino), `?origen=`, `?destino=` |
| GET | `/{id}` | Detalle |
| POST | `/` | Crea. Campos: `ciudad_origen, ciudad_destino, distancia, tiempo_estimado, observaciones?` |
| PUT | `/{id}` | Edita (mismos campos) |
| DELETE | `/{id}` | Elimina (409 si tiene viajes asociados) |

Validaciones: distancia mayor que 0; destino distinto del origen; ruta duplicada (mismo origen y destino).

### Programación de viajes

| Método | Ruta | Descripción |
|---|---|---|
| GET | `/programaciones` | Lista. Filtros: `?conductor_id=&vehiculo_id=&estado=&fecha=` |
| GET | `/programaciones/{id}` | Detalle |
| POST | `/programaciones` | Programa. Campos: `conductor_id, vehiculo_id, ruta_id, fecha_salida, hora_salida, fecha_estimada_llegada, observaciones?` |
| PUT | `/programaciones/{id}` | Reprograma (solo viajes en estado `programado`; 409 si no) |

Validaciones: conductor no inactivo; vehículo fuera de mantenimiento; licencia vigente hasta la llegada;
sin cruce de fechas para el conductor ni el vehículo; salida no anterior a hoy.

## ms-viajes · `/api/viajes`

`{id}` es el id de la programación.

| Método | Ruta | Descripción |
|---|---|---|
| GET | `/salud` | Estado del servicio |
| GET | `/` | Lista de viajes. Filtros: `?estado=&fecha=&conductor_id=&vehiculo_id=` |
| GET | `/{id}` | Detalle |
| GET | `/{id}/seguimiento` | Historial: estados y novedades |
| POST | `/{id}/iniciar` | Inicia un viaje programado. Cuerpo opcional: `{novedad}` |
| POST | `/{id}/finalizar` | Finaliza un viaje en curso. Cuerpo opcional: `{novedad}` |
| PATCH | `/{id}/estado` | `{estado, novedad?}`. La novedad es obligatoria para `retrasado` y `cancelado` |
| POST | `/{id}/novedades` | `{tipo, descripcion}`; tipo: `retraso`, `incidente`, `observacion`, `cambio_operativo` |

Estados: `programado → en_transito ⇄ retrasado → finalizado`; `cancelado` desde cualquier estado activo.
Validaciones: no se inicia un viaje cancelado; no se finaliza uno no iniciado; la programación debe existir (404).
