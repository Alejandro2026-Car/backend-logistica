# backend-logistica

Backend de **LogiTrans Express**: 5 microservicios independientes (PHP 8+, Slim 4, Eloquent ORM, MySQL).
Cada uno tiene su propia carpeta, su propio `composer.json`, su propio `.env` y su propia base de datos.

| Microservicio | Puerto | Base de datos | Prefijo de rutas |
|---|---|---|---|
| ms-auth | 8001 | db_auth | `/api/auth` |
| ms-conductores | 8002 | db_conductores | `/api/conductores` |
| ms-vehiculos | 8003 | db_vehiculos | `/api/vehiculos` |
| ms-rutas | 8004 | db_rutas | `/api/rutas` |
| ms-viajes | 8005 | db_viajes | `/api/viajes` |

## Arquitectura (MVC sobre Slim)

Cada microservicio sigue la misma estructura:

```
ms-xxx/
├── public/index.php        Punto de entrada: Slim, CORS, errores en JSON
├── app/
│   ├── Models/             MODELO: Eloquent + reglas de negocio
│   ├── Views/              VISTA: representación JSON (JsonView + una vista por entidad)
│   ├── Controllers/        CONTROLADOR: petición → modelo → vista
│   ├── Middleware/         CORS y validación de token
│   ├── Routes/api.php      Rutas de Slim
│   └── Config/Database.php Conexión Eloquent (propia + db_auth de solo lectura)
└── database/schema.sql
```

La API no devuelve HTML, por eso la **Vista** es la capa que da forma al JSON. La interfaz visual
(también en MVC) está en el repositorio `frontend-logistica`.

## Puesta en marcha

0. `php verificar_entorno.php` revisa PHP, `vendor`, los `.env` y las conexiones a MySQL (úsalo después de instalar o ante cualquier error).
1. `instalar_dependencias.bat` → ejecuta `composer install` en cada microservicio y crea su `.env`.
2. Ajustar `DB_PASSWORD` y `AUTH_DB_PASSWORD` en cada `.env` si MySQL tiene contraseña.
3. Importar el `database/schema.sql` de cada microservicio en MySQL.
4. `iniciar_servicios.bat` (Windows) o `./iniciar_servicios.sh` (Linux/Mac).
5. Comprobar `http://localhost:8001/api/auth/salud` (y los puertos 8002 a 8005).

## Formato de respuesta (todos los servicios)

```json
{ "success": true, "message": "texto", "data": {} }
```

## Documentación de endpoints

Cómo está construido y por qué: [ARQUITECTURA.md](ARQUITECTURA.md). Resumen de todos los servicios en [ENDPOINTS.md](ENDPOINTS.md). Detalle por servicio:

Cada microservicio documenta sus endpoints en su propio README:
[ms-auth](ms-auth/README.md) · [ms-conductores](ms-conductores/README.md) · [ms-vehiculos](ms-vehiculos/README.md) · [ms-rutas](ms-rutas/README.md) · [ms-viajes](ms-viajes/README.md)

## Pruebas manuales

`pruebas_api.http` (extensión REST Client de VS Code).
