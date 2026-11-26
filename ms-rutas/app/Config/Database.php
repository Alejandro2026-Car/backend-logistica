<?php

namespace App\Config;

use Illuminate\Database\Capsule\Manager as Capsule;

class Database
{
    public static function conectar(): void
    {
        $capsule = new Capsule();

        // Conexión principal: la base de datos propia de este microservicio
        $capsule->addConnection(self::configuracion('DB'));

        // Conexión "auth" (solo lectura): permite validar el token contra db_auth
        // sin llamar al otro microservicio. Solo existe si AUTH_DB_DATABASE está definido.
        if (!empty($_ENV['AUTH_DB_DATABASE'])) {
            $capsule->addConnection(self::configuracion('AUTH_DB'), 'auth');
        }

        $capsule->setAsGlobal();
        $capsule->bootEloquent();
    }

    private static function configuracion(string $prefijo): array
    {
        return [
            'driver'    => 'mysql',
            'host'      => $_ENV[$prefijo . '_HOST'] ?? '127.0.0.1',
            'port'      => $_ENV[$prefijo . '_PORT'] ?? '3306',
            'database'  => $_ENV[$prefijo . '_DATABASE'] ?? '',
            'username'  => $_ENV[$prefijo . '_USERNAME'] ?? 'root',
            'password'  => $_ENV[$prefijo . '_PASSWORD'] ?? '',
            'charset'   => 'utf8mb4',
            'collation' => 'utf8mb4_unicode_ci',
            'prefix'    => '',
        ];
    }
}
