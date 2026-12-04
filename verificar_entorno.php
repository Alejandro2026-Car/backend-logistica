<?php

/**
 * Verificador del entorno del backend.
 * Uso (dentro de la carpeta backend-logistica):   php verificar_entorno.php
 *
 * Comprueba: version de PHP, extensiones, carpeta vendor, archivo .env, que no falten
 * variables respecto a .env.example, que MySQL responda y que existan las 6 tablas.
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

$servicios = ['ms-auth', 'ms-conductores', 'ms-vehiculos', 'ms-rutas', 'ms-viajes'];
$tablas = ['usuarios', 'conductores', 'vehiculos', 'rutas', 'programaciones_viajes', 'seguimientos_viajes'];
$basesUsadas = [];

echo "\n=== PHP ===\n";
linea(version_compare(PHP_VERSION, '8.0.0', '>='), 'PHP ' . PHP_VERSION . ' (se requiere 8.0 o superior)');

foreach (['pdo_mysql', 'mbstring', 'openssl', 'json'] as $extension) {
    linea(
        extension_loaded($extension),
        "Extension $extension",
        'Abra php.ini (' . (php_ini_loaded_file() ?: 'no encontrado') . ") y quite el ; de la linea extension=$extension"
    );
}

foreach ($servicios as $servicio) {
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

    $base = $env['DB_DATABASE'] ?? '';

    if ($base === '') {
        linea(false, 'Base de datos', 'Falta DB_DATABASE en el .env (debe ser db_logistica)');
        continue;
    }
    $basesUsadas[$base] = true;

    try {
        $pdo = new PDO(
            sprintf(
                'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
                $env['DB_HOST'] ?? '127.0.0.1',
                $env['DB_PORT'] ?? '3306',
                $base
            ),
            $env['DB_USERNAME'] ?? 'root',
            $env['DB_PASSWORD'] ?? '',
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_TIMEOUT => 3]
        );
        linea(true, "Base de datos $base conecta");

        $existentes = $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
        $faltanTablas = array_diff($tablas, $existentes);
        linea(
            count($faltanTablas) === 0,
            'Las 6 tablas existen',
            'Faltan: ' . implode(', ', $faltanTablas) . '. Importe database/schema.sql (importar_base_datos.bat o phpMyAdmin)'
        );
    } catch (PDOException $e) {
        linea(
            false,
            "Base de datos $base no conecta",
            'Revise que MySQL este encendido, el usuario y la clave del .env y que importo database/schema.sql. Detalle: '
                . strtok($e->getMessage(), "\n")
        );
    }
}

echo "\n=== Coherencia ===\n";
linea(
    count($basesUsadas) <= 1,
    'Los 5 servicios usan la misma base de datos',
    'Hay varias en los .env (' . implode(', ', array_keys($basesUsadas)) . '). Todas deben ser db_logistica'
);

echo "\n----------------------------------------\n";
echo "Resultado: $ok correctos, $fallos con problemas\n";
echo $fallos === 0
    ? "Todo listo. Puede iniciar los servicios.\n\n"
    : "Corrija las lineas [FALLA] y vuelva a ejecutar:  php verificar_entorno.php\n\n";

exit($fallos === 0 ? 0 : 1);
