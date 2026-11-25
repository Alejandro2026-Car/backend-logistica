# ms-viajes

Microservicio de **viajes** de LogiTrans Express.
PHP 8+ · Slim 4 · Eloquent ORM · MySQL (`db_viajes`) · puerto **8005**.

## Puesta en marcha

```bash
composer install
copy .env.example .env        # (Linux/Mac: cp .env.example .env)
# importar database/schema.sql en MySQL
php -S localhost:8005 -t public
```

Comprobar: <http://localhost:8005/api/viajes/salud>

## Endpoints

| Método | Ruta | Token | Descripción |
|---|---|---|---|
| GET | `/api/viajes/salud` | No | Estado del servicio y de la BD |

_(Se irá completando con cada avance.)_
