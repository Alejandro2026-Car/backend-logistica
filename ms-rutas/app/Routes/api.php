<?php

use App\Controllers\ProgramacionController;
use App\Controllers\RutaController;
use App\Controllers\SaludController;
use App\Middleware\AuthMiddleware;
use Slim\App;
use Slim\Routing\RouteCollectorProxy;

return function (App $app) {
    // Pública
    $app->get('/api/rutas/salud', SaludController::class);

    // Protegidas por token
    $app->group('/api/rutas', function (RouteCollectorProxy $grupo) {
        // Rutas
        $grupo->get('', RutaController::class . ':index');
        $grupo->post('', RutaController::class . ':store');
        $grupo->get('/{id:[0-9]+}', RutaController::class . ':show');
        $grupo->put('/{id:[0-9]+}', RutaController::class . ':update');
        $grupo->delete('/{id:[0-9]+}', RutaController::class . ':destroy');

        // Programación de viajes
        $grupo->get('/programaciones', ProgramacionController::class . ':index');
        $grupo->post('/programaciones', ProgramacionController::class . ':store');
        $grupo->get('/programaciones/{id:[0-9]+}', ProgramacionController::class . ':show');
        $grupo->put('/programaciones/{id:[0-9]+}', ProgramacionController::class . ':update');
    })->add(new AuthMiddleware());
};
