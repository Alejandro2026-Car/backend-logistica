<?php

use App\Controllers\SaludController;
use App\Controllers\ViajeController;
use App\Middleware\AuthMiddleware;
use Slim\App;
use Slim\Routing\RouteCollectorProxy;

return function (App $app) {
    // Pública
    $app->get('/api/viajes/salud', SaludController::class);

    // Protegidas por token
    $app->group('/api/viajes', function (RouteCollectorProxy $grupo) {
        $grupo->get('', ViajeController::class . ':index');
        $grupo->get('/{id:[0-9]+}', ViajeController::class . ':show');
        $grupo->get('/{id:[0-9]+}/seguimiento', ViajeController::class . ':seguimiento');
        $grupo->post('/{id:[0-9]+}/iniciar', ViajeController::class . ':iniciar');
        $grupo->post('/{id:[0-9]+}/finalizar', ViajeController::class . ':finalizar');
        $grupo->patch('/{id:[0-9]+}/estado', ViajeController::class . ':cambiarEstado');
        $grupo->post('/{id:[0-9]+}/novedades', ViajeController::class . ':registrarNovedad');
    })->add(new AuthMiddleware());
};
