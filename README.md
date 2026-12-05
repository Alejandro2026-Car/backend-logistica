# backend-logistica

Backend de **LogiTrans Express**: 5 microservicios independientes (PHP 8+, Slim 4, Eloquent ORM, MySQL).
Cada uno tiene su propia carpeta, su propio `composer.json` y su propio `.env`.

| Microservicio | Puerto | Tablas propias | Prefijo de rutas |
|---|---|---|---|
| ms-auth | 8001 | `usuarios` | `/api/auth` |
| ms-conductores | 8002 | `conductores` | `/api/conductores` |
| ms-vehiculos | 8003 | `vehiculos` | `/api/vehiculos` |
| ms-rutas | 8004 | `rutas`, `programaciones_viajes` | `/api/rutas` |
| ms-viajes | 8005 | `seguimientos_viajes` | `/api/viajes` |

Los 5 servicios comparten **una sola base de datos, `db_logistica`**, cada uno con su propia conexión (su `.env`).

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
4. **Base de datos:** encienda MySQL e importe `database/schema.sql` (crea `db_logistica`, sus 6 tablas y datos de ejemplo), de cualquiera de estas formas:
   - `importar_base_datos.bat` (Windows; pide confirmación porque reemplaza los datos), o
   - phpMyAdmin → *Importar* → elegir `database/schema.sql`, o
   - `mysql -u root < database/schema.sql`.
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
| `"base_datos":"sin conexión"` (HTTP 503) | MySQL apagado, `.env` con usuario o clave incorrectos, o falta importar la base de datos. |
| `Table 'db_logistica.xxx' doesn't exist` o `Unknown database` | Falta importar `database/schema.sql`. |
| El servicio no conecta aunque MySQL está encendido | Revise `DB_DATABASE=db_logistica` y la clave en el `.env`; ejecute `php verificar_entorno.php`. |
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
│   └── Config/Database.php Conexión Eloquent (datos tomados del .env)
└── .env, composer.json

database/schema.sql         (en la raíz del backend) base db_logistica con las 6 tablas
```

La API no devuelve HTML, por eso la **Vista** es la capa que da forma al JSON. La interfaz visual
(también en MVC) está en el repositorio `frontend-logistica`.

Formato de respuesta de todos los servicios:

```json
{ "success": true, "message": "texto", "data": {} }
```

## Documentación

- [CUMPLIMIENTO.md](CUMPLIMIENTO.md): para cada requisito del enunciado, dónde está implementado.
- [ARQUITECTURA.md](ARQUITECTURA.md): cómo está construido y por qué (token, lectura entre bases, estados de un viaje, limitaciones).
- [ENDPOINTS.md](ENDPOINTS.md): resumen de los endpoints de los 5 servicios.
- Detalle por servicio:
  [ms-auth](ms-auth/README.md) · [ms-conductores](ms-conductores/README.md) · [ms-vehiculos](ms-vehiculos/README.md) · [ms-rutas](ms-rutas/README.md) · [ms-viajes](ms-viajes/README.md)
- `pruebas_api.http`: peticiones de prueba listas (extensión REST Client de VS Code).
