<?php

use App\Controllers\SaludController;
use App\Controllers\VehiculoController;
use App\Middleware\AuthMiddleware;
use Slim\App;
use Slim\Routing\RouteCollectorProxy;

return function (App $app) {
    // Pública
    $app->get('/api/vehiculos/salud', SaludController::class);

    // Protegidas por token
    $app->group('/api/vehiculos', function (RouteCollectorProxy $grupo) {
        $grupo->get('', VehiculoController::class . ':index');
        $grupo->post('', VehiculoController::class . ':store');
        $grupo->get('/{id:[0-9]+}', VehiculoController::class . ':show');
        $grupo->put('/{id:[0-9]+}', VehiculoController::class . ':update');
        $grupo->patch('/{id:[0-9]+}/estado', VehiculoController::class . ':cambiarEstado');
        $grupo->delete('/{id:[0-9]+}', VehiculoController::class . ':destroy');
    })->add(new AuthMiddleware());
};
