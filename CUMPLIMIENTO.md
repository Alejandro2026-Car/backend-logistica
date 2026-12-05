# Cumplimiento del enunciado · LogiTrans Express

Para cada requisito del enunciado (Ejercicio 3), dónde está implementado en el backend.
El frontend tiene su propia tabla en el README de `frontend-logistica`.

## 8.1 ms-auth · Autenticación

| Requisito | Dónde |
|---|---|
| Iniciar sesión con usuario o correo y contraseña; genera un token simple, actualiza la sesión y devuelve datos al frontend | `POST /api/auth/login` · `AuthController::login` |
| Credenciales incorrectas devuelven un error | `401` "Credenciales incorrectas" (`403` si el usuario está inactivo) |
| Cerrar sesión: el backend invalida el token | `POST /api/auth/logout` · borra el token y apaga `sesion_activa` |
| Los microservicios validan existencia del token y sesión activa; no hay acceso sin autenticar | `app/Middleware/AuthMiddleware.php` en los 5 servicios (`401`) |

## 8.2 ms-conductores

| Requisito | Dónde |
|---|---|
| Crear con nombres, apellidos, documento, teléfono, correo, licencia, categoría y vencimiento | `POST /api/conductores` · `ConductorController::store` |
| Editar información personal, licencia y estado | `PUT /api/conductores/{id}` |
| Listar y buscar por documento, licencia y estado | `GET /api/conductores?documento=&licencia=&estado=` · `Conductor::scopeFiltrar` |
| Cambiar estado (disponible, en ruta, inactivo) | `PATCH /api/conductores/{id}/estado` |
| No permitir documentos ni licencias duplicados | `Conductor::validar` → `422` con el campo en `errors` |
| Validar fechas de vencimiento | `Conductor::validar`: formato `AAAA-MM-DD` y licencia no vencida |

## 8.3 ms-vehiculos

| Requisito | Dónde |
|---|---|
| Crear con placa, tipo, capacidad, modelo, marca y estado | `POST /api/vehiculos` · `VehiculoController::store` |
| Editar capacidad, estado e información general | `PUT /api/vehiculos/{id}` y `PATCH /api/vehiculos/{id}/estado` |
| Listar y buscar por placa, estado y tipo | `GET /api/vehiculos?placa=&estado=&tipo=` |
| Estados: disponible, en ruta, mantenimiento, inactivo | `Vehiculo::ESTADOS` |
| No permitir placas duplicadas; capacidad mayor a cero | `Vehiculo::validar` |

## 8.4.1 ms-rutas · Rutas

| Requisito | Dónde |
|---|---|
| Crear con origen, destino, distancia, tiempo estimado y observaciones | `POST /api/rutas` · `RutaController::store` |
| Editar distancia, tiempo estimado y observaciones | `PUT /api/rutas/{id}` |
| Listar, buscar por ciudad y consultar tiempos estimados | `GET /api/rutas?ciudad=&origen=&destino=` (la respuesta incluye `tiempo_estimado`) |
| No permitir rutas duplicadas; distancia mayor a cero | `Ruta::validar` |

## 8.4.2 ms-rutas · Programación de viajes

| Requisito | Dónde |
|---|---|
| Programar con conductor, vehículo, ruta, fecha y hora de salida, llegada estimada y observaciones | `POST /api/rutas/programaciones` · `ProgramacionController::store` |
| Listar y buscar por conductor, vehículo, estado y fecha | `GET /api/rutas/programaciones?conductor_id=&vehiculo_id=&estado=&fecha=` |
| Reprogramar fechas, conductor, vehículo y observaciones | `PUT /api/rutas/programaciones/{id}` (solo viajes en estado programado) |
| No permitir vehículos en mantenimiento ni conductores inactivos | `ProgramacionViaje::validar` |
| Validar disponibilidad de conductor y de vehículo | `ProgramacionViaje::hayCruce`: sin viajes activos con fechas solapadas |

## 8.5 ms-viajes · Viajes y seguimiento

| Requisito | Dónde |
|---|---|
| Iniciar un viaje programado | `POST /api/viajes/{id}/iniciar` · `ViajeController::iniciar` |
| Actualizar el estado del viaje | `PATCH /api/viajes/{id}/estado` |
| Registrar retrasos, incidentes, observaciones y cambios operativos | `POST /api/viajes/{id}/novedades` · `Seguimiento::TIPOS` |
| Finalizar el viaje | `POST /api/viajes/{id}/finalizar` |
| Estados: programado, en tránsito, retrasado, finalizado, cancelado | `ProgramacionViaje::ESTADOS` y `TRANSICIONES` |
| Consultar historial, novedades y estados | `GET /api/viajes/{id}/seguimiento` |
| No iniciar viajes cancelados | `ProgramacionViaje::errorAlIniciar` / `errorDeTransicion` → `409` |
| No finalizar viajes no iniciados | `ProgramacionViaje::errorDeTransicion` → `409` |
| Validar existencia de la programación | `ViajeController` → `404` si no existe |

## 10 Autenticación

Token simple + validación de sesión en base de datos: la tabla `usuarios` guarda `token` y `sesion_activa`;
cada servicio los comprueba en `AuthMiddleware`.

## 11 Requerimientos técnicos

| Requisito | Dónde |
|---|---|
| Arquitectura REST con respuestas JSON | Rutas por recurso y verbo HTTP; `app/Views/JsonView.php` con formato único |
| Composer, Slim y Eloquent | `composer.json` de cada servicio (`slim/slim`, `illuminate/database`) |
| Organización modular | Un proyecto por microservicio, con `app/{Controllers,Models,Middleware,Config,Routes}` y `public/index.php`, como la estructura sugerida |
| MVC (indicación del profesor) | Modelos = `app/Models`; Vistas = `app/Views` (JSON); Controladores = `app/Controllers` |
| Una sola base de datos (indicación del profesor) | `db_logistica`, `database/schema.sql`; cada servicio con su propia conexión (`.env`) |

Se agregaron además `app/Views` y, en `ms-viajes`, `app/Services`.

## 12 Entregables

| Requisito | Estado |
|---|---|
| Repositorio del frontend y repositorio solo del backend | `frontend-logistica` y `backend-logistica` |
| Documentación de los endpoints | `ENDPOINTS.md` y el README de cada servicio |
| Sin `vendor` ni `composer.lock` en los repositorios | `.gitignore` (también excluye `.env`; se entrega `.env.example`) |
| Formato de commit `Usuario: [mensaje]` y un commit por día | Historial de commits de cada repositorio |

## Funciones adicionales (no pedidas por el enunciado)

- Eliminar conductores, vehículos y rutas, bloqueado si tienen viajes asociados.
- `ms-viajes` sincroniza el estado de la programación, el conductor y el vehículo al iniciar, finalizar o cancelar (se desactiva con `SINCRONIZAR_RECURSOS=false`).
- `verificar_entorno.php`, `importar_base_datos.bat` y `pruebas_api.http` para instalar y probar.
