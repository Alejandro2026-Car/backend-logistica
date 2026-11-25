<?php

use App\Controllers\AuthController;
use App\Controllers\SaludController;
use App\Middleware\AuthMiddleware;
use Slim\App;
use Slim\Routing\RouteCollectorProxy;

return function (App $app) {
    // Públicas
    $app->get('/api/auth/salud', SaludController::class);
    $app->post('/api/auth/login', AuthController::class . ':login');

    // Protegidas por token
    $app->group('/api/auth', function (RouteCollectorProxy $grupo) {
        $grupo->post('/logout', AuthController::class . ':logout');
        $grupo->get('/validar', AuthController::class . ':validar');
    })->add(new AuthMiddleware());
};
