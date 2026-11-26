<?php

use App\Controllers\ConductorController;
use App\Controllers\SaludController;
use App\Middleware\AuthMiddleware;
use Slim\App;
use Slim\Routing\RouteCollectorProxy;

return function (App $app) {
    // Pública
    $app->get('/api/conductores/salud', SaludController::class);

    // Protegidas por token
    $app->group('/api/conductores', function (RouteCollectorProxy $grupo) {
        $grupo->get('', ConductorController::class . ':index');
        $grupo->post('', ConductorController::class . ':store');
        $grupo->get('/{id:[0-9]+}', ConductorController::class . ':show');
        $grupo->put('/{id:[0-9]+}', ConductorController::class . ':update');
        $grupo->patch('/{id:[0-9]+}/estado', ConductorController::class . ':cambiarEstado');
        $grupo->delete('/{id:[0-9]+}', ConductorController::class . ':destroy');
    })->add(new AuthMiddleware());
};
