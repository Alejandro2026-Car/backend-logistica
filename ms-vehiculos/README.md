# ms-vehiculos

Microservicio de **vehiculos** de LogiTrans Express.
PHP 8+ · Slim 4 · Eloquent ORM · MySQL (`db_vehiculos`) · puerto **8003**.

## Puesta en marcha

```bash
composer install
copy .env.example .env        # (Linux/Mac: cp .env.example .env)
# importar database/schema.sql en MySQL
php -S localhost:8003 -t public
```

Comprobar: <http://localhost:8003/api/vehiculos/salud>

## Endpoints

| Método | Ruta | Token | Descripción |
|---|---|---|---|
| GET | `/api/vehiculos/salud` | No | Estado del servicio y de la BD |

_(Se irá completando con cada avance.)_
