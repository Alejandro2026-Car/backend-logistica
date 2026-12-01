<?php

/**
 * Verificador del entorno del backend.
 * Uso (dentro de la carpeta backend-logistica):   php verificar_entorno.php
 *
 * Comprueba: version de PHP, extensiones, carpeta vendor, archivo .env, que no falten
 * variables respecto a .env.example y que MySQL responda con cada base de datos configurada.
 */

declare(strict_types=1);

$ok = 0;
$fallos = 0;

function linea(bool $bien, string $texto, string $ayuda = ''): void
{
    global $ok, $fallos;

    if ($bien) {
        $ok++;
        echo "  [OK]    $texto\n";
        return;
    }

    $fallos++;
    echo "  [FALLA] $texto\n";
    if ($ayuda !== '') {
        echo "          -> $ayuda\n";
    }
}

function leerEnv(string $ruta): array
{
    $vars = [];

    foreach (file($ruta, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $linea) {
        $linea = trim($linea);

        if ($linea === '' || $linea[0] === '#' || !str_contains($linea, '=')) {
            continue;
        }

        [$clave, $valor] = explode('=', $linea, 2);
        $valor = trim($valor);

        if (strlen($valor) >= 2 && ($valor[0] === "'" || $valor[0] === '"') && substr($valor, -1) === $valor[0]) {
            $valor = substr($valor, 1, -1);
        }

        $vars[trim($clave)] = $valor;
    }

    return $vars;
}

// Conexiones que necesita cada microservicio (prefijo de las variables del .env)
$servicios = [
    'ms-auth'        => ['DB'],
    'ms-conductores' => ['DB', 'AUTH_DB', 'RUTAS_DB'],
    'ms-vehiculos'   => ['DB', 'AUTH_DB', 'RUTAS_DB'],
    'ms-rutas'       => ['DB', 'AUTH_DB', 'CONDUCTORES_DB', 'VEHICULOS_DB'],
    'ms-viajes'      => ['DB', 'AUTH_DB', 'RUTAS_DB', 'CONDUCTORES_DB', 'VEHICULOS_DB'],
];

echo "\n=== PHP ===\n";
linea(version_compare(PHP_VERSION, '8.0.0', '>='), 'PHP ' . PHP_VERSION . ' (se requiere 8.0 o superior)');

foreach (['pdo_mysql', 'mbstring', 'openssl', 'json'] as $extension) {
    linea(
        extension_loaded($extension),
        "Extension $extension",
        'Abra php.ini (' . (php_ini_loaded_file() ?: 'no encontrado') . ") y quite el ; de la linea extension=$extension"
    );
}

foreach ($servicios as $servicio => $conexiones) {
    echo "\n=== $servicio ===\n";
    $carpeta = __DIR__ . DIRECTORY_SEPARATOR . $servicio;

    if (!is_dir($carpeta)) {
        linea(false, "Carpeta $servicio", 'No existe junto a este script');
        continue;
    }

    linea(
        is_file("$carpeta/vendor/autoload.php"),
        'Dependencias instaladas (vendor)',
        "Ejecute:  cd $servicio  y luego  composer install"
    );

    $rutaEnv = "$carpeta/.env";
    if (!is_file($rutaEnv)) {
        linea(false, 'Archivo .env', "Ejecute:  cd $servicio  y luego  copy .env.example .env");
        continue;
    }
    linea(true, 'Archivo .env');

    $env = leerEnv($rutaEnv);

    // Variables que estan en .env.example y faltan en .env
    if (is_file("$carpeta/.env.example")) {
        $faltan = array_diff(array_keys(leerEnv("$carpeta/.env.example")), array_keys($env));
        linea(
            count($faltan) === 0,
            'Variables del .env completas',
            'Faltan en .env: ' . implode(', ', $faltan) . '  (copielas desde .env.example)'
        );
    }

    foreach ($conexiones as $prefijo) {
        $base = $env[$prefijo . '_DATABASE'] ?? '';

        if ($base === '') {
            linea(false, "Conexion $prefijo", "Falta {$prefijo}_DATABASE en el .env");
            continue;
        }

        try {
            new PDO(
                sprintf(
                    'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
                    $env[$prefijo . '_HOST'] ?? '127.0.0.1',
                    $env[$prefijo . '_PORT'] ?? '3306',
                    $base
                ),
                $env[$prefijo . '_USERNAME'] ?? 'root',
                $env[$prefijo . '_PASSWORD'] ?? '',
                [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_TIMEOUT => 3]
            );
            linea(true, "Base de datos $base conecta ($prefijo)");
        } catch (PDOException $e) {
            linea(
                false,
                "Base de datos $base no conecta ($prefijo)",
                'Revise que MySQL este encendido, el usuario y la clave del .env y que importo el schema.sql. Detalle: '
                    . strtok($e->getMessage(), "\n")
            );
        }
    }
}

echo "\n----------------------------------------\n";
echo "Resultado: $ok correctos, $fallos con problemas\n";
echo $fallos === 0
    ? "Todo listo. Puede iniciar los servicios.\n\n"
    : "Corrija las lineas [FALLA] y vuelva a ejecutar:  php verificar_entorno.php\n\n";

exit($fallos === 0 ? 0 : 1);
