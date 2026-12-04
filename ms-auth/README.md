# ms-auth

Microservicio de autenticación de **LogiTrans Express**.
PHP 8+ · Slim 4 · Eloquent ORM · MySQL (`db_logistica`, tabla `usuarios`) · puerto **8001**.

## Puesta en marcha

```bash
composer install
copy .env.example .env        # (Linux/Mac: cp .env.example .env)
# importar ../database/schema.sql en MySQL (una sola vez para todo el backend)
php -S localhost:8001 -t public
```

Comprobar: <http://localhost:8001/api/auth/salud>

## Formato de respuesta (igual en todos los microservicios)

```json
{ "success": true, "message": "texto", "data": {} }
```

## Endpoints

| Método | Ruta | Token | Descripción |
|---|---|---|---|
| GET | `/api/auth/salud` | No | Estado del servicio y de la BD |
| POST | `/api/auth/login` | No | Inicia sesión y devuelve token |
| POST | `/api/auth/logout` | Sí | Invalida el token |
| GET | `/api/auth/validar` | Sí | Confirma que la sesión sigue activa |

### POST /api/auth/login

```json
{ "usuario": "admin", "contrasena": "admin123" }
```
`usuario` acepta nombre de usuario **o** correo.

Respuesta 200:
```json
{
  "success": true,
  "message": "Inicio de sesión correcto",
  "data": {
    "token": "a1b2c3...",
    "usuario": { "id": 1, "nombre": "Administrador General", "correo": "admin@logitrans.com", "usuario": "admin", "rol": "administrador" }
  }
}
```
Errores: `422` campos vacíos · `401` credenciales incorrectas · `403` usuario inactivo.

### Rutas protegidas

Enviar el header `Authorization: Bearer <token>`. Si falta o la sesión no está activa → `401`.

## Usuarios de prueba

| usuario | contraseña | rol |
|---|---|---|
| admin | admin123 | administrador |
| logistica | logistica123 | logistica |
