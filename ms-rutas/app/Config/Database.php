<?php

namespace App\Config;

use Illuminate\Database\Capsule\Manager as Capsule;

class Database
{
    /**
     * Conexiones adicionales de SOLO LECTURA a bases de otros microservicios.
     * Cada una existe únicamente si su variable XXX_DATABASE está definida en el .env.
     *   prefijo del .env => nombre de la conexión en Eloquent
     */
    private const CONEXIONES_EXTRA = [
        'AUTH_DB'        => 'auth',
        'CONDUCTORES_DB' => 'conductores',
        'VEHICULOS_DB'   => 'vehiculos',
        'RUTAS_DB'       => 'rutas',
    ];

    public static function conectar(): void
    {
        $capsule = new Capsule();

        // Conexión principal: la base de datos propia de este microservicio
        $capsule->addConnection(self::configuracion('DB'));

        foreach (self::CONEXIONES_EXTRA as $prefijo => $nombre) {
            if (!empty($_ENV[$prefijo . '_DATABASE'])) {
                $capsule->addConnection(self::configuracion($prefijo), $nombre);
            }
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
