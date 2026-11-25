# ms-conductores

Microservicio de **conductores** de LogiTrans Express.
PHP 8+ · Slim 4 · Eloquent ORM · MySQL (`db_conductores`) · puerto **8002**.

## Puesta en marcha

```bash
composer install
copy .env.example .env        # (Linux/Mac: cp .env.example .env)
# importar database/schema.sql en MySQL
php -S localhost:8002 -t public
```

Comprobar: <http://localhost:8002/api/conductores/salud>

## Endpoints

| Método | Ruta | Token | Descripción |
|---|---|---|---|
| GET | `/api/conductores/salud` | No | Estado del servicio y de la BD |

_(Se irá completando con cada avance.)_
