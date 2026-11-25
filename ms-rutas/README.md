# ms-rutas

Microservicio de **rutas** de LogiTrans Express.
PHP 8+ · Slim 4 · Eloquent ORM · MySQL (`db_rutas`) · puerto **8004**.

## Puesta en marcha

```bash
composer install
copy .env.example .env        # (Linux/Mac: cp .env.example .env)
# importar database/schema.sql en MySQL
php -S localhost:8004 -t public
```

Comprobar: <http://localhost:8004/api/rutas/salud>

## Endpoints

| Método | Ruta | Token | Descripción |
|---|---|---|---|
| GET | `/api/rutas/salud` | No | Estado del servicio y de la BD |

_(Se irá completando con cada avance.)_
