<?php

declare(strict_types=1);

use App\Config\Database;
use App\Middleware\CorsMiddleware;
use App\Views\JsonView;
use Dotenv\Dotenv;
use Slim\Exception\HttpException;
use Slim\Factory\AppFactory;

require __DIR__ . '/../vendor/autoload.php';

Dotenv::createImmutable(__DIR__ . '/..')->safeLoad();

date_default_timezone_set($_ENV['APP_TIMEZONE'] ?? 'America/Bogota');

Database::conectar();

$app = AppFactory::create();

$app->addBodyParsingMiddleware();
$app->addRoutingMiddleware();

// Todos los errores se devuelven como JSON con el mismo formato
$errores = $app->addErrorMiddleware(($_ENV['APP_DEBUG'] ?? 'true') === 'true', true, true);
$errores->setDefaultErrorHandler(function ($request, Throwable $e, bool $detalles) use ($app) {
    $esHttp = $e instanceof HttpException;
    $codigo = $esHttp ? $e->getCode() : 500;
    $mensaje = $esHttp || $detalles ? $e->getMessage() : 'Error interno del servidor';

    return JsonView::error($app->getResponseFactory()->createResponse(), $mensaje, $codigo ?: 500);
});

// CORS al final = capa más externa (también cubre respuestas de error y OPTIONS)
$app->add(new CorsMiddleware());

(require __DIR__ . '/../app/Routes/api.php')($app);

$app->run();
