# Arquitectura · LogiTrans Express

Documento de apoyo para entender (y explicar) cómo está construido el sistema y por qué se tomaron ciertas decisiones.

## 1. Vista general

```
                    ┌─────────────────────────┐
                    │  frontend-logistica     │   HTML + CSS + JavaScript Vanilla (MVC)
                    └───────────┬─────────────┘
          fetch (JSON) + header Authorization: Bearer <token>
   ┌───────────┬────────────┬───┴───────┬────────────┬────────────┐
   ▼           ▼            ▼           ▼            ▼
 ms-auth   ms-conductores  ms-vehiculos  ms-rutas   ms-viajes        Slim 4 + Eloquent (MVC)
 :8001       :8002          :8003        :8004       :8005
   │           │              │            │           │
 db_auth  db_conductores  db_vehiculos  db_rutas   db_viajes          una base de datos por servicio
```

- El frontend habla **directamente con cada microservicio**. No hay gateway ni llamadas HTTP entre servicios.
- Cada servicio es un proyecto Slim independiente, con su propio `composer.json`, `.env` y base de datos.

## 2. Cómo atiende una petición cualquier microservicio

```
Petición ─► CorsMiddleware ─► Rutas (Slim) ─► AuthMiddleware ─► Controlador ─► Modelo ─► Vista (JSON)
                                                  │                              │
                                           ¿token válido?               reglas de negocio
                                           401 si no                    y base de datos
```

| Capa MVC | Carpeta | Qué hace |
|---|---|---|
| Modelo | `app/Models` | Tablas (Eloquent), búsquedas y **reglas de negocio** (validaciones) |
| Vista | `app/Views` | Da forma al JSON que sale (la API no devuelve HTML) |
| Controlador | `app/Controllers` | Lee la petición, pregunta al modelo y responde con la vista |
| (apoyo) | `app/Middleware` | CORS y validación del token |
| (apoyo) | `app/Services` | Solo en `ms-viajes`: cambios que tocan varias bases a la vez |

El frontend sigue el mismo patrón: `js/models` (datos y llamadas a la API), `js/views` (DOM) y `js/controllers` (eventos).

## 3. Autenticación

1. `POST /api/auth/login` genera un token aleatorio y lo guarda en `usuarios.token` con `sesion_activa = 1`.
2. El frontend guarda el token y lo envía en cada petición.
3. Cada microservicio ejecuta `AuthMiddleware`: busca el token en `db_auth.usuarios` y exige sesión activa y usuario activo.
4. `POST /api/auth/logout` borra el token y apaga la sesión.

Cada usuario tiene **un solo token**: iniciar sesión en otro lugar cierra la sesión anterior.

## 4. Lectura entre bases de datos (decisión de diseño)

El enunciado pide que cada servicio tenga su propia base de datos y que no haya comunicación entre servicios.
Pero varias reglas necesitan datos de otro servicio. Para cumplir ambas cosas, un servicio puede abrir una
**conexión extra de solo lectura** a la base de otro (se configura en su `.env`, prefijos `AUTH_DB_`, `RUTAS_DB_`…):

| Servicio | Lee de | Para qué |
|---|---|---|
| todos (menos ms-auth) | `db_auth` | Validar el token |
| ms-rutas | `db_conductores`, `db_vehiculos` | Validar estado, licencia y disponibilidad al programar |
| ms-conductores, ms-vehiculos | `db_rutas` | Impedir eliminar registros con viajes asociados |
| ms-viajes | `db_rutas`, `db_conductores`, `db_vehiculos` | Comprobar la programación y mostrar nombres |

**Excepción, con escritura:** `ms-viajes` también *actualiza* el estado de la programación (`db_rutas`) y el del
conductor y el vehículo (`en_ruta` / `disponible`). Todo ese código está en `ms-viajes/app/Services`, y las
escrituras sobre conductores y vehículos se apagan con `SINCRONIZAR_RECURSOS=false`.

No hay llaves foráneas entre bases (MySQL no las permite entre bases distintas): la integridad se comprueba en el código.

## 5. Estados de un viaje

```
programado ──iniciar──► en_transito ◄──────► retrasado
    │                       │                    │
    │                       └───► finalizado ◄───┘        (finalizado y cancelado: definitivos)
    └──────► cancelado ◄────────────┴────────────┘
```

- Programar y reprogramar ocurre en `ms-rutas`; todo lo que sigue, en `ms-viajes`.
- Al **iniciar**: la programación pasa a `en_transito`, y conductor y vehículo a `en_ruta`.
- Al **finalizar o cancelar** un viaje en curso: ambos vuelven a `disponible`.
- Cada cambio y cada novedad quedan en `db_viajes.seguimientos_viajes` (el historial).
- El tipo de una novedad se guarda como prefijo del texto (`[Incidente] …`), porque la tabla solo tiene un campo de texto.

## 6. Reglas de negocio destacadas

- **Disponibilidad:** un conductor o vehículo no puede tener dos viajes activos con fechas que se solapen.
  La comparación es por **días completos**, porque la tabla guarda la hora de salida pero no la de llegada.
- **Licencia:** debe seguir vigente hasta la fecha estimada de llegada del viaje.
- **Eliminar** conductores, vehículos y rutas con viajes asociados está bloqueado; se recomienda pasarlos a inactivo.
- Los viajes **no se eliminan**: se cancelan, para conservar el historial.

## 7. Limitaciones conocidas

- Las contraseñas del script de datos están en texto plano; el login las acepta así y también si se guardan con `password_hash`.
- Los cambios que tocan varias bases (por ejemplo iniciar un viaje) **no son una transacción única**: si una de las escrituras fallara a mitad de camino, las bases podrían quedar desincronizadas.
- La detección de cruces no considera horas (solo días).
- El viaje 1 de los datos de ejemplo trae un historial que no coincide con su estado (`programado`); es solo dato de muestra.
