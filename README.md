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

El frontend está en el repositorio `frontend-logistica`.

## Requisitos

- **PHP 8.0 o superior** (probado con 8.2) con las extensiones `pdo_mysql`, `mbstring`, `openssl`, `json` y **`zip`**
  (Composer necesita `zip` para descargar las librerías).
- **Composer 2**.
- **MySQL o MariaDB** (por ejemplo, el que trae XAMPP).
- **Git**.

Comprobar en una terminal: `php -v` y `composer -V` deben mostrar una versión.
Si dicen "no se reconoce", agregue `C:\xampp\php` (o la carpeta de su PHP) al PATH de Windows y abra una terminal nueva.

Con XAMPP, las extensiones se activan en `C:\xampp\php\php.ini`: quite el `;` del inicio de las líneas
`extension=zip`, `extension=mbstring`, `extension=openssl` y `extension=pdo_mysql`.

## Instalación (una sola vez)

1. **Clonar** este repositorio.
2. **Dependencias y `.env`:** ejecute `instalar_dependencias.bat`. Por cada microservicio crea su `.env`
   (copia de `.env.example`) y ejecuta `composer install`.
   A mano, dentro de cada `ms-xxx`: `composer install` y `copy .env.example .env` (en Linux/Mac, `cp`).
3. **Contraseña de MySQL:** en XAMPP, `root` no tiene contraseña y no hay que cambiar nada. Si la suya tiene,
   escríbala en las líneas `*_PASSWORD` de cada `.env`.
4. **Bases de datos:** encienda MySQL e importe los 5 scripts, de cualquiera de estas formas:
   - `importar_bases.bat` (Windows; pide confirmación porque reemplaza los datos), o
   - phpMyAdmin → *Importar* → elegir cada `ms-xxx/database/schema.sql`, o
   - `mysql -u root < ms-auth/database/schema.sql` (y lo mismo con los otros 4).
5. **Verificar:** `php verificar_entorno.php` debe terminar con "Todo listo". Cada línea `[FALLA]` indica cómo corregirla.

## Uso diario

1. Encender **MySQL**.
2. `iniciar_servicios.bat` (Windows) o `./iniciar_servicios.sh` (Linux/Mac): abre los 5 servicios, uno por ventana. No cierre las ventanas.
3. Comprobar `http://localhost:8001/api/auth/salud` (y los puertos 8002 a 8005): deben mostrar `"success":true`.
4. Abrir el frontend (ver el README de `frontend-logistica`).

Para apagar: `Ctrl + C` en cada ventana (o cerrarlas).

## Usuarios de prueba

| Usuario | Contraseña | Rol |
|---|---|---|
| `admin` | `admin123` | administrador |
| `logistica` | `logistica123` | logistica |

Cada usuario tiene **un solo token**: iniciar sesión con el mismo usuario en otro lugar cierra la sesión anterior.

## Solución de problemas

| Síntoma | Causa y solución |
|---|---|
| `Failed opening required ... vendor/autoload.php` | Falta `composer install` en ese microservicio. |
| `The zip extension and unzip/7z commands are both missing` | Active `extension=zip` en `php.ini` y repita `composer install`. |
| `"base_datos":"sin conexión"` (HTTP 503) | MySQL apagado, `.env` con usuario o clave incorrectos, o falta importar esa base. |
| `Database connection [xxx] not configured` | Faltan variables en el `.env` de ese servicio. Compárelo con `.env.example` o ejecute `php verificar_entorno.php`. |
| `Address already in use` | Ese puerto ya está ocupado: cierre la ventana anterior de ese servicio. |
| `401 Sesión inválida o expirada` | El token ya no es válido (otro inicio de sesión o cierre de sesión). Inicie sesión de nuevo. |
| `php` / `composer` "no se reconoce" | Agregue sus carpetas al PATH y abra una terminal nueva. |
| REST Client: "The connection was rejected" | Use `127.0.0.1` en lugar de `localhost` en `pruebas_api.http`, o revise que el servicio esté encendido. |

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
│   └── Config/Database.php Conexión Eloquent (propia + conexiones de solo lectura a otras bases)
└── database/schema.sql
```

La API no devuelve HTML, por eso la **Vista** es la capa que da forma al JSON. La interfaz visual
(también en MVC) está en el repositorio `frontend-logistica`.

Formato de respuesta de todos los servicios:

```json
{ "success": true, "message": "texto", "data": {} }
```

## Documentación

- [ARQUITECTURA.md](ARQUITECTURA.md): cómo está construido y por qué (token, lectura entre bases, estados de un viaje, limitaciones).
- [ENDPOINTS.md](ENDPOINTS.md): resumen de los endpoints de los 5 servicios.
- Detalle por servicio:
  [ms-auth](ms-auth/README.md) · [ms-conductores](ms-conductores/README.md) · [ms-vehiculos](ms-vehiculos/README.md) · [ms-rutas](ms-rutas/README.md) · [ms-viajes](ms-viajes/README.md)
- `pruebas_api.http`: peticiones de prueba listas (extensión REST Client de VS Code).
